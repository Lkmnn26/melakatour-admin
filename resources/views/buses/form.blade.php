@php
    $isCreating = ! isset($id);
    $selectedRouteId = (string) old(
        'routeId',
        $bus['routeId'] ?? ''
    );
@endphp

@if ($isCreating)
    <div class="field">
        <label for="busId">Bus ID</label>

        <input
            id="busId"
            type="text"
            name="busId"
            value="{{ old('busId') }}"
            placeholder="Example: bus_001"
            maxlength="80"
            pattern="[A-Za-z0-9_-]+"
            required
            autofocus
        >

        <div class="muted">
            Only letters, numbers, underscores and hyphens are allowed.
            The Bus ID cannot be changed after creation.
        </div>

        @error('busId')
            <div style="color: #dc2626; margin-top: 5px;">
                {{ $message }}
            </div>
        @enderror
    </div>
@else
    <div class="field">
        <label>Bus ID</label>
        <input type="text" value="{{ $id }}" disabled>

        <div class="muted">Bus ID cannot be changed.</div>
    </div>
@endif

<div class="field">
    <label for="name">Bus Name</label>

    <input
        id="name"
        type="text"
        name="name"
        value="{{ old('name', $bus['name'] ?? '') }}"
        placeholder="Example: MelakaTour Bus 01"
        maxlength="255"
        required
    >

    @error('name')
        <div style="color: #dc2626; margin-top: 5px;">
            {{ $message }}
        </div>
    @enderror
</div>

<div class="field">
    <label for="status">Status</label>

    <select id="status" name="status" required>
        @foreach ($statuses as $statusOption)
            <option
                value="{{ $statusOption }}"
                @selected(
                    old('status', $bus['status'] ?? 'Offline')
                        === $statusOption
                )
            >
                {{ $statusOption }}
            </option>
        @endforeach
    </select>

    <div class="muted">
        Set a newly added bus to Offline until it is ready for service.
    </div>

    @error('status')
        <div style="color: #dc2626; margin-top: 5px;">
            {{ $message }}
        </div>
    @enderror
</div>

<div class="field">
    <label for="routeId">Bus Route</label>

    @if (! empty($routes))
        <select id="routeId" name="routeId" required>
            <option value="" disabled @selected($selectedRouteId === '')>
                Select a bus route
            </option>

            @foreach ($routes as $routeId => $route)
                @php
                    $routeName = $route['name'] ?? 'Unnamed Route';
                    $routeStatus = $route['status'] ?? 'Active';
                    $stopCount = is_array($route['stopIds'] ?? null)
                        ? count($route['stopIds'])
                        : 0;
                @endphp

                <option
                    value="{{ $routeId }}"
                    @selected($selectedRouteId === (string) $routeId)
                >
                    {{ $routeName }} ({{ $routeId }})
                    — {{ $stopCount }} stop{{ $stopCount === 1 ? '' : 's' }}
                    @if ($routeStatus !== 'Active')
                        — {{ $routeStatus }}
                    @endif
                </option>
            @endforeach
        </select>

        <div class="muted">
            Select the route assigned to this bus. Route name is saved
            automatically.
        </div>
    @else
        <select id="routeId" name="routeId" disabled required>
            <option selected>No bus routes available</option>
        </select>

        <div
            style="
                margin-top: 8px;
                padding: 10px 12px;
                border: 1px solid #fde68a;
                border-radius: 8px;
                background: #fffbeb;
                color: #92400e;
            "
        >
            Create and activate at least one bus route before adding a bus.
            <a href="{{ route('admin.routes.create') }}">
                Add Bus Route
            </a>
        </div>
    @endif

    @error('routeId')
        <div style="color: #dc2626; margin-top: 5px;">
            {{ $message }}
        </div>
    @enderror
</div>

<div class="field">
    <label for="currentLocationName">Current Location</label>

    <input
        id="currentLocationName"
        type="text"
        name="currentLocationName"
        value="{{ old('currentLocationName', $bus['currentLocationName'] ?? '') }}"
        placeholder="Example: Melaka Sentral"
        maxlength="255"
    >

    <div class="muted">
        Optional description of the bus's initial or current location.
    </div>

    @error('currentLocationName')
        <div style="color: #dc2626; margin-top: 5px;">
            {{ $message }}
        </div>
    @enderror
</div>

<div
    style="
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
    "
>
    <div class="field">
        <label for="latitude">Latitude</label>

        <input
            id="latitude"
            type="number"
            name="latitude"
            value="{{ old('latitude', $bus['latitude'] ?? '') }}"
            placeholder="Example: 2.1896"
            min="-90"
            max="90"
            step="any"
            required
        >

        <div class="muted">Valid range: -90 to 90.</div>

        @error('latitude')
            <div style="color: #dc2626; margin-top: 5px;">
                {{ $message }}
            </div>
        @enderror
    </div>

    <div class="field">
        <label for="longitude">Longitude</label>

        <input
            id="longitude"
            type="number"
            name="longitude"
            value="{{ old('longitude', $bus['longitude'] ?? '') }}"
            placeholder="Example: 102.2501"
            min="-180"
            max="180"
            step="any"
            required
        >

        <div class="muted">Valid range: -180 to 180.</div>

        @error('longitude')
            <div style="color: #dc2626; margin-top: 5px;">
                {{ $message }}
            </div>
        @enderror
    </div>
</div>

<div
    style="
        margin-top: 18px;
        padding: 14px;
        border: 1px solid #dbe5ee;
        border-radius: 10px;
        background: #f8fafc;
    "
>
    <strong>Driver and tracking management</strong>

    <div class="muted" style="margin-top: 5px;">
        Driver assignment and live tracking cannot be changed from this
        form. Use Manage Drivers to assign a driver. Tracking is controlled
        from the driver's application.
    </div>
</div>