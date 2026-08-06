<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use JsonException;
use Throwable;

class AttractionController extends Controller
{
    private array $categories = [
        'Historical',
        'Nature',
        'Food',
        'Family',
        'Entertainment',
    ];

    private array $statuses = [
        'Active',
        'Inactive',
    ];

    public function __construct(
        private FirebaseService $firebase
    ) {
    }

    public function index(Request $request): View
    {
        $attractions = $this->firebase->list('attractions');
        $busStops = $this->firebase->list('busStops');
        $buses = $this->firebase->list('buses');

        $search = trim(
            (string) $request->query('search', '')
        );

        $category = trim(
            (string) $request->query('category', '')
        );

        $status = trim(
            (string) $request->query('status', '')
        );

        /*
         * Tambahkan maklumat bus stop dan bas untuk kegunaan view.
         * Field bermula dengan "_" hanya digunakan untuk paparan
         * dan tidak disimpan ke Firebase.
         */
        foreach ($attractions as $id => &$attraction) {
            if (! is_array($attraction)) {
                continue;
            }

            $busStopId = trim(
                (string) ($attraction['busStopId'] ?? '')
            );

            $attraction['_busStop'] = [];

            if (
                $busStopId !== ''
                && isset($busStops[$busStopId])
                && is_array($busStops[$busStopId])
            ) {
                $attraction['_busStop'] =
                    $busStops[$busStopId];
            }

            $attraction['_buses'] = $this->findRelatedBuses(
                $busStopId,
                $busStops[$busStopId] ?? [],
                $buses
            );

            /*
             * Attraction lama yang belum mempunyai status
             * dianggap Active untuk mengekalkan keserasian.
             */
            $attraction['status'] =
                $attraction['status'] ?? 'Active';
        }

        unset($attraction);

        if ($search !== '') {
            $needle = mb_strtolower($search);

            $attractions = array_filter(
                $attractions,
                function (
                    $attraction,
                    $id
                ) use ($needle): bool {
                    if (! is_array($attraction)) {
                        return false;
                    }

                    $busStop = $attraction['_busStop'] ?? [];

                    $searchableText = implode(' ', [
                        $id,
                        $attraction['name'] ?? '',
                        $attraction['category'] ?? '',
                        $attraction['status'] ?? '',
                        $attraction['location'] ?? '',
                        $attraction['address'] ?? '',
                        $attraction['description'] ?? '',
                        $attraction['busStopId'] ?? '',
                        is_array($busStop)
                            ? ($busStop['name'] ?? '')
                            : '',
                    ]);

                    return str_contains(
                        mb_strtolower($searchableText),
                        $needle
                    );
                },
                ARRAY_FILTER_USE_BOTH
            );
        }

        if (
            $category !== ''
            && in_array(
                $category,
                $this->categories,
                true
            )
        ) {
            $attractions = array_filter(
                $attractions,
                fn ($attraction): bool =>
                    is_array($attraction)
                    && ($attraction['category'] ?? '')
                        === $category
            );
        }

        if (
            $status !== ''
            && in_array(
                $status,
                $this->statuses,
                true
            )
        ) {
            $attractions = array_filter(
                $attractions,
                fn ($attraction): bool =>
                    is_array($attraction)
                    && ($attraction['status'] ?? 'Active')
                        === $status
            );
        }

        uasort(
            $attractions,
            fn ($first, $second): int => strcasecmp(
                (string) ($first['name'] ?? ''),
                (string) ($second['name'] ?? '')
            )
        );

        return view('attractions.index', [
            'attractions' => $attractions,
            'categories' => $this->categories,
            'statuses' => $this->statuses,
            'search' => $search,
            'selectedCategory' => $category,
            'selectedStatus' => $status,
        ]);
    }

    public function create(): View
    {
        return view('attractions.create', [
            'attraction' => [],
            'categories' => $this->categories,
            'statuses' => $this->statuses,
            'busStops' => $this->availableBusStops(),
        ]);
    }

    public function store(
        Request $request
    ): RedirectResponse {
        $data = $this->validated($request, true);
        $attractionId = $data['attractionId'];

        unset($data['attractionId']);

        try {
            $existing = $this->firebase->get(
                'attractions/'.$attractionId
            );

            if (is_array($existing)) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'attractionId' =>
                            "Attraction ID {$attractionId} "
                            .'already exists.',
                    ]);
            }

            $busStopError = $this->validateBusStop(
                $data['busStopId'] ?? ''
            );

            if ($busStopError !== null) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'busStopId' => $busStopError,
                    ]);
            }

            $now = $this->firebase->now();

            $data['latitude'] =
                (float) $data['latitude'];

            $data['longitude'] =
                (float) $data['longitude'];

            $data['createdAt'] = $now;
            $data['updatedAt'] = $now;

            /*
             * Rating dikawal oleh sistem pengguna.
             * Admin tidak menetapkan rating ketika mencipta attraction.
             */
            $data['rating'] = 0;
            $data['ratingCount'] = 0;

            $this->firebase->put(
                'attractions/'.$attractionId,
                $data
            );

            return redirect()
                ->route('admin.attractions.index')
                ->with(
                    'success',
                    "Attraction {$attractionId} added successfully."
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors([
                    'attraction' =>
                        'The attraction could not be added. '
                        .'Please try again.',
                ]);
        }
    }

    public function edit(string $id): View
    {
        $attraction = $this->firebase->get(
            'attractions/'.$id
        );

        abort_unless(
            is_array($attraction),
            404,
            'Attraction not found.'
        );

        return view('attractions.edit', [
            'id' => $id,
            'attraction' => $attraction,
            'categories' => $this->categories,
            'statuses' => $this->statuses,
            'busStops' => $this->availableBusStops(),
        ]);
    }

    public function update(
        Request $request,
        string $id
    ): RedirectResponse {
        $data = $this->validated($request);

        try {
            $existing = $this->firebase->get(
                'attractions/'.$id
            );

            if (! is_array($existing)) {
                return redirect()
                    ->route('admin.attractions.index')
                    ->withErrors([
                        'attraction' =>
                            'The selected attraction was not found.',
                    ]);
            }

            $busStopError = $this->validateBusStop(
                $data['busStopId'] ?? ''
            );

            if ($busStopError !== null) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'busStopId' => $busStopError,
                    ]);
            }

            $data['latitude'] =
                (float) $data['latitude'];

            $data['longitude'] =
                (float) $data['longitude'];

            $data['updatedAt'] =
                $this->firebase->now();

            /*
             * PATCH hanya mengemas kini field borang.
             * Rating, ratingCount dan createdAt dikekalkan.
             */
            $this->firebase->patch(
                'attractions/'.$id,
                $data
            );

            return redirect()
                ->route('admin.attractions.index')
                ->with(
                    'success',
                    "Attraction {$id} updated successfully."
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors([
                    'attraction' =>
                        'The attraction could not be updated. '
                        .'Please try again.',
                ]);
        }
    }

    public function updateStatus(
        Request $request,
        string $id
    ): RedirectResponse {
        $data = $request->validate([
            'status' => [
                'required',
                Rule::in($this->statuses),
            ],
        ]);

        try {
            $attraction = $this->firebase->get(
                'attractions/'.$id
            );

            if (! is_array($attraction)) {
                return back()->withErrors([
                    'status' =>
                        'The selected attraction was not found.',
                ]);
            }

            $this->firebase->patch(
                'attractions/'.$id,
                [
                    'status' => $data['status'],
                    'updatedAt' => $this->firebase->now(),
                ]
            );

            return redirect()
                ->route('admin.attractions.index')
                ->with(
                    'success',
                    "Status for {$id} updated successfully."
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'status' =>
                    'The attraction status could not be updated.',
            ]);
        }
    }

    public function destroy(
        string $id
    ): RedirectResponse {
        try {
            $attraction = $this->firebase->get(
                'attractions/'.$id
            );

            if (! is_array($attraction)) {
                return redirect()
                    ->route('admin.attractions.index')
                    ->withErrors([
                        'attraction' =>
                            'The selected attraction was not found.',
                    ]);
            }

            $busStopId = trim(
                (string) ($attraction['busStopId'] ?? '')
            );

            if ($busStopId !== '') {
                return back()->withErrors([
                    'attraction' =>
                        "Attraction {$id} cannot be deleted because "
                        ."it is connected to bus stop {$busStopId}. "
                        .'Remove the bus stop connection first.',
                ]);
            }

            $planners = $this->firebase->list('planners');

            if ($this->containsReference($planners, $id)) {
                return back()->withErrors([
                    'attraction' =>
                        "Attraction {$id} cannot be deleted because "
                        .'it is currently used in a trip planner.',
                ]);
            }

            $this->firebase->delete(
                'attractions/'.$id
            );

            return redirect()
                ->route('admin.attractions.index')
                ->with(
                    'success',
                    "Attraction {$id} deleted successfully."
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'attraction' =>
                    'The attraction could not be deleted. '
                    .'Please try again.',
            ]);
        }
    }

    public function import(
        Request $request
    ): RedirectResponse {
        $request->validate([
            'json_file' => [
                'required',
                'file',
                'mimes:json,txt',
                'max:5120',
            ],
        ]);

        try {
            $content = file_get_contents(
                $request
                    ->file('json_file')
                    ->getRealPath()
            );

            if (
                $content === false
                || trim($content) === ''
            ) {
                return back()->withErrors([
                    'json_file' =>
                        'The uploaded JSON file is empty '
                        .'or could not be read.',
                ]);
            }

            $records = json_decode(
                $content,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            /*
             * Menerima kedua-dua struktur:
             *
             * {
             *     "a_famosa": { ... }
             * }
             *
             * atau:
             *
             * {
             *     "attractions": {
             *         "a_famosa": { ... }
             *     }
             * }
             */
            if (
                isset($records['attractions'])
                && is_array($records['attractions'])
            ) {
                $records = $records['attractions'];
            }

            if (
                ! is_array($records)
                || $records === []
                || array_is_list($records)
            ) {
                return back()->withErrors([
                    'json_file' =>
                        'Each attraction must have a Firebase ID, '
                        .'for example "a_famosa".',
                ]);
            }

            $busStops = $this->firebase->list('busStops');
            $existingAttractions =
                $this->firebase->list('attractions');

            $updates = [];
            $errors = [];
            $importedCount = 0;
            $now = $this->firebase->now();

            foreach ($records as $id => $record) {
                $id = trim((string) $id);

                if (
                    $id === ''
                    || preg_match(
                        '/^[A-Za-z0-9_-]+$/',
                        $id
                    ) !== 1
                ) {
                    $errors[] =
                        'One attraction has an invalid ID.';

                    continue;
                }

                if (! is_array($record)) {
                    $errors[] =
                        "{$id}: attraction data must be an object.";

                    continue;
                }

                $validator = Validator::make(
                    $record,
                    $this->importRules()
                );

                if ($validator->fails()) {
                    $errors[] =
                        $id.': '.
                        $validator->errors()->first();

                    continue;
                }

                $validated = $validator->validated();

                foreach ($validated as $field => $value) {
                    if (is_string($value)) {
                        $validated[$field] = trim($value);
                    }
                }

                $busStopId = trim(
                    (string) (
                        $validated['busStopId'] ?? ''
                    )
                );

                if (
                    $busStopId !== ''
                    && (
                        ! isset($busStops[$busStopId])
                        || ! is_array($busStops[$busStopId])
                    )
                ) {
                    $errors[] =
                        "{$id}: bus stop {$busStopId} "
                        .'does not exist.';

                    continue;
                }

                $validated['image'] =
                    $validated['image'] ?? '';

                $validated['imageUrl'] =
                    $validated['imageUrl'] ?? '';

                $validated['busStopId'] =
                    $busStopId;

                $validated['status'] =
                    $validated['status']
                    ?? (
                        $existingAttractions[$id]['status']
                        ?? 'Active'
                    );

                $validated['latitude'] =
                    (float) $validated['latitude'];

                $validated['longitude'] =
                    (float) $validated['longitude'];

                /*
                 * Multi-location PATCH pada setiap field:
                 * field lama seperti rating dan ratingCount
                 * tidak akan dibuang.
                 */
                foreach (
                    $validated as $field => $value
                ) {
                    $updates[
                        'attractions/'
                        .$id
                        .'/'
                        .$field
                    ] = $value;
                }

                if (
                    ! isset($existingAttractions[$id])
                    || ! is_array(
                        $existingAttractions[$id]
                    )
                ) {
                    $updates[
                        'attractions/'.$id.'/createdAt'
                    ] = $now;

                    $updates[
                        'attractions/'.$id.'/rating'
                    ] = 0;

                    $updates[
                        'attractions/'.$id.'/ratingCount'
                    ] = 0;
                }

                $updates[
                    'attractions/'.$id.'/updatedAt'
                ] = $now;

                $importedCount++;
            }

            /*
             * Import dibatalkan sepenuhnya jika satu rekod salah.
             * Ini mengelakkan import separuh siap.
             */
            if ($errors !== []) {
                return back()->withErrors([
                    'json_file' =>
                        "Import cancelled. No data was changed.\n"
                        .implode("\n", $errors),
                ]);
            }

            if ($updates === []) {
                return back()->withErrors([
                    'json_file' =>
                        'No valid attraction records were found.',
                ]);
            }

            $this->firebase->patch('', $updates);

            return redirect()
                ->route('admin.attractions.index')
                ->with(
                    'success',
                    "{$importedCount} attractions imported "
                    .'using Merge/Update successfully.'
                );
        } catch (JsonException $exception) {
            return back()->withErrors([
                'json_file' =>
                    'Invalid JSON format: '
                    .$exception->getMessage(),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'json_file' =>
                    'The attraction JSON could not be imported. '
                    .'Please try again.',
            ]);
        }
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
            'category' => [
                'required',
                Rule::in($this->categories),
            ],
            'status' => [
                'required',
                Rule::in($this->statuses),
            ],
            'description' => [
                'required',
                'string',
                'max:5000',
            ],
            'image' => [
                'nullable',
                'string',
                'max:2048',
                'required_without:imageUrl',
            ],
            'imageUrl' => [
                'nullable',
                'url',
                'max:2048',
                'required_without:image',
            ],
            'location' => [
                'required',
                'string',
                'max:255',
            ],
            'address' => [
                'required',
                'string',
                'max:500',
            ],
            'openingHours' => [
                'required',
                'string',
                'max:255',
            ],
            'entranceFee' => [
                'required',
                'string',
                'max:255',
            ],
            'estimatedDuration' => [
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
            'busStopId' => [
                'nullable',
                'string',
                'max:80',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],
        ];

        if ($creating) {
            $rules['attractionId'] = [
                'required',
                'string',
                'max:80',
                'regex:/^[A-Za-z0-9_-]+$/',
            ];
        }

        $data = $request->validate($rules);

        foreach ($data as $field => $value) {
            if (is_string($value)) {
                $data[$field] = trim($value);
            }
        }

        $data['image'] =
            $data['image'] ?? '';

        $data['imageUrl'] =
            $data['imageUrl'] ?? '';

        $data['busStopId'] =
            $data['busStopId'] ?? '';

        return $data;
    }

    private function importRules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'category' => [
                'required',
                Rule::in($this->categories),
            ],
            'status' => [
                'nullable',
                Rule::in($this->statuses),
            ],
            'description' => [
                'required',
                'string',
                'max:5000',
            ],
            'image' => [
                'nullable',
                'string',
                'max:2048',
                'required_without:imageUrl',
            ],
            'imageUrl' => [
                'nullable',
                'url',
                'max:2048',
                'required_without:image',
            ],
            'location' => [
                'required',
                'string',
                'max:255',
            ],
            'address' => [
                'required',
                'string',
                'max:500',
            ],
            'openingHours' => [
                'required',
                'string',
                'max:255',
            ],
            'entranceFee' => [
                'required',
                'string',
                'max:255',
            ],
            'estimatedDuration' => [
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
            'busStopId' => [
                'nullable',
                'string',
                'max:80',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],
        ];
    }

    private function availableBusStops(): array
    {
        $busStops = $this->firebase->list('busStops');

        uasort(
            $busStops,
            fn ($first, $second): int => strcasecmp(
                (string) ($first['name'] ?? ''),
                (string) ($second['name'] ?? '')
            )
        );

        return $busStops;
    }

    private function validateBusStop(
        string $busStopId
    ): ?string {
        $busStopId = trim($busStopId);

        if ($busStopId === '') {
            return null;
        }

        $busStop = $this->firebase->get(
            'busStops/'.$busStopId
        );

        if (! is_array($busStop)) {
            return "Bus stop {$busStopId} does not exist.";
        }

        return null;
    }

    private function findRelatedBuses(
        string $busStopId,
        mixed $busStop,
        array $buses
    ): array {
        if ($busStopId === '') {
            return [];
        }

        $relatedBusIds = [];

        if (is_array($busStop)) {
            $stopBusIds = $busStop['busIds'] ?? [];

            if (is_array($stopBusIds)) {
                foreach (
                    $stopBusIds as $key => $value
                ) {
                    if (is_string($value)) {
                        $relatedBusIds[$value] = true;
                    } elseif (
                        is_string($key)
                        && $value
                    ) {
                        $relatedBusIds[$key] = true;
                    }
                }
            }
        }

        foreach ($buses as $busId => $bus) {
            if (! is_array($bus)) {
                continue;
            }

            $busStopIds = $bus['busStopIds'] ?? [];

            if (
                is_array($busStopIds)
                && $this->containsReference(
                    $busStopIds,
                    $busStopId
                )
            ) {
                $relatedBusIds[$busId] = true;
            }
        }

        $relatedBuses = [];

        foreach (
            array_keys($relatedBusIds) as $busId
        ) {
            if (
                isset($buses[$busId])
                && is_array($buses[$busId])
            ) {
                $relatedBuses[$busId] =
                    $buses[$busId];
            }
        }

        ksort($relatedBuses);

        return $relatedBuses;
    }

    private function containsReference(
        mixed $data,
        string $reference
    ): bool {
        if (is_string($data)) {
            return $data === $reference;
        }

        if (! is_array($data)) {
            return false;
        }

        foreach ($data as $key => $value) {
            if (
                is_string($key)
                && $key === $reference
                && $value
            ) {
                return true;
            }

            if (
                $this->containsReference(
                    $value,
                    $reference
                )
            ) {
                return true;
            }
        }

        return false;
    }
}