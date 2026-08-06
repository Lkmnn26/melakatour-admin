@extends('layouts.admin')

@section('title', 'Bus Routes')

@section('content')
    @php
        $search = $search ?? request('search', '');
        $selectedStatus = $selectedStatus
            ?? request('status', '');
        $routes = $routes ?? [];
        $statistics = $statistics ?? [];
    @endphp

    <style>
        .route-statistics {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }

        .route-statistic {
            padding: 17px;
            border: 1px solid #dbe5ee;
            border-radius: 12px;
            background: #ffffff;
        }

        .route-statistic .label {
            color: #64748b;
            font-size: 13px;
        }

        .route-statistic .value {
            display: block;
            margin-top: 7px;
            color: #12324a;
            font-size: 25px;
            font-weight: 800;
        }

        .route-statistic.active {
            border-left: 4px solid #22c55e;
        }

        .route-statistic.inactive {
            border-left: 4px solid #ef4444;
        }

        .route-statistic.stops {
            border-left: 4px solid #1e88e5;
        }

        .route-statistic.buses {
            border-left: 4px solid #f59e0b;
        }

        .route-filter {
            display: flex;
            flex: 1;
            flex-wrap: wrap;
            align-items: end;
            gap: 12px;
        }

        .route-filter-field {
            min-width: 190px;
        }

        .route-filter-field.search {
            flex: 1;
            min-width: 280px;
        }

        .route-filter-field label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 700;
        }

        .route-filter-field input,
        .route-filter-field select {
            width: 100%;
        }

        .route-information {
            min-width: 230px;
        }

        .route-information .route-id,
        .route-information .description {
            display: block;
            margin-top: 5px;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .status-badge.active {
            background: #dcfce7;
            color: #15803d;
        }

        .status-badge.inactive {
            background: #fee2e2;
            color: #b91c1c;
        }

        .stop-list {
            min-width: 240px;
            margin: 0;
            padding-left: 20px;
        }

        .stop-list li {
            margin-bottom: 5px;
        }

        .stop-missing {
            color: #b45309;
            font-size: 12px;
            font-weight: 600;
        }

        .bus-list {
            min-width: 170px;
        }

        .bus-item {
            display: block;
            margin-bottom: 5px;
        }

        .route-actions {
            display: flex;
            min-width: 270px;
            flex-wrap: wrap;
            gap: 7px;
        }

        .route-actions form {
            margin: 0;
        }

        .result-count {
            white-space: nowrap;
        }

        .empty-result {
            padding: 35px 20px;
            color: #64748b;
            text-align: center;
        }

        .route-import-form {
            display: flex;
            align-items: end;
            flex-wrap: wrap;
            gap: 8px;
        }

        .route-import-field label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 700;
        }

        .route-import-field input {
            max-width: 250px;
        }

        .import-warning {
            margin-top: 10px;
        }

        @media (max-width: 1100px) {
            .route-statistics {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 720px) {
            .route-statistics {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .route-filter-field,
            .route-filter-field.search {
                width: 100%;
                min-width: 0;
            }

            .result-count {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .route-statistics {
                grid-template-columns: 1fr;
            }
        }
    </style>

    @if (session('success'))
        <div class="alert success">
            {{ session('success') }}
        </div>
    @endif

    @if (session('importWarnings'))
        <div class="alert error import-warning">
            <strong>Some JSON records were skipped:</strong>

            <ul style="margin: 8px 0 0 18px;">
                @foreach (session('importWarnings') as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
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
            Route information could not be loaded from Firebase.
            Please refresh the page or check the Firebase connection.
        </div>
    @endif

    <div class="route-statistics">
        <div class="route-statistic">
            <span class="label">Total Routes</span>

            <span class="value">
                {{ $statistics['total'] ?? 0 }}
            </span>
        </div>

        <div class="route-statistic active">
            <span class="label">Active Routes</span>

            <span class="value">
                {{ $statistics['active'] ?? 0 }}
            </span>
        </div>

        <div class="route-statistic inactive">
            <span class="label">Inactive Routes</span>

            <span class="value">
                {{ $statistics['inactive'] ?? 0 }}
            </span>
        </div>

        <div class="route-statistic stops">
            <span class="label">Route Stop Entries</span>

            <span class="value">
                {{ $statistics['totalStops'] ?? 0 }}
            </span>
        </div>

        <div class="route-statistic buses">
            <span class="label">Assigned Buses</span>

            <span class="value">
                {{ $statistics['assignedBuses'] ?? 0 }}
            </span>
        </div>
    </div>

    <div class="toolbar">
        <form
            class="route-filter"
            method="GET"
            action="{{ route('admin.routes.index') }}"
        >
            <div class="route-filter-field search">
                <label for="search">Search Route</label>

                <input
                    id="search"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Route ID, name, stop or bus..."
                >
            </div>

            <div class="route-filter-field">
                <label for="status">Route Status</label>

                <select id="status" name="status">
                    <option value="">All statuses</option>

                    <option
                        value="Active"
                        @selected($selectedStatus === 'Active')
                    >
                        Active
                    </option>

                    <option
                        value="Inactive"
                        @selected($selectedStatus === 'Inactive')
                    >
                        Inactive
                    </option>
                </select>
            </div>

            <button class="btn secondary" type="submit">
                Search
            </button>

            @if ($search !== '' || $selectedStatus !== '')
                <a
                    class="btn ghost"
                    href="{{ route('admin.routes.index') }}"
                >
                    Reset
                </a>
            @endif
        </form>

        <div class="muted result-count">
            {{ count($routes) }} result(s)
        </div>

        <form
            class="route-import-form"
            method="POST"
            action="{{ route('admin.routes.import') }}"
            enctype="multipart/form-data"
        >
            @csrf

            <div class="route-import-field">
                <label for="json_file">Import Routes JSON</label>

                <input
                    id="json_file"
                    type="file"
                    name="json_file"
                    accept=".json,application/json"
                    required
                >
            </div>

            <button class="btn secondary" type="submit">
                Import JSON
            </button>
        </form>

        <a
            class="btn"
            href="{{ route('admin.routes.create') }}"
        >
            Add Route
        </a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Route</th>
                    <th>Status</th>
                    <th>Bus Stops</th>
                    <th>Assigned Buses</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($routes as $routeId => $route)
                    @php
                        $routeName = $route['name']
                            ?? 'Unnamed Route';

                        $status = $route['status']
                            ?? 'Active';

                        $stops = $route['_stops']
                            ?? [];

                        $stopIds = $route['stopIds']
                            ?? [];

                        $assignedBuses = $route['_buses']
                            ?? [];
                    @endphp

                    <tr>
                        <td class="route-information">
                            <strong>{{ $routeName }}</strong>

                            <span class="muted route-id">
                                Route ID:
                                <span class="code">
                                    {{ $routeId }}
                                </span>
                            </span>

                            @if (! empty($route['description']))
                                <span class="muted description">
                                    {{ $route['description'] }}
                                </span>
                            @endif
                        </td>

                        <td>
                            <span
                                class="status-badge {{
                                    strtolower($status)
                                }}"
                            >
                                {{ $status }}
                            </span>
                        </td>

                        <td>
                            @if ($stopIds !== [])
                                <ol class="stop-list">
                                    @foreach ($stopIds as $stopId)
                                        @php
                                            $stop = collect($stops)
                                                ->firstWhere(
                                                    '_id',
                                                    $stopId
                                                );
                                        @endphp

                                        <li>
                                            @if (is_array($stop))
                                                <strong>
                                                    {{ $stop['name']
                                                        ?? 'Unnamed Stop' }}
                                                </strong>

                                                <span class="muted">
                                                    ({{ $stopId }})
                                                </span>
                                            @else
                                                <span class="stop-missing">
                                                    {{ $stopId }}
                                                    — record not found
                                                </span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                <span class="muted">
                                    No stops assigned
                                </span>
                            @endif
                        </td>

                        <td class="bus-list">
                            @forelse (
                                $assignedBuses
                                as $busId => $bus
                            )
                                <span class="bus-item">
                                    <strong>
                                        {{ $bus['name']
                                            ?? $bus['busName']
                                            ?? $bus['busNumber']
                                            ?? $busId }}
                                    </strong>

                                    <span class="muted">
                                        ({{ $busId }})
                                    </span>
                                </span>
                            @empty
                                <span class="muted">
                                    No buses assigned
                                </span>
                            @endforelse
                        </td>

                        <td>
                            <div class="route-actions">
                                <a
                                    class="btn small ghost"
                                    href="{{
                                        route(
                                            'admin.routes.show',
                                            $routeId
                                        )
                                    }}"
                                >
                                    View Route
                                </a>

                                <a
                                    class="btn small secondary"
                                    href="{{
                                        route(
                                            'admin.routes.edit',
                                            $routeId
                                        )
                                    }}"
                                >
                                    Edit
                                </a>

                                <form
                                    method="POST"
                                    action="{{
                                        route(
                                            'admin.routes.status',
                                            $routeId
                                        )
                                    }}"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <button
                                        class="btn small ghost"
                                        type="submit"
                                    >
                                        {{
                                            $status === 'Active'
                                                ? 'Deactivate'
                                                : 'Activate'
                                        }}
                                    </button>
                                </form>

                                <form
                                    method="POST"
                                    action="{{
                                        route(
                                            'admin.routes.destroy',
                                            $routeId
                                        )
                                    }}"
                                    onsubmit="
                                        return confirm(
                                            'Delete this route? This action ' +
                                            'cannot be undone. Routes used by ' +
                                            'a bus cannot be deleted.'
                                        );
                                    "
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button
                                        class="btn small danger"
                                        type="submit"
                                    >
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-result">
                            @if (
                                $search !== ''
                                || $selectedStatus !== ''
                            )
                                No routes match the current search or
                                selected status.
                            @else
                                No routes have been created yet.
                                Select “Add Route” to create one.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
