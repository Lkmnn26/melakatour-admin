@php
    $isEditing = $routeId !== '';

    $formAction = $isEditing
        ? route('admin.routes.update', $routeId)
        : route('admin.routes.store');

    $currentName = old(
        'name',
        $route['name'] ?? ''
    );

    $currentDescription = old(
        'description',
        $route['description'] ?? ''
    );

    $currentStatus = old(
        'status',
        $route['status'] ?? 'Active'
    );

    $oldStopIds = old('stopIds');

    if (is_array($oldStopIds)) {
        $currentStopIds = array_values(
            array_filter(
                array_map(
                    fn ($stopId) => trim((string) $stopId),
                    $oldStopIds
                ),
                fn ($stopId) => $stopId !== ''
            )
        );
    } else {
        $currentStopIds = array_values($selectedStopIds ?? []);
    }
@endphp

<style>
    .route-form-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 18px;
    }

    .route-form-card {
        padding: 20px;
        border: 1px solid #dbe5ee;
        border-radius: 14px;
        background: #ffffff;
    }

    .route-form-card.full-width {
        grid-column: 1 / -1;
    }

    .route-form-card h3 {
        margin: 0 0 6px;
        color: #12324a;
        font-size: 18px;
    }

    .route-form-card .section-description {
        display: block;
        margin-bottom: 18px;
        color: #64748b;
        font-size: 13px;
        line-height: 1.55;
    }

    .form-field {
        margin-bottom: 17px;
    }

    .form-field:last-child {
        margin-bottom: 0;
    }

    .form-field label {
        display: block;
        margin-bottom: 7px;
        color: #12324a;
        font-size: 13px;
        font-weight: 700;
    }

    .form-field input,
    .form-field textarea,
    .form-field select {
        width: 100%;
    }

    .form-field textarea {
        min-height: 125px;
        resize: vertical;
    }

    .form-field .help-text {
        display: block;
        margin-top: 6px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.5;
    }

    .form-field .field-error {
        display: block;
        margin-top: 6px;
        color: #b91c1c;
        font-size: 12px;
        font-weight: 600;
    }

    .route-id-display {
        display: flex;
        min-height: 42px;
        align-items: center;
        padding: 9px 12px;
        border: 1px solid #dbe5ee;
        border-radius: 8px;
        background: #f8fafc;
    }

    .stop-builder {
        display: grid;
        grid-template-columns:
            minmax(0, 1fr)
            minmax(70px, 90px)
            minmax(0, 1fr);
        gap: 16px;
        align-items: stretch;
    }

    .stop-panel {
        overflow: hidden;
        border: 1px solid #dbe5ee;
        border-radius: 12px;
        background: #ffffff;
    }

    .stop-panel-header {
        padding: 13px 15px;
        border-bottom: 1px solid #dbe5ee;
        background: #f8fafc;
    }

    .stop-panel-header strong {
        display: block;
        color: #12324a;
        font-size: 14px;
    }

    .stop-panel-header span {
        display: block;
        margin-top: 3px;
        color: #64748b;
        font-size: 12px;
    }

    .stop-search {
        padding: 12px;
        border-bottom: 1px solid #e8eef4;
    }

    .stop-search input {
        width: 100%;
    }

    .stop-list-box {
        height: 350px;
        overflow-y: auto;
        padding: 10px;
    }

    .stop-option,
    .selected-stop {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 8px;
        padding: 11px;
        border: 1px solid #dbe5ee;
        border-radius: 9px;
        background: #ffffff;
        cursor: pointer;
    }

    .stop-option:hover,
    .selected-stop:hover {
        border-color: #90caf9;
        background: #f5faff;
    }

    .stop-option.selected {
        display: none;
    }

    .stop-option input,
    .selected-stop input {
        width: auto;
        flex: 0 0 auto;
    }

    .stop-option-information,
    .selected-stop-information {
        min-width: 0;
        flex: 1;
    }

    .stop-option-name,
    .selected-stop-name {
        display: block;
        color: #12324a;
        font-size: 13px;
        font-weight: 700;
    }

    .stop-option-details,
    .selected-stop-details {
        display: block;
        margin-top: 3px;
        overflow-wrap: anywhere;
        color: #64748b;
        font-size: 11px;
    }

    .stop-builder-actions {
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 9px;
    }

    .stop-builder-actions button {
        width: 100%;
    }

    .selected-stop-order {
        display: flex;
        width: 30px;
        height: 30px;
        flex: 0 0 30px;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        background: #dbeafe;
        color: #1d4ed8;
        font-size: 12px;
        font-weight: 800;
    }

    .selected-stop-controls {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .selected-stop-controls button {
        width: 30px;
        height: 27px;
        padding: 0;
        border: 1px solid #dbe5ee;
        border-radius: 6px;
        background: #ffffff;
        color: #475569;
        cursor: pointer;
    }

    .selected-stop-controls button:hover {
        border-color: #90caf9;
        color: #1e88e5;
    }

    .selected-stop-controls button:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    .selected-stop-remove {
        padding: 5px 8px;
        border: 0;
        border-radius: 7px;
        background: #fee2e2;
        color: #b91c1c;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
    }

    .empty-stop-list {
        padding: 35px 15px;
        color: #64748b;
        font-size: 13px;
        line-height: 1.55;
        text-align: center;
    }

    .selected-stop-summary {
        display: flex;
        margin-top: 12px;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        color: #64748b;
        font-size: 12px;
    }

    .form-actions {
        display: flex;
        margin-top: 20px;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
    }

    @media (max-width: 900px) {
        .route-form-grid {
            grid-template-columns: 1fr;
        }

        .stop-builder {
            grid-template-columns: 1fr;
        }

        .stop-builder-actions {
            flex-direction: row;
        }
    }

    @media (max-width: 520px) {
        .stop-builder-actions {
            flex-direction: column;
        }

        .selected-stop {
            align-items: flex-start;
            flex-wrap: wrap;
        }
    }
</style>

@if ($errors->any())
    <div class="alert error">
        <strong>Please correct the following information:</strong>

        <ul style="margin: 8px 0 0 18px;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form
    id="route-form"
    method="POST"
    action="{{ $formAction }}"
>
    @csrf

    @if ($isEditing)
        @method('PUT')
    @endif

    <div class="route-form-grid">
        <div class="route-form-card">
            <h3>Route Information</h3>

            <span class="section-description">
                Enter the basic information used to identify this bus route.
            </span>

            <div class="form-field">
                <label for="routeId">Route ID</label>

                @if ($isEditing)
                    <div class="route-id-display">
                        <span class="code">{{ $routeId }}</span>
                    </div>

                    <span class="help-text">
                        Route ID cannot be changed after the route is created.
                    </span>
                @else
                    <input
                        id="routeId"
                        type="text"
                        name="routeId"
                        value="{{ old('routeId') }}"
                        maxlength="50"
                        placeholder="Example: route1"
                        pattern="[A-Za-z0-9_-]+"
                        required
                    >

                    <span class="help-text">
                        Use letters, numbers, hyphens or underscores only.
                    </span>

                    @error('routeId')
                        <span class="field-error">
                            {{ $message }}
                        </span>
                    @enderror
                @endif
            </div>

            <div class="form-field">
                <label for="name">Route Name</label>

                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ $currentName }}"
                    maxlength="120"
                    placeholder="Example: Melaka Heritage Route"
                    required
                >

                @error('name')
                    <span class="field-error">
                        {{ $message }}
                    </span>
                @enderror
            </div>

            <div class="form-field">
                <label for="status">Route Status</label>

                <select id="status" name="status" required>
                    <option
                        value="Active"
                        @selected($currentStatus === 'Active')
                    >
                        Active
                    </option>

                    <option
                        value="Inactive"
                        @selected($currentStatus === 'Inactive')
                    >
                        Inactive
                    </option>
                </select>

                <span class="help-text">
                    An inactive route remains stored but is marked unavailable.
                </span>

                @error('status')
                    <span class="field-error">
                        {{ $message }}
                    </span>
                @enderror
            </div>
        </div>

        <div class="route-form-card">
            <h3>Route Description</h3>

            <span class="section-description">
                Add a short explanation of the area or journey covered.
            </span>

            <div class="form-field">
                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    maxlength="1000"
                    placeholder="Describe the route and its main destinations..."
                >{{ $currentDescription }}</textarea>

                <span class="help-text">
                    Optional. Maximum 1,000 characters.
                </span>

                @error('description')
                    <span class="field-error">
                        {{ $message }}
                    </span>
                @enderror
            </div>
        </div>

        <div class="route-form-card full-width">
            <h3>Bus Stop Sequence</h3>

            <span class="section-description">
                Select at least two bus stops and arrange them according
                to the actual travelling order.
            </span>

            @error('stopIds')
                <div class="alert error">
                    {{ $message }}
                </div>
            @enderror

            @error('stopIds.*')
                <div class="alert error">
                    {{ $message }}
                </div>
            @enderror

            <div class="stop-builder">
                <div class="stop-panel">
                    <div class="stop-panel-header">
                        <strong>Available Bus Stops</strong>

                        <span>
                            Tick one or more stops, then select Add.
                        </span>
                    </div>

                    <div class="stop-search">
                        <input
                            id="available-stop-search"
                            type="search"
                            placeholder="Search available stops..."
                        >
                    </div>

                    <div
                        id="available-stop-list"
                        class="stop-list-box"
                    >
                        @forelse ($busStops as $stopId => $stop)
                            @php
                                $stopName = $stop['name']
                                    ?? 'Unnamed Stop';

                                $stopAddress = $stop['address']
                                    ?? $stop['location']
                                    ?? '';

                                $isSelected = in_array(
                                    (string) $stopId,
                                    $currentStopIds,
                                    true
                                );

                                $searchText = mb_strtolower(
                                    implode(' ', [
                                        (string) $stopId,
                                        (string) $stopName,
                                        is_string($stopAddress)
                                            ? $stopAddress
                                            : '',
                                    ])
                                );
                            @endphp

                            <label
                                class="stop-option {{
                                    $isSelected ? 'selected' : ''
                                }}"
                                data-stop-id="{{ $stopId }}"
                                data-search="{{ $searchText }}"
                            >
                                <input
                                    type="checkbox"
                                    class="available-stop-checkbox"
                                    value="{{ $stopId }}"
                                >

                                <span class="stop-option-information">
                                    <span class="stop-option-name">
                                        {{ $stopName }}
                                    </span>

                                    <span class="stop-option-details">
                                        ID: {{ $stopId }}

                                        @if (
                                            is_string($stopAddress)
                                            && $stopAddress !== ''
                                        )
                                            • {{ $stopAddress }}
                                        @endif
                                    </span>
                                </span>
                            </label>
                        @empty
                            <div class="empty-stop-list">
                                No bus stops are available. Create bus stops
                                before creating a route.
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="stop-builder-actions">
                    <button
                        id="add-selected-stops"
                        class="btn small"
                        type="button"
                    >
                        Add →
                    </button>

                    <button
                        id="remove-selected-stops"
                        class="btn small ghost"
                        type="button"
                    >
                        ← Remove
                    </button>
                </div>

                <div class="stop-panel">
                    <div class="stop-panel-header">
                        <strong>Selected Route Stops</strong>

                        <span>
                            Use the arrow buttons to change the order.
                        </span>
                    </div>

                    <div
                        id="selected-stop-list"
                        class="stop-list-box"
                    ></div>
                </div>
            </div>

            <div class="selected-stop-summary">
                <span>
                    Minimum required:
                    <strong>2 stops</strong>
                </span>

                <span>
                    Selected:
                    <strong id="selected-stop-count">0</strong>
                </span>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <a
            class="btn ghost"
            href="{{ route('admin.routes.index') }}"
        >
            Cancel
        </a>

        <button class="btn" type="submit">
            {{ $isEditing ? 'Update Route' : 'Create Route' }}
        </button>
    </div>
</form>

@php
    $stopRecordsForJs = collect($busStops ?? [])
        ->mapWithKeys(function ($stop, $stopId) {
            $stop = is_array($stop) ? $stop : [];

            $stopAddress = $stop['address']
                ?? $stop['location']
                ?? '';

            return [
                (string) $stopId => [
                    'id' => (string) $stopId,
                    'name' => (string) (
                        $stop['name'] ?? 'Unnamed Stop'
                    ),
                    'address' => is_string($stopAddress)
                        ? $stopAddress
                        : '',
                ],
            ];
        })
        ->all();

    $orderedStopIdsForJs = array_values(
        array_map(
            'strval',
            $currentStopIds ?? []
        )
    );
@endphp

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const routeForm = document.getElementById('route-form');
        const availableList = document.getElementById(
            'available-stop-list'
        );
        const selectedList = document.getElementById(
            'selected-stop-list'
        );
        const searchInput = document.getElementById(
            'available-stop-search'
        );
        const selectedCount = document.getElementById(
            'selected-stop-count'
        );
        const addButton = document.getElementById(
            'add-selected-stops'
        );
        const removeButton = document.getElementById(
            'remove-selected-stops'
        );

        const stopRecords = @json($stopRecordsForJs);

        let orderedStopIds = @json($orderedStopIdsForJs);

        orderedStopIds = orderedStopIds.filter(function (
            stopId,
            index,
            allStopIds
        ) {
            return Object.prototype.hasOwnProperty.call(
                stopRecords,
                stopId
            ) && allStopIds.indexOf(stopId) === index;
        });

        function escapeHtml(value) {
            const element = document.createElement('div');
            element.textContent = value ?? '';

            return element.innerHTML;
        }

        function renderSelectedStops() {
            selectedList.innerHTML = '';

            if (orderedStopIds.length === 0) {
                selectedList.innerHTML =
                    '<div class="empty-stop-list">' +
                    'No bus stops selected yet.' +
                    '</div>';
            }

            orderedStopIds.forEach(function (stopId, index) {
                const stop = stopRecords[stopId];

                if (!stop) {
                    return;
                }

                const item = document.createElement('div');
                item.className = 'selected-stop';
                item.dataset.stopId = stopId;

                item.innerHTML =
                    '<input type="checkbox" ' +
                    'class="selected-stop-checkbox">' +
                    '<span class="selected-stop-order">' +
                    (index + 1) +
                    '</span>' +
                    '<span class="selected-stop-information">' +
                    '<span class="selected-stop-name">' +
                    escapeHtml(stop.name) +
                    '</span>' +
                    '<span class="selected-stop-details">' +
                    'ID: ' +
                    escapeHtml(stop.id) +
                    (
                        stop.address
                            ? ' • ' + escapeHtml(stop.address)
                            : ''
                    ) +
                    '</span>' +
                    '</span>' +
                    '<span class="selected-stop-controls">' +
                    '<button type="button" ' +
                    'class="move-stop-up" ' +
                    'title="Move up" ' +
                    (index === 0 ? 'disabled' : '') +
                    '>↑</button>' +
                    '<button type="button" ' +
                    'class="move-stop-down" ' +
                    'title="Move down" ' +
                    (
                        index === orderedStopIds.length - 1
                            ? 'disabled'
                            : ''
                    ) +
                    '>↓</button>' +
                    '</span>' +
                    '<button type="button" ' +
                    'class="selected-stop-remove">' +
                    'Remove' +
                    '</button>';

                selectedList.appendChild(item);
            });

            selectedCount.textContent = orderedStopIds.length;

            availableList
                .querySelectorAll('.stop-option')
                .forEach(function (option) {
                    const stopId = option.dataset.stopId;
                    const checkbox = option.querySelector(
                        '.available-stop-checkbox'
                    );
                    const isSelected = orderedStopIds.includes(
                        stopId
                    );

                    option.classList.toggle(
                        'selected',
                        isSelected
                    );

                    checkbox.checked = false;
                });

            writeHiddenInputs();
            filterAvailableStops();
        }

        function writeHiddenInputs() {
            routeForm
                .querySelectorAll(
                    'input[data-route-stop-input]'
                )
                .forEach(function (input) {
                    input.remove();
                });

            orderedStopIds.forEach(function (stopId) {
                const input = document.createElement('input');

                input.type = 'hidden';
                input.name = 'stopIds[]';
                input.value = stopId;
                input.dataset.routeStopInput = 'true';

                routeForm.appendChild(input);
            });
        }

        function filterAvailableStops() {
            const term = searchInput.value
                .trim()
                .toLowerCase();

            availableList
                .querySelectorAll('.stop-option')
                .forEach(function (option) {
                    const alreadySelected =
                        orderedStopIds.includes(
                            option.dataset.stopId
                        );

                    const matchesSearch =
                        option.dataset.search.includes(term);

                    option.style.display =
                        !alreadySelected && matchesSearch
                            ? 'flex'
                            : 'none';
                });
        }

        addButton.addEventListener('click', function () {
            availableList
                .querySelectorAll(
                    '.available-stop-checkbox:checked'
                )
                .forEach(function (checkbox) {
                    if (
                        !orderedStopIds.includes(checkbox.value)
                    ) {
                        orderedStopIds.push(checkbox.value);
                    }
                });

            renderSelectedStops();
        });

        removeButton.addEventListener('click', function () {
            const removingIds = Array.from(
                selectedList.querySelectorAll(
                    '.selected-stop-checkbox:checked'
                )
            ).map(function (checkbox) {
                return checkbox.closest(
                    '.selected-stop'
                ).dataset.stopId;
            });

            orderedStopIds = orderedStopIds.filter(
                function (stopId) {
                    return !removingIds.includes(stopId);
                }
            );

            renderSelectedStops();
        });

        selectedList.addEventListener('click', function (event) {
            const selectedStop = event.target.closest(
                '.selected-stop'
            );

            if (!selectedStop) {
                return;
            }

            const stopId = selectedStop.dataset.stopId;
            const index = orderedStopIds.indexOf(stopId);

            if (event.target.closest('.selected-stop-remove')) {
                orderedStopIds.splice(index, 1);
                renderSelectedStops();

                return;
            }

            if (
                event.target.closest('.move-stop-up')
                && index > 0
            ) {
                [
                    orderedStopIds[index - 1],
                    orderedStopIds[index],
                ] = [
                    orderedStopIds[index],
                    orderedStopIds[index - 1],
                ];

                renderSelectedStops();

                return;
            }

            if (
                event.target.closest('.move-stop-down')
                && index < orderedStopIds.length - 1
            ) {
                [
                    orderedStopIds[index],
                    orderedStopIds[index + 1],
                ] = [
                    orderedStopIds[index + 1],
                    orderedStopIds[index],
                ];

                renderSelectedStops();
            }
        });

        searchInput.addEventListener(
            'input',
            filterAvailableStops
        );

        routeForm.addEventListener('submit', function (event) {
            if (orderedStopIds.length < 2) {
                event.preventDefault();

                alert(
                    'Please select at least two bus stops for this route.'
                );

                selectedList.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center',
                });
            }
        });

        renderSelectedStops();
    });
</script>
