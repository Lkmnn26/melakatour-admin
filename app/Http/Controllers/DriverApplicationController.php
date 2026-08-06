<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class DriverApplicationController extends Controller
{
    private array $statuses = [
        'Pending',
        'Approved',
        'Rejected',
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

        $selectedStatus = trim(
            (string) $request->query('status', '')
        );

        try {
            $allApplications = $this->firebase->list(
                'driverApplications'
            );
        } catch (Throwable $exception) {
            report($exception);

            $allApplications = [];
        }

        /*
         * Statistik dikira sebelum carian dan penapis digunakan.
         */
        $statistics = [
            'All' => count($allApplications),
            'Pending' => 0,
            'Approved' => 0,
            'Rejected' => 0,
        ];

        foreach ($allApplications as $application) {
            if (! is_array($application)) {
                continue;
            }

            $status = $this->normaliseStatus(
                $application['status'] ?? 'Pending'
            );

            $statistics[$status]++;
        }

        $applications = array_filter(
            $allApplications,
            function (
                mixed $application,
                string|int $applicationId
            ) use ($search, $selectedStatus): bool {
                if (! is_array($application)) {
                    return false;
                }

                $status = $this->normaliseStatus(
                    $application['status'] ?? 'Pending'
                );

                if (
                    in_array(
                        $selectedStatus,
                        $this->statuses,
                        true
                    )
                    && $status !== $selectedStatus
                ) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                $searchableText = implode(' ', [
                    (string) $applicationId,
                    (string) (
                        $application['username']
                        ?? $application['name']
                        ?? ''
                    ),
                    (string) ($application['email'] ?? ''),
                    (string) ($application['phone'] ?? ''),
                    (string) (
                        $application['licenseNumber'] ?? ''
                    ),
                    (string) ($application['userId'] ?? ''),
                    (string) (
                        $application['assignedBusId'] ?? ''
                    ),
                    $status,
                ]);

                return str_contains(
                    strtolower($searchableText),
                    strtolower($search)
                );
            },
            ARRAY_FILTER_USE_BOTH
        );

        /*
         * Permohonan terbaharu dipaparkan dahulu.
         */
        uasort(
            $applications,
            function (
                mixed $first,
                mixed $second
            ): int {
                $firstDate = is_array($first)
                    ? (string) ($first['appliedAt'] ?? '')
                    : '';

                $secondDate = is_array($second)
                    ? (string) ($second['appliedAt'] ?? '')
                    : '';

                return strcmp($secondDate, $firstDate);
            }
        );

        return view('applications.index', [
            'applications' => $applications,
            'statuses' => $this->statuses,
            'selectedStatus' => in_array(
                $selectedStatus,
                $this->statuses,
                true
            ) ? $selectedStatus : '',
            'search' => $search,
            'statistics' => $statistics,
        ]);
    }

    public function show(string $id): View|RedirectResponse
    {
        try {
            $application = $this->firebase->get(
                'driverApplications/'.$id
            );

            if (! is_array($application)) {
                return redirect()
                    ->route('admin.applications.index')
                    ->withErrors([
                        'application' =>
                            'The driver application was not found.',
                    ]);
            }

            $application['status'] =
                $this->normaliseStatus(
                    $application['status'] ?? 'Pending'
                );

            $buses = $this->firebase->list('buses');

            /*
             * Maklumat assignment ditambah untuk membantu admin
             * memilih bas yang masih tersedia.
             */
            foreach ($buses as $busId => &$bus) {
                if (! is_array($bus)) {
                    $bus = [];
                }

                $driverId = trim(
                    (string) ($bus['driverId'] ?? '')
                );

                $bus['_isAvailable'] =
                    $driverId === ''
                    || $driverId === (
                        $application['userId'] ?? ''
                    );

                if ($driverId !== '') {
                    $driver = $this->firebase->get(
                        'users/'.$driverId
                    );

                    $bus['_driverName'] = is_array($driver)
                        ? (
                            $driver['username']
                            ?? $driver['name']
                            ?? $driver['email']
                            ?? $driverId
                        )
                        : $driverId;
                } else {
                    $bus['_driverName'] = '';
                }
            }

            unset($bus);

            uasort(
                $buses,
                fn (mixed $first, mixed $second): int =>
                    strcasecmp(
                        is_array($first)
                            ? (string) (
                                $first['name']
                                ?? $first['busNumber']
                                ?? ''
                            )
                            : '',
                        is_array($second)
                            ? (string) (
                                $second['name']
                                ?? $second['busNumber']
                                ?? ''
                            )
                            : ''
                    )
            );

            return view('applications.show', [
                'id' => $id,
                'application' => $application,
                'buses' => $buses,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.applications.index')
                ->withErrors([
                    'application' =>
                        'The application details could not be loaded.',
                ]);
        }
    }

    public function approve(
        Request $request,
        string $id
    ): RedirectResponse {
        $data = $request->validate([
            'assignedBusId' => [
                'required',
                'string',
                'max:80',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],
            'adminNote' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        try {
            $application = $this->firebase->get(
                'driverApplications/'.$id
            );

            if (! is_array($application)) {
                return back()->withErrors([
                    'application' =>
                        'The driver application was not found.',
                ]);
            }

            $applicationStatus =
                $this->normaliseStatus(
                    $application['status'] ?? 'Pending'
                );

            if ($applicationStatus !== 'Pending') {
                return back()->withErrors([
                    'application' =>
                        "This application has already been "
                        .strtolower($applicationStatus).'.',
                ]);
            }

            $userId = trim(
                (string) ($application['userId'] ?? '')
            );

            if ($userId === '') {
                return back()->withErrors([
                    'application' =>
                        'This application is not connected '
                        .'to a user account.',
                ]);
            }

            $user = $this->firebase->get(
                'users/'.$userId
            );

            if (! is_array($user)) {
                return back()->withErrors([
                    'application' =>
                        'The applicant user account was not found.',
                ]);
            }

            $selectedBusId = $data['assignedBusId'];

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
                (string) ($selectedBus['driverId'] ?? '')
            );

            /*
             * Satu bas hanya boleh ditugaskan kepada seorang driver.
             */
            if (
                $selectedBusDriverId !== ''
                && $selectedBusDriverId !== $userId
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
                            ."assigned to {$driverName}.",
                    ]);
            }

            $existingBusId = trim(
                (string) ($user['assignedBusId'] ?? '')
            );

            /*
             * Elakkan assignment lama ditukar secara tidak sengaja.
             */
            if (
                $existingBusId !== ''
                && $existingBusId !== $selectedBusId
            ) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'assignedBusId' =>
                            "This applicant is already assigned "
                            ."to {$existingBusId}. Change the "
                            ."assignment through Manage Drivers.",
                    ]);
            }

            $now = $this->firebase->now();

            $driverEmail = (
                $user['email']
                ?? $application['email']
                ?? ''
            );

            $adminNote = trim(
                (string) ($data['adminNote'] ?? '')
            );

            /*
             * Semua rekod berkaitan dikemas kini melalui satu
             * multi-location Firebase PATCH.
             */
            $updates = [
                'users/'.$userId.'/role' =>
                    'driver',

                'users/'.$userId.'/assignedBusId' =>
                    $selectedBusId,

                'users/'.$userId.'/updatedAt' =>
                    $now,

                'buses/'.$selectedBusId.'/driverId' =>
                    $userId,

                'buses/'.$selectedBusId.'/driverEmail' =>
                    $driverEmail,

                'buses/'.$selectedBusId.'/isTracking' =>
                    false,

                'buses/'.$selectedBusId.'/updatedAt' =>
                    $now,

                'driverApplications/'.$id.'/status' =>
                    'Approved',

                'driverApplications/'.$id.'/assignedBusId' =>
                    $selectedBusId,

                'driverApplications/'.$id.'/adminNote' =>
                    $adminNote,

                'driverApplications/'.$id.'/rejectionReason' =>
                    '',

                'driverApplications/'.$id.'/reviewedAt' =>
                    $now,

                'driverApplications/'.$id.'/reviewedBy' =>
                    session('admin.email', 'Admin'),
            ];

            $this->firebase->patch('', $updates);

            return redirect()
                ->route('admin.applications.show', $id)
                ->with(
                    'success',
                    "Application approved successfully. "
                    ."Bus {$selectedBusId} has been assigned."
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors([
                    'application' =>
                        'The application could not be approved. '
                        .'Please try again.',
                ]);
        }
    }

    public function reject(
        Request $request,
        string $id
    ): RedirectResponse {
        $data = $request->validate([
            'rejectionReason' => [
                'required',
                'string',
                'min:5',
                'max:1000',
            ],
            'adminNote' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        try {
            $application = $this->firebase->get(
                'driverApplications/'.$id
            );

            if (! is_array($application)) {
                return back()->withErrors([
                    'application' =>
                        'The driver application was not found.',
                ]);
            }

            $applicationStatus =
                $this->normaliseStatus(
                    $application['status'] ?? 'Pending'
                );

            if ($applicationStatus !== 'Pending') {
                return back()->withErrors([
                    'application' =>
                        "This application has already been "
                        .strtolower($applicationStatus).'.',
                ]);
            }

            $now = $this->firebase->now();

            $this->firebase->patch(
                'driverApplications/'.$id,
                [
                    'status' => 'Rejected',
                    'assignedBusId' => '',
                    'rejectionReason' =>
                        trim($data['rejectionReason']),
                    'adminNote' => trim(
                        (string) ($data['adminNote'] ?? '')
                    ),
                    'reviewedAt' => $now,
                    'reviewedBy' =>
                        session('admin.email', 'Admin'),
                ]
            );

            return redirect()
                ->route('admin.applications.show', $id)
                ->with(
                    'success',
                    'Application rejected successfully.'
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors([
                    'application' =>
                        'The application could not be rejected. '
                        .'Please try again.',
                ]);
        }
    }

    private function normaliseStatus(mixed $status): string
    {
        $status = ucfirst(
            strtolower(trim((string) $status))
        );

        return in_array(
            $status,
            $this->statuses,
            true
        ) ? $status : 'Pending';
    }
}