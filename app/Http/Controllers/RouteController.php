<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class RouteController extends Controller
{
    public function __construct(
        private FirebaseService $firebase
    ) {
    }

    public function index(Request $request): View
    {
        $search = trim(
            (string) $request->query('search', '')
        );

        $selectedStatus = trim(
            (string) $request->query('status', '')
        );

        if (! in_array(
            $selectedStatus,
            ['Active', 'Inactive'],
            true
        )) {
            $selectedStatus = '';
        }

        try {
            $routes = $this->firebase->list('routes');
            $buses = $this->firebase->list('buses');
            $busStops = $this->firebase->list('busStops');

            $loadError = false;
        } catch (Throwable $exception) {
            report($exception);

            $routes = [];
            $buses = [];
            $busStops = [];
            $loadError = true;
        }

        $routes = array_filter(
            $routes,
            fn (mixed $route): bool => is_array($route)
        );

        $buses = array_filter(
            $buses,
            fn (mixed $bus): bool => is_array($bus)
        );

        $busStops = array_filter(
            $busStops,
            fn (mixed $stop): bool => is_array($stop)
        );

        $statistics = [
            'total' => count($routes),
            'active' => 0,
            'inactive' => 0,
            'totalStops' => 0,
            'assignedBuses' => 0,
        ];

        foreach ($routes as $routeId => &$route) {
            $status = $this->normaliseStatus(
                $route['status'] ?? 'Active'
            );

            $route['status'] = $status;

            $stopIds = $this->normaliseStopIds(
                $route['stopIds'] ?? []
            );

            $route['stopIds'] = $stopIds;
            $route['stopCount'] = count($stopIds);

            $route['_stops'] = [];

            foreach ($stopIds as $order => $stopId) {
                $stop = $busStops[$stopId] ?? null;

                if (is_array($stop)) {
                    $stop['_id'] = $stopId;
                    $stop['_order'] = $order + 1;

                    $route['_stops'][] = $stop;
                }
            }

            $routeBuses = [];

            foreach ($buses as $busId => $bus) {
                if (
                    trim((string) ($bus['routeId'] ?? ''))
                    === (string) $routeId
                ) {
                    $bus['_id'] = $busId;
                    $routeBuses[$busId] = $bus;
                }
            }

            $route['_buses'] = $routeBuses;
            $route['_busCount'] = count($routeBuses);

            if ($status === 'Active') {
                $statistics['active']++;
            } else {
                $statistics['inactive']++;
            }

            $statistics['totalStops'] += count($stopIds);
            $statistics['assignedBuses'] += count($routeBuses);
        }

        unset($route);

        $filteredRoutes = array_filter(
            $routes,
            function (
                array $route,
                string|int $routeId
            ) use (
                $search,
                $selectedStatus
            ): bool {
                if (
                    $selectedStatus !== ''
                    && ($route['status'] ?? '') !== $selectedStatus
                ) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                $stopNames = [];

                foreach ($route['_stops'] ?? [] as $stop) {
                    if (is_array($stop)) {
                        $stopNames[] = (string) (
                            $stop['name'] ?? ''
                        );
                    }
                }

                $busNames = [];

                foreach ($route['_buses'] ?? [] as $bus) {
                    if (is_array($bus)) {
                        $busNames[] = (string) (
                            $bus['name']
                            ?? $bus['busName']
                            ?? $bus['busNumber']
                            ?? ''
                        );
                    }
                }

                $searchableText = implode(' ', [
                    (string) $routeId,
                    (string) ($route['name'] ?? ''),
                    (string) ($route['description'] ?? ''),
                    implode(' ', $stopNames),
                    implode(' ', $busNames),
                ]);

                return str_contains(
                    mb_strtolower($searchableText),
                    mb_strtolower($search)
                );
            },
            ARRAY_FILTER_USE_BOTH
        );

        uasort(
            $filteredRoutes,
            fn (array $first, array $second): int =>
                strcasecmp(
                    (string) ($first['name'] ?? ''),
                    (string) ($second['name'] ?? '')
                )
        );

        return view('routes.index', [
            'routes' => $filteredRoutes,
            'statistics' => $statistics,
            'search' => $search,
            'selectedStatus' => $selectedStatus,
            'loadError' => $loadError,
        ]);
    }

    public function create(): View
    {
        $busStops = $this->firebase->list('busStops');

        $busStops = array_filter(
            $busStops,
            fn (mixed $stop): bool => is_array($stop)
        );

        uasort(
            $busStops,
            fn (array $first, array $second): int =>
                strcasecmp(
                    (string) ($first['name'] ?? ''),
                    (string) ($second['name'] ?? '')
                )
        );

        return view('routes.create', [
            'route' => [],
            'routeId' => '',
            'busStops' => $busStops,
            'selectedStopIds' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRoute($request);

        $routeId = trim($data['routeId']);

        try {
            $existingRoute = $this->firebase->get(
                'routes/'.$routeId
            );

            if (is_array($existingRoute)) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'routeId' =>
                            'This route ID already exists.',
                    ]);
            }

            $stopIds = $this->normaliseStopIds(
                $data['stopIds'] ?? []
            );

            $now = $this->firebase->now();

            $routeData = [
                'name' => trim($data['name']),
                'description' => trim(
                    (string) ($data['description'] ?? '')
                ),
                'status' => $data['status'],
                'stopIds' => $stopIds,
                'stopCount' => count($stopIds),
                'createdAt' => $now,
                'updatedAt' => $now,
            ];

            $updates = [
                'routes/'.$routeId => $routeData,
            ];

            $this->appendBusStopUpdates(
                $updates,
                $routeId,
                $routeData['name'],
                $stopIds,
                []
            );

            $this->firebase->patch('', $updates);

            return redirect()
                ->route('admin.routes.index')
                ->with(
                    'success',
                    "Route {$routeData['name']} created successfully."
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors([
                    'routeId' =>
                        'The route could not be created. '
                        .'Please try again.',
                ]);
        }
    }

    public function importJson(Request $request): RedirectResponse
    {
        $request->validate(
            [
                'json_file' => [
                    'required',
                    'file',
                    'mimes:json,txt',
                    'max:2048',
                ],
            ],
            [
                'json_file.required' => 'Please select a JSON file.',
                'json_file.mimes' => 'The selected file must be a JSON file.',
                'json_file.max' => 'The JSON file must not exceed 2 MB.',
            ]
        );

        try {
            $contents = file_get_contents(
                $request->file('json_file')->getRealPath()
            );

            if ($contents === false) {
                throw new \RuntimeException('Unable to read uploaded file.');
            }

            $decoded = json_decode(
                $contents,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if (! is_array($decoded) || $decoded === []) {
                return back()->withErrors([
                    'json_file' =>
                        'The JSON file must contain at least one route.',
                ]);
            }

            $records = $this->normaliseImportRecords($decoded);
            $existingRoutes = $this->firebase->list('routes');
            $busStops = $this->firebase->list('busStops');

            $updates = [];
            $errors = [];
            $importedNames = [];
            $claimedStops = [];
            $now = $this->firebase->now();

            foreach ($records as $index => $record) {
                $row = $index + 1;

                if (! is_array($record)) {
                    $errors[] = "Record {$row}: must be a JSON object.";
                    continue;
                }

                $routeId = trim((string) ($record['routeId'] ?? ''));
                $name = trim((string) ($record['name'] ?? ''));
                $description = trim(
                    (string) ($record['description'] ?? '')
                );
                $status = $this->normaliseStatus(
                    $record['status'] ?? 'Active'
                );
                $stopIds = $this->normaliseStopIds(
                    $record['stopIds'] ?? []
                );

                $rowErrors = [];

                if (
                    $routeId === ''
                    || strlen($routeId) > 50
                    || ! preg_match('/^[a-zA-Z0-9_-]+$/', $routeId)
                ) {
                    $rowErrors[] = 'invalid routeId';
                }

                if ($name === '' || mb_strlen($name) > 120) {
                    $rowErrors[] = 'name is required (maximum 120 characters)';
                }

                if (mb_strlen($description) > 1000) {
                    $rowErrors[] = 'description exceeds 1,000 characters';
                }

                if (count($stopIds) < 2) {
                    $rowErrors[] = 'at least two unique stopIds are required';
                }

                if (array_key_exists($routeId, $existingRoutes)) {
                    $rowErrors[] = 'routeId already exists';
                }

                if (array_key_exists('routes/'.$routeId, $updates)) {
                    $rowErrors[] = 'routeId is duplicated in this file';
                }

                foreach ($stopIds as $stopId) {
                    if (! isset($busStops[$stopId]) || ! is_array($busStops[$stopId])) {
                        $rowErrors[] = "bus stop {$stopId} does not exist";
                        continue;
                    }

                    $existingStopRoute = trim(
                        (string) ($busStops[$stopId]['routeId'] ?? '')
                    );

                    if (
                        $existingStopRoute !== ''
                        && $existingStopRoute !== $routeId
                    ) {
                        $rowErrors[] =
                            "bus stop {$stopId} is already assigned to "
                            .$existingStopRoute;
                    }

                    if (
                        isset($claimedStops[$stopId])
                        && $claimedStops[$stopId] !== $routeId
                    ) {
                        $rowErrors[] =
                            "bus stop {$stopId} is also used by "
                            .$claimedStops[$stopId].' in this file';
                    }
                }

                if ($rowErrors !== []) {
                    $label = $routeId !== '' ? $routeId : "record {$row}";
                    $errors[] = $label.': '.implode('; ', array_unique($rowErrors)).'.';
                    continue;
                }

                $routeData = [
                    'name' => $name,
                    'description' => $description,
                    'status' => $status,
                    'stopIds' => $stopIds,
                    'stopCount' => count($stopIds),
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ];

                $updates['routes/'.$routeId] = $routeData;

                $this->appendBusStopUpdates(
                    $updates,
                    $routeId,
                    $name,
                    $stopIds,
                    []
                );

                foreach ($stopIds as $stopId) {
                    $claimedStops[$stopId] = $routeId;
                }

                $importedNames[] = $name;
            }

            if ($updates === []) {
                return back()->withErrors([
                    'json_file' =>
                        'No routes were imported. '.implode(' ', $errors),
                ]);
            }

            $this->firebase->patch('', $updates);

            $message = count($importedNames).' route(s) imported successfully.';

            if ($errors !== []) {
                $message .= ' '.count($errors).' record(s) were skipped.';
            }

            return redirect()
                ->route('admin.routes.index')
                ->with('success', $message)
                ->with('importWarnings', $errors);
        } catch (\JsonException $exception) {
            return back()->withErrors([
                'json_file' =>
                    'Invalid JSON: '.$exception->getMessage(),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'json_file' =>
                    'The routes could not be imported. Please try again.',
            ]);
        }
    }

    public function show(string $route): View|RedirectResponse
    {
        try {
            $routeData = $this->firebase->get('routes/'.$route);

            if (! is_array($routeData)) {
                return redirect()
                    ->route('admin.routes.index')
                    ->withErrors([
                        'route' => 'The selected route was not found.',
                    ]);
            }

            $allBusStops = $this->firebase->list('busStops');
            $allBuses = $this->firebase->list('buses');
            $stopIds = $this->normaliseStopIds(
                $routeData['stopIds'] ?? []
            );

            $stops = [];
            $missingStopIds = [];

            foreach ($stopIds as $index => $stopId) {
                $stop = $allBusStops[$stopId] ?? null;

                if (! is_array($stop)) {
                    $missingStopIds[] = $stopId;
                    continue;
                }

                $stop['_id'] = $stopId;
                $stop['_order'] = $index + 1;
                $stop['_latitude'] = $this->coordinate(
                    $stop,
                    ['latitude', 'lat']
                );
                $stop['_longitude'] = $this->coordinate(
                    $stop,
                    ['longitude', 'lng', 'lon']
                );
                $stop['_hasCoordinates'] =
                    $stop['_latitude'] !== null
                    && $stop['_longitude'] !== null;

                $stops[] = $stop;
            }

            $buses = [];

            foreach ($allBuses as $busId => $bus) {
                if (
                    is_array($bus)
                    && trim((string) ($bus['routeId'] ?? '')) === $route
                ) {
                    $bus['_id'] = (string) $busId;
                    $buses[] = $bus;
                }
            }

            uasort(
                $buses,
                fn (array $first, array $second): int => strcasecmp(
                    (string) ($first['name'] ?? $first['_id']),
                    (string) ($second['name'] ?? $second['_id'])
                )
            );

            $routeData['status'] = $this->normaliseStatus(
                $routeData['status'] ?? 'Active'
            );

            return view('routes.show', [
                'routeId' => $route,
                'route' => $routeData,
                'stops' => array_values($stops),
                'buses' => array_values($buses),
                'missingStopIds' => $missingStopIds,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.routes.index')
                ->withErrors([
                    'route' =>
                        'The route details could not be loaded.',
                ]);
        }
    }

    public function edit(string $route): View|RedirectResponse
    {
        try {
            $routeData = $this->firebase->get(
                'routes/'.$route
            );

            if (! is_array($routeData)) {
                return redirect()
                    ->route('admin.routes.index')
                    ->withErrors([
                        'route' => 'The selected route was not found.',
                    ]);
            }

            $busStops = $this->firebase->list('busStops');

            $busStops = array_filter(
                $busStops,
                fn (mixed $stop): bool => is_array($stop)
            );

            uasort(
                $busStops,
                fn (array $first, array $second): int =>
                    strcasecmp(
                        (string) ($first['name'] ?? ''),
                        (string) ($second['name'] ?? '')
                    )
            );

            return view('routes.edit', [
                'route' => $routeData,
                'routeId' => $route,
                'busStops' => $busStops,
                'selectedStopIds' =>
                    $this->normaliseStopIds(
                        $routeData['stopIds'] ?? []
                    ),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.routes.index')
                ->withErrors([
                    'route' =>
                        'The route information could not be loaded.',
                ]);
        }
    }

    public function update(
        Request $request,
        string $route
    ): RedirectResponse {
        $data = $this->validateRoute(
            $request,
            false
        );

        try {
            $existingRoute = $this->firebase->get(
                'routes/'.$route
            );

            if (! is_array($existingRoute)) {
                return redirect()
                    ->route('admin.routes.index')
                    ->withErrors([
                        'route' => 'The selected route was not found.',
                    ]);
            }

            $oldStopIds = $this->normaliseStopIds(
                $existingRoute['stopIds'] ?? []
            );

            $newStopIds = $this->normaliseStopIds(
                $data['stopIds'] ?? []
            );

            $routeName = trim($data['name']);
            $now = $this->firebase->now();

            $routeData = [
                'name' => $routeName,
                'description' => trim(
                    (string) ($data['description'] ?? '')
                ),
                'status' => $data['status'],
                'stopIds' => $newStopIds,
                'stopCount' => count($newStopIds),
                'createdAt' =>
                    $existingRoute['createdAt'] ?? $now,
                'updatedAt' => $now,
            ];

            $updates = [
                'routes/'.$route => $routeData,
            ];

            $this->appendBusStopUpdates(
                $updates,
                $route,
                $routeName,
                $newStopIds,
                $oldStopIds
            );

            /*
             * Selaraskan routeName pada semua bas yang menggunakan
             * route ini apabila nama route diubah.
             */
            $buses = $this->firebase->list('buses');

            foreach ($buses as $busId => $bus) {
                if (
                    is_array($bus)
                    && trim(
                        (string) ($bus['routeId'] ?? '')
                    ) === $route
                ) {
                    $updates[
                        'buses/'.$busId.'/routeName'
                    ] = $routeName;

                    $updates[
                        'buses/'.$busId.'/updatedAt'
                    ] = $now;
                }
            }

            $this->firebase->patch('', $updates);

            return redirect()
                ->route('admin.routes.index')
                ->with(
                    'success',
                    "Route {$routeName} updated successfully."
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors([
                    'route' =>
                        'The route could not be updated. '
                        .'Please try again.',
                ]);
        }
    }

    public function updateStatus(
        string $route
    ): RedirectResponse {
        try {
            $routeData = $this->firebase->get(
                'routes/'.$route
            );

            if (! is_array($routeData)) {
                return back()->withErrors([
                    'route' => 'The selected route was not found.',
                ]);
            }

            $currentStatus = $this->normaliseStatus(
                $routeData['status'] ?? 'Active'
            );

            $newStatus = $currentStatus === 'Active'
                ? 'Inactive'
                : 'Active';

            $this->firebase->patch(
                'routes/'.$route,
                [
                    'status' => $newStatus,
                    'updatedAt' => $this->firebase->now(),
                ]
            );

            return redirect()
                ->route('admin.routes.index')
                ->with(
                    'success',
                    "Route status changed to {$newStatus}."
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'route' =>
                    'The route status could not be changed.',
            ]);
        }
    }

    public function destroy(string $route): RedirectResponse
    {
        try {
            $routeData = $this->firebase->get(
                'routes/'.$route
            );

            if (! is_array($routeData)) {
                return back()->withErrors([
                    'route' => 'The selected route was not found.',
                ]);
            }

            $buses = $this->firebase->list('buses');

            $assignedBuses = [];

            foreach ($buses as $busId => $bus) {
                if (
                    is_array($bus)
                    && trim(
                        (string) ($bus['routeId'] ?? '')
                    ) === $route
                ) {
                    $assignedBuses[] = $busId;
                }
            }

            /*
             * Route tidak boleh dipadam selagi masih digunakan bas.
             */
            if ($assignedBuses !== []) {
                return back()->withErrors([
                    'route' =>
                        'This route cannot be deleted because it is '
                        .'still assigned to: '
                        .implode(', ', $assignedBuses)
                        .'. Change the buses to another route first.',
                ]);
            }

            $stopIds = $this->normaliseStopIds(
                $routeData['stopIds'] ?? []
            );

            $updates = [
                'routes/'.$route => null,
            ];

            foreach ($stopIds as $stopId) {
                $updates[
                    'busStops/'.$stopId.'/routeId'
                ] = null;

                $updates[
                    'busStops/'.$stopId.'/routeName'
                ] = null;

                $updates[
                    'busStops/'.$stopId.'/routeOrder'
                ] = null;

                $updates[
                    'busStops/'.$stopId.'/updatedAt'
                ] = $this->firebase->now();
            }

            $this->firebase->patch('', $updates);

            return redirect()
                ->route('admin.routes.index')
                ->with(
                    'success',
                    'Route deleted successfully.'
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'route' =>
                    'The route could not be deleted. '
                    .'Please try again.',
            ]);
        }
    }

    private function validateRoute(
        Request $request,
        bool $includeRouteId = true
    ): array {
        $rules = [
            'name' => [
                'required',
                'string',
                'max:120',
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'status' => [
                'required',
                Rule::in(['Active', 'Inactive']),
            ],
            'stopIds' => [
                'required',
                'array',
                'min:2',
            ],
            'stopIds.*' => [
                'required',
                'string',
                'distinct',
            ],
        ];

        if ($includeRouteId) {
            $rules['routeId'] = [
                'required',
                'string',
                'max:50',
                'regex:/^[a-zA-Z0-9_-]+$/',
            ];
        }

        return $request->validate(
            $rules,
            [
                'routeId.regex' =>
                    'Route ID may contain letters, numbers, '
                    .'hyphens and underscores only.',
                'stopIds.required' =>
                    'Please select at least two bus stops.',
                'stopIds.min' =>
                    'A route must contain at least two bus stops.',
                'stopIds.*.distinct' =>
                    'The same bus stop cannot be selected twice.',
            ]
        );
    }

    private function normaliseStatus(mixed $status): string
    {
        return strtolower(trim((string) $status)) === 'inactive'
            ? 'Inactive'
            : 'Active';
    }

    private function normaliseImportRecords(array $decoded): array
    {
        if (array_is_list($decoded)) {
            return array_values($decoded);
        }

        $records = [];

        foreach ($decoded as $routeId => $route) {
            if (! is_array($route)) {
                $records[] = $route;
                continue;
            }

            if (! isset($route['routeId'])) {
                $route['routeId'] = (string) $routeId;
            }

            $records[] = $route;
        }

        return $records;
    }

    private function normaliseStopIds(mixed $stopIds): array
    {
        if (! is_array($stopIds)) {
            return [];
        }

        $normalised = [];

        foreach ($stopIds as $stopId) {
            $stopId = trim((string) $stopId);

            if (
                $stopId !== ''
                && ! in_array($stopId, $normalised, true)
            ) {
                $normalised[] = $stopId;
            }
        }

        return array_values($normalised);
    }

    private function appendBusStopUpdates(
        array &$updates,
        string $routeId,
        string $routeName,
        array $newStopIds,
        array $oldStopIds
    ): void {
        $now = $this->firebase->now();

        /*
         * Kosongkan maklumat route bagi stop yang dikeluarkan.
         */
        foreach (
            array_diff($oldStopIds, $newStopIds)
            as $removedStopId
        ) {
            $updates[
                'busStops/'.$removedStopId.'/routeId'
            ] = null;

            $updates[
                'busStops/'.$removedStopId.'/routeName'
            ] = null;

            $updates[
                'busStops/'.$removedStopId.'/routeOrder'
            ] = null;

            $updates[
                'busStops/'.$removedStopId.'/updatedAt'
            ] = $now;
        }

        /*
         * Simpan ID, nama dan urutan route pada setiap bus stop.
         */
        foreach ($newStopIds as $index => $stopId) {
            $updates[
                'busStops/'.$stopId.'/routeId'
            ] = $routeId;

            $updates[
                'busStops/'.$stopId.'/routeName'
            ] = $routeName;

            $updates[
                'busStops/'.$stopId.'/routeOrder'
            ] = $index + 1;

            $updates[
                'busStops/'.$stopId.'/updatedAt'
            ] = $now;
        }
    }

    private function coordinate(
        array $record,
        array $keys
    ): ?float {
        $location = isset($record['location'])
            && is_array($record['location'])
                ? $record['location']
                : [];

        foreach ($keys as $key) {
            $value = $record[$key]
                ?? ($location[$key] ?? null);

            if (is_numeric($value)) {
                return (float) $value;
            }
        }

        return null;
    }
}
