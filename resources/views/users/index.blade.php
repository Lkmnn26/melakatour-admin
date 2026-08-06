@extends('layouts.admin')

@section('title', 'Manage Users')

@section('content')
    <style>
        .user-statistics {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }

        .user-statistic {
            padding: 17px;
            border: 1px solid #dbe5ee;
            border-radius: 12px;
            background: #ffffff;
        }

        .user-statistic .label {
            color: #64748b;
            font-size: 13px;
        }

        .user-statistic .value {
            display: block;
            margin-top: 7px;
            color: #12324a;
            font-size: 25px;
            font-weight: 800;
        }

        .user-statistic.user {
            border-left: 4px solid #1e88e5;
        }

        .user-statistic.driver {
            border-left: 4px solid #22c55e;
        }

        .user-statistic.admin {
            border-left: 4px solid #8b5cf6;
        }

        .user-statistic.assigned {
            border-left: 4px solid #f59e0b;
        }

        .user-filter {
            display: flex;
            flex: 1;
            flex-wrap: wrap;
            align-items: end;
            gap: 12px;
        }

        .user-filter-field {
            min-width: 190px;
        }

        .user-filter-field.search {
            flex: 1;
            min-width: 280px;
        }

        .user-filter-field label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 700;
        }

        .user-filter-field input,
        .user-filter-field select {
            width: 100%;
        }

        .user-information {
            min-width: 230px;
        }

        .user-information .uid,
        .user-information .address {
            display: block;
            margin-top: 5px;
        }

        .contact-information {
            min-width: 200px;
            line-height: 1.55;
        }

        .role-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
        }

        .role-badge.user {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .role-badge.driver {
            background: #dcfce7;
            color: #15803d;
        }

        .role-badge.admin {
            background: #ede9fe;
            color: #6d28d9;
        }

        .bus-information {
            min-width: 180px;
            line-height: 1.55;
        }

        .bus-information .bus-name,
        .bus-information .route {
            display: block;
            margin-top: 4px;
        }

        .assignment-warning {
            display: block;
            margin-top: 7px;
            color: #b45309;
            font-size: 12px;
            font-weight: 600;
        }

        .role-update-form {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 235px;
        }

        .role-update-form select {
            min-width: 125px;
        }

        .current-admin {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 8px;
            background: #ede9fe;
            color: #6d28d9;
            font-size: 12px;
            font-weight: 700;
        }

        .result-count {
            white-space: nowrap;
        }

        .empty-result {
            padding: 35px 20px;
            color: #64748b;
            text-align: center;
        }

        @media (max-width: 1100px) {
            .user-statistics {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 720px) {
            .user-statistics {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .user-filter-field,
            .user-filter-field.search {
                width: 100%;
                min-width: 0;
            }

            .result-count {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .user-statistics {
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

    @if ($loadError ?? false)
        <div class="alert error">
            User information could not be loaded from Firebase.
            Please refresh the page or check the Firebase connection.
        </div>
    @endif

    <div class="user-statistics">
        <div class="user-statistic">
            <span class="label">Total Accounts</span>

            <span class="value">
                {{ $statistics['total'] ?? 0 }}
            </span>
        </div>

        <div class="user-statistic user">
            <span class="label">Users</span>

            <span class="value">
                {{ $statistics['users'] ?? 0 }}
            </span>
        </div>

        <div class="user-statistic driver">
            <span class="label">Drivers</span>

            <span class="value">
                {{ $statistics['drivers'] ?? 0 }}
            </span>
        </div>

        <div class="user-statistic admin">
            <span class="label">Administrators</span>

            <span class="value">
                {{ $statistics['admins'] ?? 0 }}
            </span>
        </div>

        <div class="user-statistic assigned">
            <span class="label">Assigned Drivers</span>

            <span class="value">
                {{ $statistics['assignedDrivers'] ?? 0 }}
            </span>
        </div>
    </div>

    <div class="toolbar">
        <form
            class="user-filter"
            method="GET"
            action="{{ route('admin.users.index') }}"
        >
            <div class="user-filter-field search">
                <label for="search">Search User</label>

                <input
                    id="search"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Name, email, phone, UID, bus or route..."
                >
            </div>

            <div class="user-filter-field">
                <label for="role">Account Role</label>

                <select id="role" name="role">
                    <option value="">All roles</option>

                    @foreach ($roles as $item)
                        <option
                            value="{{ $item }}"
                            @selected($selectedRole === $item)
                        >
                            {{ ucfirst($item) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button class="btn secondary" type="submit">
                Search
            </button>

            @if ($search !== '' || $selectedRole !== '')
                <a
                    class="btn ghost"
                    href="{{ route('admin.users.index') }}"
                >
                    Reset
                </a>
            @endif
        </form>

        <div class="muted result-count">
            {{ count($users) }} result(s)
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>User</th>
                    <th>Contact</th>
                    <th>Role</th>
                    <th>Assigned Bus</th>
                    <th>Account Action</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($users as $uid => $user)
                    @php
                        $userName = $user['username']
                            ?? $user['name']
                            ?? 'Unnamed User';

                        $userRole = strtolower(
                            trim((string) ($user['role'] ?? 'user'))
                        );

                        $assignedBusId = trim(
                            (string) ($user['assignedBusId'] ?? '')
                        );

                        $assignedBus = $user['_assignedBus'] ?? null;

                        $hasAssignment = (bool) (
                            $user['_hasAssignment'] ?? false
                        );

                        $assignmentConsistent = (bool) (
                            $user['_assignmentConsistent'] ?? true
                        );

                        $isCurrentAdmin =
                            (string) $uid
                            === (string) session('admin.uid');
                    @endphp

                    <tr>
                        <td class="user-information">
                            <strong>{{ $userName }}</strong>

                            <span class="muted uid">
                                UID:
                                <span class="code">{{ $uid }}</span>
                            </span>

                            @if (! empty($user['address']))
                                <span class="muted address">
                                    {{ $user['address'] }}
                                </span>
                            @endif
                        </td>

                        <td class="contact-information">
                            <span>
                                {{ $user['email'] ?? '-' }}
                            </span>

                            <br>

                            <span class="muted">
                                {{ $user['phone'] ?? '-' }}
                            </span>
                        </td>

                        <td>
                            <span class="role-badge {{ $userRole }}">
                                {{ ucfirst($userRole) }}
                            </span>
                        </td>

                        <td class="bus-information">
                            @if ($userRole === 'driver' && $hasAssignment)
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
                                @else
                                    <span class="assignment-warning">
                                        Bus record not found in Firebase.
                                    </span>
                                @endif

                                @unless ($assignmentConsistent)
                                    <span class="assignment-warning">
                                        Warning: the bus assignment does not
                                        match this user.
                                    </span>
                                @endunless
                            @elseif (
                                $userRole === 'driver'
                                && $assignedBusId === ''
                            )
                                <span class="muted">
                                    Driver has no assigned bus
                                </span>
                            @elseif ($assignedBusId !== '')
                                <span class="assignment-warning">
                                    This non-driver account still contains
                                    bus ID {{ $assignedBusId }}.
                                </span>
                            @else
                                <span class="muted">
                                    Not applicable
                                </span>
                            @endif
                        </td>

                        <td>
                            @if ($isCurrentAdmin)
                                <span class="current-admin">
                                    Current Admin
                                </span>

                                <span
                                    class="muted"
                                    style="display: block; margin-top: 6px;"
                                >
                                    Own role cannot be changed.
                                </span>
                            @else
                                <form
                                    class="role-update-form"
                                    method="POST"
                                    action="{{
                                        route(
                                            'admin.users.role',
                                            $uid
                                        )
                                    }}"
                                    onsubmit="
                                        return confirm(
                                            'Change this account role? ' +
                                            'If this is a driver, changing ' +
                                            'the role will remove their bus ' +
                                            'assignment and stop tracking.'
                                        );
                                    "
                                >
                                    @csrf
                                    @method('PATCH')

                                    <select name="role" required>
                                        @foreach ($roles as $item)
                                            <option
                                                value="{{ $item }}"
                                                @selected($userRole === $item)
                                            >
                                                {{ ucfirst($item) }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <button
                                        class="btn small"
                                        type="submit"
                                    >
                                        Update
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-result">
                            @if ($search !== '' || $selectedRole !== '')
                                No users match the current search or
                                selected role.
                            @else
                                No user accounts were found.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection