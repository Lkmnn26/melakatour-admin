@extends('layouts.admin')

@section('title', 'Manage Drivers')

@section('content')
    <style>
        .driver-statistics {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }

        .driver-statistic {
            padding: 17px;
            border: 1px solid #dbe5ee;
            border-radius: 12px;
            background: #ffffff;
        }

        .driver-statistic .label {
            color: #64748b;
            font-size: 13px;
        }

        .driver-statistic .value {
            display: block;
            margin-top: 7px;
            color: #12324a;
            font-size: 25px;
            font-weight: 800;
        }

        .driver-statistic.assigned {
            border-left: 4px solid #1e88e5;
        }

        .driver-statistic.unassigned {
            border-left: 4px solid #f59e0b;
        }

        .driver-statistic.tracking {
            border-left: 4px solid #22c55e;
        }

        .driver-statistic.offline {
            border-left: 4px solid #94a3b8;
        }

        .driver-filter {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 12px;
            width: 100%;
        }

        .driver-filter-field {
            min-width: 180px;
        }

        .driver-filter-field.search {
            flex: 1;
            min-width: 260px;
        }

        .driver-filter-field label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 700;
        }

        .driver-filter-field input,
        .driver-filter-field select {
            width: 100%;
        }

        .driver-information {
            min-width: 220px;
        }

        .driver-information .email,
        .driver-information .uid {
            display: block;
            margin-top: 5px;
        }

        .assignment-form {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 320px;
        }

        .assignment-form select {
            min-width: 230px;
            flex: 1;
        }

        .bus-details {
            min-width: 180px;
            line-height: 1.55;
        }

        .bus-details .bus-name,
        .bus-details .route {
            display: block;
            margin-top: 4px;
        }

        .tracking-status {
            display: inline-block;
            margin-top: 7px;
            padding: 4px 8px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #64748b;
            font-size: 12px;
            font-weight: 700;
        }

        .tracking-status.active {
            background: #dcfce7;
            color: #15803d;
        }

        .consistency-warning {
            display: block;
            margin-top: 7px;
            color: #b45309;
            font-size: 12px;
            font-weight: 600;
        }

        .driver-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            min-width: 150px;
        }

        .role-form {
            margin-top: 10px;
        }

        .role-form select {
            width: 100%;
            margin-bottom: 7px;
        }

        .empty-result {
            padding: 35px 20px;
            color: #64748b;
            text-align: center;
        }

        @media (max-width: 1100px) {
            .driver-statistics {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 720px) {
            .driver-statistics {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .driver-filter-field,
            .driver-filter-field.search {
                width: 100%;
                min-width: 0;
            }

            .assignment-form {
                min-width: 260px;
            }
        }

        @media (max-width: 480px) {
            .driver-statistics {
                grid-template-columns: 1fr;
            }
        }
    </style>

    @if (session('success'))
        <div class="alert success">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert error">
            <strong>Unable to complete the request:</strong>

            <ul style="margin: 8px 0 0 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="driver-statistics">
        <div class="driver-statistic">
            <span class="label">Total Drivers</span>

            <span class="value">
                {{ $statistics['total'] ?? 0 }}
            </span>
        </div>

        <div class="driver-statistic assigned">
            <span class="label">Assigned</span>

            <span class="value">
                {{ $statistics['assigned'] ?? 0 }}
            </span>
        </div>

        <div class="driver-statistic unassigned">
            <span class="label">Unassigned</span>

            <span class="value">
                {{ $statistics['unassigned'] ?? 0 }}
            </span>
        </div>

        <div class="driver-statistic tracking">
            <span class="label">Currently Tracking</span>

            <span class="value">
                {{ $statistics['tracking'] ?? 0 }}
            </span>
        </div>

        <div class="driver-statistic offline">
            <span class="label">Not Tracking</span>

            <span class="value">
                {{ $statistics['notTracking'] ?? 0 }}
            </span>
        </div>
    </div>

    <div class="toolbar">
        <form
            class="driver-filter"
            method="GET"
            action="{{ route('admin.drivers.index') }}"
        >
            <div class="driver-filter-field search">
                <label for="search">Search Driver</label>

                <input
                    id="search"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Name, email, phone, UID, bus or route..."
                >
            </div>

            <div class="driver-filter-field">
                <label for="assignment">Bus Assignment</label>

                <select id="assignment" name="assignment">
                    <option value="">All assignments</option>

                    <option
                        value="assigned"
                        @selected($selectedAssignment === 'assigned')
                    >
                        Assigned
                    </option>

                    <option
                        value="unassigned"
                        @selected($selectedAssignment === 'unassigned')
                    >
                        Unassigned
                    </option>
                </select>
            </div>

            <div class="driver-filter-field">
                <label for="tracking">Tracking Status</label>

                <select id="tracking" name="tracking">
                    <option value="">All tracking statuses</option>

                    <option
                        value="tracking"
                        @selected($selectedTracking === 'tracking')
                    >
                        Tracking
                    </option>

                    <option
                        value="not_tracking"
                        @selected($selectedTracking === 'not_tracking')
                    >
                        Not Tracking
                    </option>
                </select>
            </div>

            <button class="btn secondary" type="submit">
                Search
            </button>

            @if (
                $search !== ''
                || $selectedAssignment !== ''
                || $selectedTracking !== ''
            )
                <a
                    class="btn ghost"
                    href="{{ route('admin.drivers.index') }}"
                >
                    Reset
                </a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Driver</th>
                    <th>Contact</th>
                    <th>Assigned Bus</th>
                    <th>Assign / Change Bus</th>
                    <th>Account Action</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($drivers as $uid => $driver)
                    @php
                        $driverName = $driver['username']
                            ?? $driver['name']
                            ?? 'Unnamed Driver';

                        $assignedBusId = trim(
                            (string) ($driver['assignedBusId'] ?? '')
                        );

                        $assignedBus = $driver['_assignedBus'] ?? null;

                        $hasAssignment = (bool) (
                            $driver['_hasAssignment'] ?? false
                        );

                        $isTracking = (bool) (
                            $driver['_isTracking'] ?? false
                        );

                        $assignmentConsistent = (bool) (
                            $driver['_assignmentConsistent'] ?? true
                        );
                    @endphp

                    <tr>
                        <td class="driver-information">
                            <strong>{{ $driverName }}</strong>

                            <span class="email">
                                {{ $driver['email'] ?? '-' }}
                            </span>

                            <span class="muted uid">
                                UID:
                                <span class="code">{{ $uid }}</span>
                            </span>

                            @if (! empty($driver['address']))
                                <span class="muted uid">
                                    {{ $driver['address'] }}
                                </span>
                            @endif
                        </td>

                        <td>
                            {{ $driver['phone'] ?? '-' }}
                        </td>

                        <td class="bus-details">
                            @if ($hasAssignment)
                                <strong>
                                    <span class="code">
                                        {{ $assignedBusId }}
                                    </span>
                                </strong>

                                @if (is_array($assignedBus))
                                    <span class="bus-name">
                                        {{ $assignedBus['name']
                                            ?? $assignedBus['busName']
                                            ?? $assignedBus['busNumber']
                                            ?? 'Unnamed Bus' }}
                                    </span>

                                    <span class="muted route">
                                        Route:
                                        {{ $assignedBus['routeName']
                                            ?? $assignedBus['routeId']
                                            ?? 'Not assigned' }}
                                    </span>

                                    <span
                                        class="tracking-status {{
                                            $isTracking ? 'active' : ''
                                        }}"
                                    >
                                        {{ $isTracking
                                            ? '● Tracking'
                                            : 'Not Tracking' }}
                                    </span>
                                @else
                                    <span class="consistency-warning">
                                        Bus record not found in Firebase.
                                    </span>
                                @endif

                                @unless ($assignmentConsistent)
                                    <span class="consistency-warning">
                                        Warning: the bus driver record does
                                        not match this user.
                                    </span>
                                @endunless
                            @else
                                <span class="muted">
                                    Not assigned
                                </span>
                            @endif
                        </td>

                        <td>
                            <form
                                class="assignment-form"
                                method="POST"
                                action="{{
                                    route(
                                        'admin.drivers.assign-bus',
                                        $uid
                                    )
                                }}"
                                onsubmit="
                                    return confirm(
                                        'Assign the selected bus to this driver?'
                                    );
                                "
                            >
                                @csrf
                                @method('PATCH')

                                <select name="assignedBusId" required>
                                    <option value="">
                                        Select an available bus
                                    </option>

                                    @foreach ($buses as $busId => $bus)
                                        @php
                                            $busDriverId = trim(
                                                (string) (
                                                    $bus['driverId'] ?? ''
                                                )
                                            );

                                            $assignedToOtherDriver =
                                                $busDriverId !== ''
                                                && $busDriverId !== (string) $uid;

                                            $busOwner = $busDriverId !== ''
                                                ? ($allDrivers[$busDriverId]
                                                    ?? null)
                                                : null;

                                            $busOwnerName = is_array($busOwner)
                                                ? (
                                                    $busOwner['username']
                                                    ?? $busOwner['name']
                                                    ?? $busOwner['email']
                                                    ?? $busDriverId
                                                )
                                                : $busDriverId;

                                            $busName = $bus['name']
                                                ?? $bus['busName']
                                                ?? $bus['busNumber']
                                                ?? 'Unnamed Bus';

                                            $routeLabel = $bus['routeName']
                                                ?? $bus['routeId']
                                                ?? 'No route';
                                        @endphp

                                        <option
                                            value="{{ $busId }}"
                                            @selected(
                                                $assignedBusId
                                                === (string) $busId
                                            )
                                            @disabled($assignedToOtherDriver)
                                        >
                                            {{ $busId }} — {{ $busName }}
                                            — {{ $routeLabel }}

                                            @if ($assignedToOtherDriver)
                                                — Assigned to
                                                {{ $busOwnerName }}
                                            @elseif (
                                                $assignedBusId
                                                === (string) $busId
                                            )
                                                — Current bus
                                            @else
                                                — Available
                                            @endif
                                        </option>
                                    @endforeach
                                </select>

                                <button class="btn small" type="submit">
                                    {{ $hasAssignment ? 'Change' : 'Assign' }}
                                </button>
                            </form>
                        </td>

                        <td>
                            <div class="driver-actions">
                                @if ($hasAssignment)
                                    <form
                                        method="POST"
                                        action="{{
                                            route(
                                                'admin.drivers.unassign-bus',
                                                $uid
                                            )
                                        }}"
                                        onsubmit="
                                            return confirm(
                                                'Unassign this bus? ' +
                                                'Active tracking will be stopped.'
                                            );
                                        "
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            class="btn small danger"
                                            type="submit"
                                        >
                                            Unassign Bus
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <form
                                class="role-form"
                                method="POST"
                                action="{{
                                    route(
                                        'admin.drivers.role',
                                        $uid
                                    )
                                }}"
                                onsubmit="
                                    return confirm(
                                        'Change this driver account role? ' +
                                        'Changing from driver will remove ' +
                                        'their bus assignment.'
                                    );
                                "
                            >
                                @csrf
                                @method('PATCH')

                                <select name="role" required>
                                    <option value="driver" selected>
                                        Driver
                                    </option>

                                    <option value="user">
                                        Change to User
                                    </option>

                                    <option value="admin">
                                        Change to Admin
                                    </option>
                                </select>

                                <button
                                    class="btn small secondary"
                                    type="submit"
                                >
                                    Update Role
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-result">
                            @if (
                                $search !== ''
                                || $selectedAssignment !== ''
                                || $selectedTracking !== ''
                            )
                                No drivers match the current search or
                                selected filters.
                            @else
                                No driver accounts were found.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
