@extends('layouts.admin')

@section('title', 'Manage Buses')

@section('content')
    @php
        $selectedSearch = (string) (
            $selectedSearch ?? request('search', '')
        );

        $selectedStatus = (string) (
            $selectedStatus ?? request('status', '')
        );

        $selectedRoute = (string) (
            $selectedRoute ?? request('route', '')
        );

        $statuses = $statuses ?? [
            'Active',
            'Offline',
            'Delayed',
        ];

        $routes = is_array($routes ?? null) ? $routes : [];
        $buses = is_array($buses ?? null) ? $buses : [];
    @endphp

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
                    @foreach (preg_split('/\r\n|\r|\n/', $error) as $line)
                        @if (trim($line) !== '')
                            <li>{{ $line }}</li>
                        @endif
                    @endforeach
                @endforeach
            </ul>
        </div>
    @endif

    <div class="toolbar">
        <div>
            <strong>Bus Management</strong>

            <div class="muted">
                Manage buses, routes, drivers, locations and tracking status.
            </div>
        </div>

        <a
            class="btn"
            href="{{ route('admin.buses.create') }}"
        >
            Add Bus
        </a>
    </div>

    {{-- Search and filters --}}
    <form
        method="GET"
        action="{{ route('admin.buses.index') }}"
        class="filter"
        style="
            margin-bottom: 18px;
            align-items: flex-end;
            flex-wrap: wrap;
        "
    >
        <div>
            <label for="search">
                Search
            </label>

            <input
                id="search"
                type="search"
                name="search"
                value="{{ $selectedSearch }}"
                placeholder="Bus, route, location or driver"
                style="min-width: 260px;"
            >
        </div>

        <div>
            <label for="status">
                Status
            </label>

            <select
                id="status"
                name="status"
            >
                <option value="">
                    All statuses
                </option>

                @foreach ($statuses as $status)
                    <option
                        value="{{ $status }}"
                        @selected($selectedStatus === $status)
                    >
                        {{ $status }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="route">
                Route
            </label>

            <select
                id="route"
                name="route"
            >
                <option value="">
                    All routes
                </option>

                @foreach ($routes as $routeId => $route)
                    @php
                        $routeName = is_array($route)
                            ? (string) (
                                $route['name']
                                ?? $route['routeName']
                                ?? 'Unnamed Route'
                            )
                            : (string) $route;
                    @endphp

                    <option
                        value="{{ $routeId }}"
                        @selected($selectedRoute === $routeId)
                    >
                        {{ $routeId }} - {{ $routeName }}
                    </option>
                @endforeach
            </select>
        </div>

        <button
            class="btn"
            type="submit"
        >
            Apply Filter
        </button>

        <a
            class="btn secondary"
            href="{{ route('admin.buses.index') }}"
        >
            Reset
        </a>
    </form>

    {{-- JSON Merge/Update import --}}
    <div
        style="
            margin-bottom: 18px;
            padding: 16px;
            border: 1px solid #dbe5ee;
            border-radius: 10px;
            background: #f8fafc;
        "
    >
        <form
            method="POST"
            action="{{ route('admin.buses.import') }}"
            enctype="multipart/form-data"
            class="filter"
            onsubmit="
                return confirm(
                    'Import these buses using Merge/Update? ' +
                    'Existing driver assignments will be preserved.'
                );
            "
            style="
                align-items: flex-end;
                flex-wrap: wrap;
            "
        >
            @csrf

            <div style="flex: 1; min-width: 260px;">
                <label for="json_file">
                    Import Bus JSON
                </label>

                <input
                    id="json_file"
                    type="file"
                    name="json_file"
                    accept=".json,.txt,application/json,text/plain"
                    required
                >

                <div class="muted" style="margin-top: 5px;">
                    Uses Merge/Update. Existing buses and driver assignments
                    will not be deleted.
                </div>
            </div>

            <button
                class="btn secondary"
                type="submit"
            >
                Import JSON
            </button>
        </form>
    </div>

    <div class="toolbar">
        <div class="muted">
            Firebase path: /buses
        </div>

        <div class="muted">
            Results: {{ count($buses) }}
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Bus</th>
                    <th>Route</th>
                    <th>Status</th>
                    <th>Current Location</th>
                    <th>Driver</th>
                    <th>Tracking</th>
                    <th>Quick Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($buses as $id => $bus)
                    @php
                        $driverId = trim(
                            (string) ($bus['driverId'] ?? '')
                        );

                        $driverEmail = trim(
                            (string) ($bus['driverEmail'] ?? '')
                        );

                        $isTracking =
                            ($bus['isTracking'] ?? false) === true;

                        $hasDriver = $driverId !== '';

                        $deleteDisabled =
                            $hasDriver || $isTracking;

                        $status = $bus['status'] ?? 'Offline';

                        $routeId = trim(
                            (string) ($bus['routeId'] ?? '')
                        );

                        $routeName = trim(
                            (string) ($bus['routeName'] ?? '')
                        );

                        $locationName = trim(
                            (string) (
                                $bus['currentLocationName'] ?? ''
                            )
                        );
                    @endphp

                    <tr>
                        <td>
                            <strong>
                                {{ $bus['name'] ?? 'Unnamed Bus' }}
                            </strong>

                            <br>

                            <span class="muted">
                                {{ $id }}
                            </span>
                        </td>

                        <td>
                            @if ($routeId !== '')
                                <strong>{{ $routeId }}</strong>

                                @if (
                                    $routeName !== ''
                                    && $routeName !== $routeId
                                )
                                    <br>

                                    <span class="muted">
                                        {{ $routeName }}
                                    </span>
                                @endif
                            @else
                                <span class="muted">
                                    No route
                                </span>
                            @endif
                        </td>

                        <td>
                            <span
                                class="badge {{ strtolower($status) }}"
                            >
                                {{ $status }}
                            </span>
                        </td>

                        <td>
                            @if ($locationName !== '')
                                <strong>
                                    {{ $locationName }}
                                </strong>

                                <br>
                            @endif

                            <span class="muted">
                                {{ $bus['latitude'] ?? '-' }},
                                {{ $bus['longitude'] ?? '-' }}
                            </span>

                            @if (! empty($bus['lastUpdated']))
                                <br>

                                <span class="muted">
                                    Updated:
                                    {{ $bus['lastUpdated'] }}
                                </span>
                            @endif
                        </td>

                        <td>
                            @if ($hasDriver)
                                <strong>
                                    {{
                                        $driverEmail !== ''
                                            ? $driverEmail
                                            : 'Assigned Driver'
                                    }}
                                </strong>

                                <br>

                                <span class="muted">
                                    UID: {{ $driverId }}
                                </span>
                            @else
                                <span class="muted">
                                    Not assigned
                                </span>
                            @endif
                        </td>

                        <td>
                            @if ($isTracking)
                                <span
                                    style="
                                        color: #15803d;
                                        font-weight: 600;
                                    "
                                >
                                    ● Active
                                </span>
                            @else
                                <span
                                    style="
                                        color: #64748b;
                                        font-weight: 600;
                                    "
                                >
                                    ● Inactive
                                </span>
                            @endif
                        </td>

                        <td>
                            <form
                                method="POST"
                                action="{{
                                    route('admin.buses.status', $id)
                                }}"
                                class="filter"
                                onsubmit="
                                    return confirm(
                                        'Update the status of {{ $id }}?'
                                    );
                                "
                            >
                                @csrf
                                @method('PATCH')

                                <select
                                    name="status"
                                    aria-label="Status for {{ $id }}"
                                >
                                    @foreach ($statuses as $statusOption)
                                        <option
                                            value="{{ $statusOption }}"
                                            @selected(
                                                $status === $statusOption
                                            )
                                        >
                                            {{ $statusOption }}
                                        </option>
                                    @endforeach
                                </select>

                                <button
                                    class="btn small secondary"
                                    type="submit"
                                >
                                    Update
                                </button>
                            </form>

                            @if ($isTracking)
                                <div
                                    class="muted"
                                    style="
                                        margin-top: 5px;
                                        max-width: 190px;
                                    "
                                >
                                    Selecting Offline will stop tracking.
                                </div>
                            @endif
                        </td>

                        <td class="actions">
                            <a
                                class="btn small secondary"
                                href="{{
                                    route('admin.buses.edit', $id)
                                }}"
                            >
                                Edit
                            </a>

                            @if ($deleteDisabled)
                                <button
                                    class="btn small danger"
                                    type="button"
                                    disabled
                                    style="
                                        opacity: 0.5;
                                        cursor: not-allowed;
                                    "
                                    title="{{
                                        $hasDriver
                                            ? 'Unassign the driver first'
                                            : 'Stop tracking first'
                                    }}"
                                >
                                    Delete
                                </button>

                                <div
                                    class="muted"
                                    style="
                                        margin-top: 5px;
                                        max-width: 180px;
                                    "
                                >
                                    @if ($hasDriver)
                                        Unassign driver before deleting.
                                    @elseif ($isTracking)
                                        Stop tracking before deleting.
                                    @endif
                                </div>
                            @else
                                <form
                                    class="inline"
                                    method="POST"
                                    action="{{
                                        route(
                                            'admin.buses.destroy',
                                            $id
                                        )
                                    }}"
                                    onsubmit="
                                        return confirm(
                                            'Delete {{ $id }} permanently? ' +
                                            'This action cannot be undone.'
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
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            @if (
                                $selectedSearch !== ''
                                || $selectedStatus !== ''
                                || $selectedRoute !== ''
                            )
                                No buses match the selected filters.
                            @else
                                No buses found.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
