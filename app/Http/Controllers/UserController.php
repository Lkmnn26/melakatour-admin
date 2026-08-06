<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class UserController extends Controller
{
    private array $roles = [
        'user',
        'driver',
        'admin',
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

        $selectedRole = trim(
            (string) $request->query('role', '')
        );

        try {
            $users = $this->firebase->list('users');
            $buses = $this->firebase->list('buses');

            $loadError = false;
        } catch (Throwable $exception) {
            report($exception);

            $users = [];
            $buses = [];
            $loadError = true;
        }

        /*
         * Buang rekod Firebase yang bukan array.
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
         * Sediakan statistik berdasarkan semua akaun.
         * Statistik tidak berubah apabila carian digunakan.
         */
        $statistics = [
            'total' => count($users),
            'users' => 0,
            'drivers' => 0,
            'admins' => 0,
            'assignedDrivers' => 0,
        ];

        foreach ($users as $uid => &$user) {
            $role = strtolower(
                trim((string) ($user['role'] ?? 'user'))
            );

            if (! in_array($role, $this->roles, true)) {
                $role = 'user';
            }

            $user['role'] = $role;

            $assignedBusId = trim(
                (string) ($user['assignedBusId'] ?? '')
            );

            $assignedBus = $assignedBusId !== ''
                ? ($buses[$assignedBusId] ?? null)
                : null;

            $user['_assignedBus'] = $assignedBus;
            $user['_hasAssignment'] =
                $role === 'driver'
                && $assignedBusId !== '';

            $user['_assignmentConsistent'] =
                $assignedBusId === ''
                || (
                    is_array($assignedBus)
                    && trim(
                        (string) ($assignedBus['driverId'] ?? '')
                    ) === (string) $uid
                );

            match ($role) {
                'admin' => $statistics['admins']++,
                'driver' => $statistics['drivers']++,
                default => $statistics['users']++,
            };

            if (
                $role === 'driver'
                && $assignedBusId !== ''
            ) {
                $statistics['assignedDrivers']++;
            }
        }

        unset($user);

        /*
         * Gunakan role yang sah sahaja.
         */
        if (
            ! in_array(
                $selectedRole,
                $this->roles,
                true
            )
        ) {
            $selectedRole = '';
        }

        /*
         * Penapisan senarai berdasarkan role dan carian.
         */
        $filteredUsers = array_filter(
            $users,
            function (
                array $user,
                string|int $uid
            ) use (
                $selectedRole,
                $search
            ): bool {
                $role = $user['role'] ?? 'user';

                if (
                    $selectedRole !== ''
                    && $role !== $selectedRole
                ) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                $assignedBus = $user['_assignedBus'] ?? null;

                $searchableText = implode(' ', [
                    (string) $uid,
                    (string) (
                        $user['username']
                        ?? $user['name']
                        ?? ''
                    ),
                    (string) ($user['email'] ?? ''),
                    (string) ($user['phone'] ?? ''),
                    (string) ($user['address'] ?? ''),
                    (string) (
                        $user['assignedBusId'] ?? ''
                    ),
                    is_array($assignedBus)
                        ? (string) (
                            $assignedBus['name']
                            ?? $assignedBus['busName']
                            ?? $assignedBus['busNumber']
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
                    mb_strtolower($searchableText),
                    mb_strtolower($search)
                );
            },
            ARRAY_FILTER_USE_BOTH
        );

        /*
         * Susun pengguna mengikut nama.
         */
        uasort(
            $filteredUsers,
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

        return view('users.index', [
            'users' => $filteredUsers,
            'roles' => $this->roles,
            'statistics' => $statistics,
            'search' => $search,
            'selectedRole' => $selectedRole,
            'loadError' => $loadError,
        ]);
    }

    public function updateRole(
        Request $request,
        string $uid
    ): RedirectResponse {
        /*
         * Elakkan admin menukar role akaun sendiri.
         */
        if (
            (string) $uid
            === (string) session('admin.uid')
        ) {
            return back()->withErrors([
                'role' =>
                    'You cannot change your own admin role.',
            ]);
        }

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
                    'role' => 'The selected user was not found.',
                ]);
            }

            $currentRole = strtolower(
                trim((string) ($user['role'] ?? 'user'))
            );

            $newRole = $data['role'];

            if ($currentRole === $newRole) {
                return redirect()
                    ->route('admin.users.index')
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
             * Jika driver ditukar kepada user atau admin,
             * kosongkan assignment pada kedua-dua node.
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
                    $assignedBus = $this->firebase->get(
                        'buses/'.$assignedBusId
                    );

                    /*
                     * Rekod bas hanya dibersihkan jika driverId
                     * masih benar-benar merujuk pengguna ini.
                     */
                    if (
                        is_array($assignedBus)
                        && trim(
                            (string) (
                                $assignedBus['driverId'] ?? ''
                            )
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

            /*
             * Multi-location update memastikan users dan buses
             * dikemas kini dalam satu permintaan Firebase.
             */
            $this->firebase->patch('', $updates);

            return redirect()
                ->route('admin.users.index')
                ->with(
                    'success',
                    "User role changed from {$currentRole} "
                    ."to {$newRole} successfully."
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors([
                    'role' =>
                        'The user role could not be updated. '
                        .'Please try again.',
                ]);
        }
    }
}