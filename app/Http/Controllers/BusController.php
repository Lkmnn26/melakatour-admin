<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;

class BusController extends Controller
{
    private array $statuses = [
        'Active',
        'Offline',
        'Delayed',
    ];

    public function __construct(
        private FirebaseService $firebase
    ) {
    }

    public function index(): View
    {
        $buses = $this->firebase->list('buses');
        $routes = $this->firebase->list('routes');

        foreach ($buses as $busId => &$bus) {
            if (! is_array($bus)) {
                $bus = [];
            }

            $routeId = (string) ($bus['routeId'] ?? '');

            $bus['_route'] = $routeId !== ''
                ? ($routes[$routeId] ?? null)
                : null;
        }

        unset($bus);

        return view('buses.index', [
            'buses' => $buses,
            'routes' => $routes,
            'statuses' => $this->statuses,
        ]);
    }

    public function create(): View
    {
        return view('buses.create', [
            'statuses' => $this->statuses,
            'routes' => $this->getRouteOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);

        $busId = $data['busId'];

        unset($data['busId']);

        if ($this->firebase->get('buses/'.$busId) !== null) {
            throw ValidationException::withMessages([
                'busId' => 'This Bus ID already exists.',
            ]);
        }

        $route = $this->getSelectedRoute($data['routeId']);

        $data['routeName'] = $route['name']
            ?? 'Unnamed Route';

        $data = array_merge($data, [
            'isTracking' => false,
            'driverEmail' => '',
            'driverId' => '',
            'lastUpdated' => '',
            'updatedAt' => $this->firebase->now(),
        ]);

        $this->firebase->put(
            'buses/'.$busId,
            $data
        );

        return redirect()
            ->route('admin.buses.index')
            ->with(
                'success',
                'Bus added and assigned to route successfully.'
            );
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'json_file' => [
                'required',
                'file',
                'mimes:json,txt',
                'max:2048',
            ],
        ]);

        try {
            $decoded = json_decode(
                $request->file('json_file')->get(),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw ValidationException::withMessages([
                'json_file' => 'Invalid JSON file: '
                    .$exception->getMessage(),
            ]);
        }

        if (! is_array($decoded) || $decoded === []) {
            throw ValidationException::withMessages([
                'json_file' => 'The JSON file must contain at least one bus.',
            ]);
        }

        // Accept both {"bus_001": {...}} and {"buses": {"bus_001": {...}}}.
        $buses = isset($decoded['buses']) && is_array($decoded['buses'])
            ? $decoded['buses']
            : $decoded;

        $errors = [];
        $preparedBuses = [];

        foreach ($buses as $busId => $bus) {
            $busId = (string) $busId;

            if (
                $busId === ''
                || strlen($busId) > 80
                || preg_match('/^[A-Za-z0-9_-]+$/', $busId) !== 1
            ) {
                $errors[] = 'Invalid Bus ID: '.$busId;
                continue;
            }

            if (! is_array($bus)) {
                $errors[] = $busId.': bus data must be a JSON object.';
                continue;
            }

            $name = trim((string) ($bus['name'] ?? ''));
            $status = (string) ($bus['status'] ?? 'Offline');
            $latitude = $bus['latitude'] ?? null;
            $longitude = $bus['longitude'] ?? null;
            $routeId = trim((string) ($bus['routeId'] ?? ''));

            if ($name === '' || strlen($name) > 255) {
                $errors[] = $busId.': name is required (maximum 255 characters).';
            }

            if (! in_array($status, $this->statuses, true)) {
                $errors[] = $busId.': status must be Active, Offline, or Delayed.';
            }

            if (! is_numeric($latitude) || (float) $latitude < -90 || (float) $latitude > 90) {
                $errors[] = $busId.': latitude must be between -90 and 90.';
            }

            if (! is_numeric($longitude) || (float) $longitude < -180 || (float) $longitude > 180) {
                $errors[] = $busId.': longitude must be between -180 and 180.';
            }

            $route = null;

            if ($routeId !== '') {
                $route = $this->firebase->get('routes/'.$routeId);

                if (! is_array($route)) {
                    $errors[] = $busId.': routeId "'.$routeId.'" does not exist.';
                } elseif (($route['status'] ?? 'Active') !== 'Active') {
                    $errors[] = $busId.': selected route is inactive.';
                }
            }

            $preparedBuses[$busId] = [
                'name' => $name,
                'status' => $status,
                'latitude' => (float) $latitude,
                'longitude' => (float) $longitude,
                'routeId' => $routeId,
                'routeName' => is_array($route)
                    ? (string) ($route['name'] ?? 'Unnamed Route')
                    : trim((string) ($bus['routeName'] ?? '')),
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'json_file' => $errors,
            ]);
        }

        $created = 0;
        $updated = 0;

        foreach ($preparedBuses as $busId => $incomingBus) {
            $existingBus = $this->firebase->get('buses/'.$busId);
            $existingBus = is_array($existingBus) ? $existingBus : [];

            if ($existingBus === []) {
                $created++;
            } else {
                $updated++;
            }

            // Preserve live driver/tracking fields when an existing bus is updated.
            $incomingBus['driverId'] = (string) ($existingBus['driverId'] ?? '');
            $incomingBus['driverEmail'] = (string) ($existingBus['driverEmail'] ?? '');
            $incomingBus['isTracking'] = (bool) ($existingBus['isTracking'] ?? false);
            $incomingBus['lastUpdated'] = (string) ($existingBus['lastUpdated'] ?? '');
            $incomingBus['updatedAt'] = $this->firebase->now();

            $this->firebase->patch('buses/'.$busId, $incomingBus);
        }

        return redirect()
            ->route('admin.buses.index')
            ->with(
                'success',
                "Bus JSON imported successfully: {$created} created, "
                    ."{$updated} updated."
            );
    }

    public function edit(string $id): View
    {
        $bus = $this->firebase->get('buses/'.$id);

        abort_if(
            ! is_array($bus),
            404,
            'Bus record not found.'
        );

        return view('buses.edit', [
            'id' => $id,
            'bus' => $bus,
            'statuses' => $this->statuses,
            'routes' => $this->getRouteOptions(
                (string) ($bus['routeId'] ?? '')
            ),
        ]);
    }

    public function update(
        Request $request,
        string $id
    ): RedirectResponse {
        $existingBus = $this->firebase->get('buses/'.$id);

        abort_if(
            ! is_array($existingBus),
            404,
            'Bus record not found.'
        );

        $data = $this->validated($request);
        $route = $this->getSelectedRoute($data['routeId']);

        $data['routeName'] = $route['name']
            ?? 'Unnamed Route';

        $data['updatedAt'] = $this->firebase->now();

        $this->firebase->patch(
            'buses/'.$id,
            $data
        );

        return redirect()
            ->route('admin.buses.index')
            ->with(
                'success',
                'Bus and route assignment updated.'
            );
    }

    public function updateStatus(
        Request $request,
        string $id
    ): RedirectResponse {
        $data = $request->validate([
            'status' => [
                'required',
                'in:'.implode(',', $this->statuses),
            ],
        ]);

        $data['updatedAt'] = $this->firebase->now();

        $this->firebase->patch(
            'buses/'.$id,
            $data
        );

        return redirect()
            ->route('admin.buses.index')
            ->with(
                'success',
                'Bus status updated.'
            );
    }

    public function destroy(string $id): RedirectResponse
    {
        $bus = $this->firebase->get('buses/'.$id);

        abort_if(
            ! is_array($bus),
            404,
            'Bus record not found.'
        );

        if (
            (bool) ($bus['isTracking'] ?? false)
            || (string) ($bus['driverId'] ?? '') !== ''
        ) {
            return redirect()
                ->route('admin.buses.index')
                ->withErrors([
                    'delete' => 'This bus cannot be deleted while '
                        .'a driver is assigned or tracking is active.',
                ]);
        }

        $this->firebase->delete('buses/'.$id);

        return redirect()
            ->route('admin.buses.index')
            ->with(
                'success',
                'Bus deleted.'
            );
    }

    private function validated(
        Request $request,
        bool $creating = false
    ): array {
        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'routeId' => [
                'required',
                'string',
                'max:80',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],
            'status' => [
                'required',
                'in:'.implode(',', $this->statuses),
            ],
            'latitude' => [
                'required',
                'numeric',
                'between:-90,90',
            ],
            'longitude' => [
                'required',
                'numeric',
                'between:-180,180',
            ],
        ];

        if ($creating) {
            $rules['busId'] = [
                'required',
                'string',
                'max:80',
                'regex:/^[A-Za-z0-9_-]+$/',
            ];
        }

        $data = $request->validate(
            $rules,
            [
                'routeId.required' =>
                    'Please select a bus route.',
                'latitude.between' =>
                    'Latitude must be between -90 and 90.',
                'longitude.between' =>
                    'Longitude must be between -180 and 180.',
            ]
        );

        $data['latitude'] = (float) $data['latitude'];
        $data['longitude'] = (float) $data['longitude'];

        return $data;
    }

    private function getSelectedRoute(
        string $routeId
    ): array {
        $route = $this->firebase->get(
            'routes/'.$routeId
        );

        if (! is_array($route)) {
            throw ValidationException::withMessages([
                'routeId' => 'The selected route does not exist.',
            ]);
        }

        if (($route['status'] ?? 'Active') !== 'Active') {
            throw ValidationException::withMessages([
                'routeId' => 'The selected route is inactive. '
                    .'Activate the route before assigning a bus.',
            ]);
        }

        return $route;
    }

    private function getRouteOptions(
        string $currentRouteId = ''
    ): array {
        $routes = $this->firebase->list('routes');

        $routes = array_filter(
            $routes,
            function ($route, $routeId) use ($currentRouteId) {
                if (! is_array($route)) {
                    return false;
                }

                return ($route['status'] ?? 'Active') === 'Active'
                    || (string) $routeId === $currentRouteId;
            },
            ARRAY_FILTER_USE_BOTH
        );

        uasort(
            $routes,
            fn (array $first, array $second) =>
                strcasecmp(
                    (string) ($first['name'] ?? ''),
                    (string) ($second['name'] ?? '')
                )
        );

        return $routes;
    }
}
