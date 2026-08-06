<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use JsonException;

class BusStopController extends Controller
{
    private array $statuses = [
        'Active',
        'Inactive',
    ];

    public function __construct(
        private FirebaseService $firebase
    ) {
    }

    public function index(): View
    {
        $busStops = $this->firebase->list('busStops');

        uasort(
            $busStops,
            fn ($a, $b) => strcasecmp(
                (string) ($a['name'] ?? ''),
                (string) ($b['name'] ?? '')
            )
        );

        return view('bus_stops.index', [
            'busStops' => $busStops,
        ]);
    }

    public function create(): View
    {
        return view('bus_stops.create', [
            'statuses' => $this->statuses,
        ]);
    }

    public function store(
        Request $request
    ): RedirectResponse {
        $data = $this->validated($request);

        $data['latitude'] = (float) $data['latitude'];
        $data['longitude'] = (float) $data['longitude'];
        $data['createdAt'] = $this->firebase->now();
        $data['updatedAt'] = $this->firebase->now();

        $this->firebase->post('busStops', $data);

        return redirect()
            ->route('admin.bus-stops.index')
            ->with('success', 'Bus stop added successfully.');
    }

    /**
     * Import bus stops from a JSON file using Merge/Update.
     */
    public function import(
        Request $request
    ): RedirectResponse {
        $request->validate([
            'json_file' => [
                'required',
                'file',
                'max:5120',
            ],
        ], [
            'json_file.required' =>
                'Please select a JSON file.',
            'json_file.file' =>
                'The uploaded item must be a file.',
            'json_file.max' =>
                'The JSON file must not exceed 5 MB.',
        ]);

        $file = $request->file('json_file');

        if (!$file || !$file->isValid()) {
            return redirect()
                ->route('admin.bus-stops.index')
                ->with(
                    'error',
                    'The JSON file could not be uploaded.'
                );
        }

        $extension = strtolower(
            (string) $file->getClientOriginalExtension()
        );

        if ($extension !== 'json') {
            return redirect()
                ->route('admin.bus-stops.index')
                ->with(
                    'error',
                    'Invalid file type. Please upload a .json file.'
                );
        }

        $path = $file->getRealPath();

        if ($path === false) {
            return redirect()
                ->route('admin.bus-stops.index')
                ->with(
                    'error',
                    'The uploaded file could not be read.'
                );
        }

        $content = file_get_contents($path);

        if ($content === false || trim($content) === '') {
            return redirect()
                ->route('admin.bus-stops.index')
                ->with(
                    'error',
                    'The uploaded JSON file is empty.'
                );
        }

        try {
            $records = json_decode(
                $content,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            return redirect()
                ->route('admin.bus-stops.index')
                ->with(
                    'error',
                    'Invalid JSON: ' . $exception->getMessage()
                );
        }

        /*
         * Also accepts wrapped JSON:
         *
         * {
         *     "busStops": {
         *         "melaka_sentral": { ... }
         *     }
         * }
         */
        if (
            is_array($records) &&
            isset($records['busStops']) &&
            is_array($records['busStops'])
        ) {
            $records = $records['busStops'];
        }

        if (!is_array($records) || $records === []) {
            return redirect()
                ->route('admin.bus-stops.index')
                ->with(
                    'error',
                    'The JSON file does not contain bus stop records.'
                );
        }

        /*
         * Reject JSON arrays because every record must have
         * its own Firebase ID.
         */
        if (array_is_list($records)) {
            return redirect()
                ->route('admin.bus-stops.index')
                ->with(
                    'error',
                    'Each bus stop must have a Firebase ID, such as "melaka_sentral".'
                );
        }

        $existingBusStops = $this->firebase->list(
            'busStops'
        );

        $validRecords = [];
        $failedRecords = [];
        $now = $this->firebase->now();

        foreach ($records as $id => $record) {
            $id = trim((string) $id);

            $errors = $this->validateImportRecord(
                $id,
                $record
            );

            if ($errors !== []) {
                $recordName = is_array($record)
                    ? ($record['name'] ?? $id)
                    : $id;

                $failedRecords[] =
                    $recordName . ': ' . implode(', ', $errors);

                continue;
            }

            $existing = $existingBusStops[$id] ?? [];

            $validRecords[$id] = [
                'name' => trim(
                    (string) $record['name']
                ),
                'location' => trim(
                    (string) $record['location']
                ),
                'latitude' => (float) $record['latitude'],
                'longitude' => (float) $record['longitude'],
                'routeName' => trim(
                    (string) $record['routeName']
                ),
                'description' => trim(
                    (string) $record['description']
                ),
                'status' => trim(
                    (string) $record['status']
                ),
                'createdAt' => is_array($existing)
                    ? ($existing['createdAt'] ?? $now)
                    : $now,
                'updatedAt' => $now,
            ];
        }

        if ($validRecords === []) {
            return redirect()
                ->route('admin.bus-stops.index')
                ->with(
                    'error',
                    'No records were imported. ' .
                    $this->formatImportErrors($failedRecords)
                );
        }

        /*
         * Adds new IDs and updates matching IDs.
         * Other bus stops and database nodes are not deleted.
         */
        $this->firebase->patch(
            'busStops',
            $validRecords
        );

        $successMessage = count($validRecords) .
            ' bus stop record(s) imported successfully.';

        if ($failedRecords !== []) {
            $successMessage .= ' ' .
                count($failedRecords) .
                ' record(s) were skipped. ' .
                $this->formatImportErrors($failedRecords);
        }

        return redirect()
            ->route('admin.bus-stops.index')
            ->with('success', $successMessage);
    }

    public function edit(string $id): View
    {
        $busStop = $this->firebase->get(
            'busStops/' . $id
        );

        if (!is_array($busStop)) {
            abort(404, 'Bus stop not found.');
        }

        return view('bus_stops.edit', [
            'id' => $id,
            'busStop' => $busStop,
            'statuses' => $this->statuses,
        ]);
    }

    public function update(
        Request $request,
        string $id
    ): RedirectResponse {
        $existing = $this->firebase->get(
            'busStops/' . $id
        );

        if (!is_array($existing)) {
            abort(404, 'Bus stop not found.');
        }

        $data = $this->validated($request);

        $data['latitude'] = (float) $data['latitude'];
        $data['longitude'] = (float) $data['longitude'];
        $data['updatedAt'] = $this->firebase->now();

        $this->firebase->patch(
            'busStops/' . $id,
            $data
        );

        return redirect()
            ->route('admin.bus-stops.index')
            ->with(
                'success',
                'Bus stop updated successfully.'
            );
    }

    public function destroy(
        string $id
    ): RedirectResponse {
        $this->firebase->delete(
            'busStops/' . $id
        );

        return redirect()
            ->route('admin.bus-stops.index')
            ->with(
                'success',
                'Bus stop deleted successfully.'
            );
    }

    /**
     * Validate the normal Add/Edit form.
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'location' => [
                'required',
                'string',
                'max:255',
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
            'routeName' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'required',
                'string',
                'max:5000',
            ],
            'status' => [
                'required',
                'in:' . implode(',', $this->statuses),
            ],
        ]);

        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = trim($value);
            }
        }

        return $data;
    }

    /**
     * Validate one bus stop record from imported JSON.
     */
    private function validateImportRecord(
        string $id,
        mixed $record
    ): array {
        $errors = [];

        if ($id === '') {
            $errors[] = 'Firebase ID is empty';
        } elseif (
            preg_match('/[.#$\[\]\/]/', $id) === 1
        ) {
            $errors[] =
                'Firebase ID contains invalid characters';
        }

        if (!is_array($record)) {
            $errors[] = 'record must be a JSON object';

            return $errors;
        }

        $requiredTextFields = [
            'name',
            'location',
            'routeName',
            'description',
            'status',
        ];

        foreach ($requiredTextFields as $field) {
            if (
                !isset($record[$field]) ||
                !is_string($record[$field]) ||
                trim($record[$field]) === ''
            ) {
                $errors[] = $field . ' is required';
            }
        }

        if (
            isset($record['status']) &&
            (
                !is_string($record['status']) ||
                !in_array(
                    trim($record['status']),
                    $this->statuses,
                    true
                )
            )
        ) {
            $errors[] =
                'status must be Active or Inactive';
        }

        if (
            !array_key_exists('latitude', $record) ||
            !is_numeric($record['latitude'])
        ) {
            $errors[] = 'latitude must be numeric';
        } elseif (
            (float) $record['latitude'] < -90 ||
            (float) $record['latitude'] > 90
        ) {
            $errors[] =
                'latitude must be between -90 and 90';
        }

        if (
            !array_key_exists('longitude', $record) ||
            !is_numeric($record['longitude'])
        ) {
            $errors[] = 'longitude must be numeric';
        } elseif (
            (float) $record['longitude'] < -180 ||
            (float) $record['longitude'] > 180
        ) {
            $errors[] =
                'longitude must be between -180 and 180';
        }

        return array_values(array_unique($errors));
    }

    /**
     * Limit the number of errors displayed on the dashboard.
     */
    private function formatImportErrors(
        array $errors
    ): string {
        if ($errors === []) {
            return '';
        }

        $displayedErrors = array_slice($errors, 0, 5);

        $message =
            'Problems: ' . implode(' | ', $displayedErrors);

        if (count($errors) > 5) {
            $message .= ' | and ' .
                (count($errors) - 5) .
                ' more record(s).';
        }

        return $message;
    }
}