<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class DriverController extends Controller
{
    private array $roles = [
        'user',
        'driver',
        'admin',
    ];

    private array $assignmentFilters = [
        'assigned',
        'unassigned',
    ];

    private array $trackingFilters = [
        'tracking',
        'not_tracking',
    ];

    public function __construct(
        private FirebaseService $firebase
    ) {
    }

    public function index(Request $request): View
    {
        $search = trim(
            (string) $request->query('search', '')
        );

        $assignment = trim(
            (string) $request->query('assignment', '')
        );

        $tracking = trim(
            (string) $request->query('tracking', '')
        );

        try {
            $users = $this->firebase->list('users');
            $buses = $this->firebase->list('buses');
        } catch (Throwable $exception) {
            report($exception);

            $users = [];
            $buses = [];
        }

        /*
         * Pastikan hanya data berbentuk array digunakan.
         */
        $users = array_filter(
            $users,
            fn (mixed $user): bool => is_array($user)
        );

        $buses = array_filter(
            $buses,
            fn (mixed $bus): bool => is_array($bus)
        );

        /*
         * Ambil semua pengguna yang mempunyai role driver.
         */
        $allDrivers = array_filter(
            $users,
            fn (array $user): bool =>
                strtolower(
                    trim((string) ($user['role'] ?? ''))
                ) === 'driver'
        );

        $statistics = [
            'total' => count($allDrivers),
            'assigned' => 0,
            'unassigned' => 0,
            'tracking' => 0,
            'notTracking' => 0,
        ];

        foreach ($allDrivers as $uid => &$driver) {
            $assignedBusId = trim(
                (string) ($driver['assignedBusId'] ?? '')
            );

            $assignedBus = $assignedBusId !== ''
                ? ($buses[$assignedBusId] ?? null)
                : null;

            $hasAssignment = $assignedBusId !== '';
            $isTracking = is_array($assignedBus)
                && filter_var(
                    $assignedBus['isTracking'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                );

            /*
             * Data tambahan untuk digunakan oleh halaman Blade.
             */
            $driver['_assignedBus'] = $assignedBus;
            $driver['_hasAssignment'] = $hasAssignment;
            $driver['_isTracking'] = $isTracking;
            $driver['_assignmentConsistent'] =
                ! $hasAssignment
                || (
                    is_array($assignedBus)
                    && trim(
                        (string) ($assignedBus['driverId'] ?? '')
                    ) === (string) $uid
                );

            if ($hasAssignment) {
                $statistics['assigned']++;
            } else {
                $statistics['unassigned']++;
            }

            if ($isTracking) {
                $statistics['tracking']++;
            } else {
                $statistics['notTracking']++;
            }
        }

        unset($driver);

        /*
         * Carian dan penapis hanya mempengaruhi senarai paparan.
         * Statistik kekal berdasarkan semua driver.
         */
        $drivers = array_filter(
            $allDrivers,
            function (
                array $driver,
                string|int $uid
            ) use (
                $search,
                $assignment,
                $tracking
            ): bool {
                $hasAssignment = (bool) (
                    $driver['_hasAssignment'] ?? false
                );

                $isTracking = (bool) (
                    $driver['_isTracking'] ?? false
                );

                if (
                    $assignment === 'assigned'
                    && ! $hasAssignment
                ) {
                    return false;
                }

                if (
                    $assignment === 'unassigned'
                    && $hasAssignment
                ) {
                    return false;
                }

                if (
                    $tracking === 'tracking'
                    && ! $isTracking
                ) {
                    return false;
                }

                if (
                    $tracking === 'not_tracking'
                    && $isTracking
                ) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                $assignedBus = $driver['_assignedBus'] ?? null;

                $searchableText = implode(' ', [
                    (string) $uid,
                    (string) (
                        $driver['username']
                        ?? $driver['name']
                        ?? ''
                    ),
                    (string) ($driver['email'] ?? ''),
                    (string) ($driver['phone'] ?? ''),
                    (string) ($driver['address'] ?? ''),
                    (string) (
                        $driver['assignedBusId'] ?? ''
                    ),
                    is_array($assignedBus)
                        ? (string) (
                            $assignedBus['name']
                            ?? $assignedBus['busName']
                            ?? ''
                        )
                        : '',
                    is_array($assignedBus)
                        ? (string) (
                            $assignedBus['routeName']
                            ?? $assignedBus['routeId']
                            ?? ''
                        )
                        : '',
                ]);

                return str_contains(
                    strtolower($searchableText),
                    strtolower($search)
                );
            },
            ARRAY_FILTER_USE_BOTH
        );

        /*
         * Susun mengikut nama driver.
         */
        uasort(
            $drivers,
            fn (array $first, array $second): int =>
                strcasecmp(
                    (string) (
                        $first['username']
                        ?? $first['name']
                        ?? $first['email']
                        ?? ''
                    ),
                    (string) (
                        $second['username']
                        ?? $second['name']
                        ?? $second['email']
                        ?? ''
                    )
                )
        );

        /*
         * Susun bas mengikut ID atau nama.
         */
        uksort(
            $buses,
            fn (string|int $first, string|int $second): int =>
                strnatcasecmp(
                    (string) $first,
                    (string) $second
                )
        );

        return view('drivers.index', [
            'drivers' => $drivers,
            'allDrivers' => $allDrivers,
            'buses' => $buses,
            'statistics' => $statistics,
            'search' => $search,
            'selectedAssignment' => in_array(
                $assignment,
                $this->assignmentFilters,
                true
            ) ? $assignment : '',
            'selectedTracking' => in_array(
                $tracking,
                $this->trackingFilters,
                true
            ) ? $tracking : '',
        ]);
    }

    public function updateRole(
        Request $request,
        string $uid
    ): RedirectResponse {
        $data = $request->validate([
            'role' => [
                'required',
                'string',
                'in:'.implode(',', $this->roles),
            ],
        ]);

        try {
            $user = $this->firebase->get(
                'users/'.$uid
            );

            if (! is_array($user)) {
                return back()->withErrors([
                    'role' => 'User could not be found.',
                ]);
            }

            $currentRole = strtolower(
                trim((string) ($user['role'] ?? 'user'))
            );

            $newRole = $data['role'];

            if ($currentRole === $newRole) {
                return redirect()
                    ->route('admin.drivers.index')
                    ->with(
                        'success',
                        'The user already has this role.'
                    );
            }

            $now = $this->firebase->now();

            $updates = [
                'users/'.$uid.'/role' => $newRole,
                'users/'.$uid.'/updatedAt' => $now,
            ];

            /*
             * Jika role driver ditukar kepada user atau admin,
             * assignment dan tracking bas mesti dibersihkan.
             */
            if ($newRole !== 'driver') {
                $assignedBusId = trim(
                    (string) (
                        $user['assignedBusId'] ?? ''
                    )
                );

                $updates[
                    'users/'.$uid.'/assignedBusId'
                ] = '';

                if ($assignedBusId !== '') {
                    $bus = $this->firebase->get(
                        'buses/'.$assignedBusId
                    );

                    if (
                        is_array($bus)
                        && trim(
                            (string) ($bus['driverId'] ?? '')
                        ) === $uid
                    ) {
                        $updates[
                            'buses/'.$assignedBusId.'/driverId'
                        ] = '';

                        $updates[
                            'buses/'.$assignedBusId.'/driverEmail'
                        ] = '';

                        $updates[
                            'buses/'.$assignedBusId.'/isTracking'
                        ] = false;

                        $updates[
                            'buses/'.$assignedBusId.'/updatedAt'
                        ] = $now;
                    }
                }
            }

            $this->firebase->patch('', $updates);

            return redirect()
                ->route('admin.drivers.index')
                ->with(
                    'success',
                    "User role changed to {$newRole} successfully."
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'role' =>
                    'The user role could not be updated. '
                    .'Please try again.',
            ]);
        }
    }

    public function assignBus(
        Request $request,
        string $uid
    ): RedirectResponse {
        $data = $request->validate([
            'assignedBusId' => [
                'required',
                'string',
                'max:80',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],
        ]);

        try {
            $selectedBusId = trim(
                $data['assignedBusId']
            );

            $user = $this->firebase->get(
                'users/'.$uid
            );

            if (! is_array($user)) {
                return back()->withErrors([
                    'assignedBusId' =>
                        'Driver could not be found.',
                ]);
            }

            if (
                strtolower(
                    trim((string) ($user['role'] ?? ''))
                ) !== 'driver'
            ) {
                return back()->withErrors([
                    'assignedBusId' =>
                        'This user is not registered as a driver.',
                ]);
            }

            $selectedBus = $this->firebase->get(
                'buses/'.$selectedBusId
            );

            if (! is_array($selectedBus)) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'assignedBusId' =>
                            'The selected bus does not exist.',
                    ]);
            }

            $selectedBusDriverId = trim(
                (string) (
                    $selectedBus['driverId'] ?? ''
                )
            );

            /*
             * Elakkan satu bas ditugaskan kepada dua driver.
             */
            if (
                $selectedBusDriverId !== ''
                && $selectedBusDriverId !== $uid
            ) {
                $assignedDriver = $this->firebase->get(
                    'users/'.$selectedBusDriverId
                );

                $driverName = is_array($assignedDriver)
                    ? (
                        $assignedDriver['username']
                        ?? $assignedDriver['name']
                        ?? $assignedDriver['email']
                        ?? $selectedBusDriverId
                    )
                    : $selectedBusDriverId;

                return back()
                    ->withInput()
                    ->withErrors([
                        'assignedBusId' =>
                            "Bus {$selectedBusId} is already "
                            ."assigned to {$driverName}. "
                            .'Unassign the current driver first.',
                    ]);
            }

            $oldBusId = trim(
                (string) (
                    $user['assignedBusId'] ?? ''
                )
            );

            /*
             * Tiada perubahan jika bas yang sama dipilih.
             */
            if (
                $oldBusId === $selectedBusId
                && $selectedBusDriverId === $uid
            ) {
                return redirect()
                    ->route('admin.drivers.index')
                    ->with(
                        'success',
                        "Bus {$selectedBusId} is already "
                        .'assigned to this driver.'
                    );
            }

            $now = $this->firebase->now();

            $updates = [
                'users/'.$uid.'/assignedBusId' =>
                    $selectedBusId,

                'users/'.$uid.'/role' =>
                    'driver',

                'users/'.$uid.'/updatedAt' =>
                    $now,

                'buses/'.$selectedBusId.'/driverId' =>
                    $uid,

                'buses/'.$selectedBusId.'/driverEmail' =>
                    $user['email'] ?? '',

                /*
                 * Tracking dimulakan oleh aplikasi driver,
                 * bukan semasa assignment dibuat.
                 */
                'buses/'.$selectedBusId.'/isTracking' =>
                    false,

                'buses/'.$selectedBusId.'/updatedAt' =>
                    $now,
            ];

            /*
             * Jika driver berpindah ke bas baharu,
             * kosongkan rekod bas lama dengan selamat.
             */
            if (
                $oldBusId !== ''
                && $oldBusId !== $selectedBusId
            ) {
                $oldBus = $this->firebase->get(
                    'buses/'.$oldBusId
                );

                if (
                    is_array($oldBus)
                    && trim(
                        (string) ($oldBus['driverId'] ?? '')
                    ) === $uid
                ) {
                    $updates[
                        'buses/'.$oldBusId.'/driverId'
                    ] = '';

                    $updates[
                        'buses/'.$oldBusId.'/driverEmail'
                    ] = '';

                    $updates[
                        'buses/'.$oldBusId.'/isTracking'
                    ] = false;

                    $updates[
                        'buses/'.$oldBusId.'/updatedAt'
                    ] = $now;
                }
            }

            $this->firebase->patch('', $updates);

            return redirect()
                ->route('admin.drivers.index')
                ->with(
                    'success',
                    "Bus {$selectedBusId} assigned "
                    .'to the driver successfully.'
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors([
                    'assignedBusId' =>
                        'The bus assignment could not be saved. '
                        .'Please try again.',
                ]);
        }
    }

    public function unassignBus(
        string $uid
    ): RedirectResponse {
        try {
            $user = $this->firebase->get(
                'users/'.$uid
            );

            if (! is_array($user)) {
                return back()->withErrors([
                    'assignedBusId' =>
                        'Driver could not be found.',
                ]);
            }

            $assignedBusId = trim(
                (string) (
                    $user['assignedBusId'] ?? ''
                )
            );

            if ($assignedBusId === '') {
                return redirect()
                    ->route('admin.drivers.index')
                    ->with(
                        'success',
                        'This driver has no assigned bus.'
                    );
            }

            $now = $this->firebase->now();

            $updates = [
                'users/'.$uid.'/assignedBusId' => '',
                'users/'.$uid.'/updatedAt' => $now,
            ];

            $bus = $this->firebase->get(
                'buses/'.$assignedBusId
            );

            /*
             * Kosongkan bas hanya jika driverId masih sepadan.
             * Ini mengelakkan assignment orang lain terpadam.
             */
            if (
                is_array($bus)
                && trim(
                    (string) ($bus['driverId'] ?? '')
                ) === $uid
            ) {
                $updates[
                    'buses/'.$assignedBusId.'/driverId'
                ] = '';

                $updates[
                    'buses/'.$assignedBusId.'/driverEmail'
                ] = '';

                $updates[
                    'buses/'.$assignedBusId.'/isTracking'
                ] = false;

                $updates[
                    'buses/'.$assignedBusId.'/updatedAt'
                ] = $now;
            }

            $this->firebase->patch('', $updates);

            return redirect()
                ->route('admin.drivers.index')
                ->with(
                    'success',
                    "Driver unassigned from bus "
                    ."{$assignedBusId} successfully."
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'assignedBusId' =>
                    'The bus could not be unassigned. '
                    .'Please try again.',
            ]);
        }
    }
}