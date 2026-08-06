<style>
    .attraction-fields {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .attraction-field {
        min-width: 0;
    }

    .attraction-field.full {
        grid-column: 1 / -1;
    }

    .attraction-field label {
        display: block;
        margin-bottom: 7px;
        font-size: 14px;
        font-weight: 700;
    }

    .required {
        color: #ef4444;
    }

    .field-help {
        display: block;
        margin-top: 6px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.5;
    }

    .field-error {
        display: block;
        margin-top: 6px;
        color: #dc2626;
        font-size: 13px;
    }

    .locked-field {
        background: #f1f5f9;
        color: #64748b;
        cursor: not-allowed;
    }

    .form-section {
        grid-column: 1 / -1;
        margin-top: 4px;
        padding-bottom: 8px;
        border-bottom: 1px solid #dbe5ee;
    }

    .form-section strong {
        display: block;
        color: #12324a;
        font-size: 16px;
    }

    .form-section span {
        display: block;
        margin-top: 4px;
        color: #64748b;
        font-size: 13px;
    }

    .image-preview-box {
        min-height: 190px;
        display: grid;
        place-items: center;
        padding: 14px;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        background: #f8fafc;
        color: #64748b;
        text-align: center;
    }

    .image-preview-box img {
        display: none;
        width: 100%;
        max-width: 420px;
        max-height: 260px;
        object-fit: cover;
        border-radius: 8px;
    }

    .bus-stop-information {
        display: none;
        margin-top: 9px;
        padding: 10px 12px;
        border: 1px solid #bfdbfe;
        border-radius: 8px;
        background: #eff6ff;
        color: #1e40af;
        font-size: 12px;
        line-height: 1.5;
    }

    @media (max-width: 760px) {
        .attraction-fields {
            grid-template-columns: 1fr;
        }

        .attraction-field.full,
        .form-section {
            grid-column: auto;
        }
    }
</style>

@php
    $isEditing = isset($id) && $id !== '';

    $oldImageUrl = trim((string) old(
        'imageUrl',
        $attraction['imageUrl'] ?? ''
    ));

    $oldImage = trim((string) old(
        'image',
        $attraction['image'] ?? ''
    ));

    $currentImage = $oldImageUrl !== ''
        ? $oldImageUrl
        : (
            str_starts_with($oldImage, 'http://')
            || str_starts_with($oldImage, 'https://')
                ? $oldImage
                : ''
        );

    $selectedBusStopId = old(
        'busStopId',
        $attraction['busStopId'] ?? ''
    );

    $selectedStatus = old(
        'status',
        $attraction['status'] ?? 'Active'
    );
@endphp

<div class="attraction-fields">
    <div class="form-section">
        <strong>Basic Information</strong>

        <span>
            Enter the attraction identity, category and availability.
        </span>
    </div>

    <div class="attraction-field">
        <label for="attractionId">
            Attraction ID
            @unless ($isEditing)
                <span class="required">*</span>
            @endunless
        </label>

        @if ($isEditing)
            <input
                id="attractionId"
                class="locked-field"
                type="text"
                value="{{ $id }}"
                readonly
                aria-describedby="attractionIdHelp"
            >

            <span class="field-help" id="attractionIdHelp">
                Attraction ID cannot be changed after creation.
            </span>
        @else
            <input
                id="attractionId"
                type="text"
                name="attractionId"
                value="{{ old('attractionId') }}"
                placeholder="Example: a_famosa"
                maxlength="80"
                pattern="[A-Za-z0-9_-]+"
                required
                aria-describedby="attractionIdHelp"
            >

            <span class="field-help" id="attractionIdHelp">
                Use letters, numbers, underscores or hyphens only.
                Example: <code>a_famosa</code>.
            </span>
        @endif

        @error('attractionId')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="attraction-field">
        <label for="name">
            Attraction Name
            <span class="required">*</span>
        </label>

        <input
            id="name"
            type="text"
            name="name"
            value="{{ old('name', $attraction['name'] ?? '') }}"
            placeholder="Example: A Famosa"
            maxlength="255"
            required
        >

        @error('name')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="attraction-field">
        <label for="category">
            Category
            <span class="required">*</span>
        </label>

        <select id="category" name="category" required>
            <option value="">Select category</option>

            @foreach ($categories as $category)
                <option
                    value="{{ $category }}"
                    @selected(
                        old(
                            'category',
                            $attraction['category'] ?? ''
                        ) === $category
                    )
                >
                    {{ $category }}
                </option>
            @endforeach
        </select>

        @error('category')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="attraction-field">
        <label for="status">
            Status
            <span class="required">*</span>
        </label>

        <select id="status" name="status" required>
            @foreach ($statuses as $status)
                <option
                    value="{{ $status }}"
                    @selected($selectedStatus === $status)
                >
                    {{ $status }}
                </option>
            @endforeach
        </select>

        <span class="field-help">
            Inactive attractions remain in Firebase but can be hidden
            from active listings.
        </span>

        @error('status')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="attraction-field full">
        <label for="description">
            Description
            <span class="required">*</span>
        </label>

        <textarea
            id="description"
            name="description"
            rows="5"
            maxlength="5000"
            placeholder="Describe this attraction..."
            required
        >{{ old(
            'description',
            $attraction['description'] ?? ''
        ) }}</textarea>

        @error('description')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-section">
        <strong>Location and Transportation</strong>

        <span>
            Set the attraction address, map coordinates and nearest bus stop.
        </span>
    </div>

    <div class="attraction-field">
        <label for="location">
            Location
            <span class="required">*</span>
        </label>

        <input
            id="location"
            type="text"
            name="location"
            value="{{ old(
                'location',
                $attraction['location'] ?? ''
            ) }}"
            placeholder="Example: Bandar Hilir"
            maxlength="255"
            required
        >

        @error('location')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="attraction-field">
        <label for="address">
            Full Address
            <span class="required">*</span>
        </label>

        <input
            id="address"
            type="text"
            name="address"
            value="{{ old(
                'address',
                $attraction['address'] ?? ''
            ) }}"
            placeholder="Full attraction address"
            maxlength="500"
            required
        >

        @error('address')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="attraction-field">
        <label for="latitude">
            Latitude
            <span class="required">*</span>
        </label>

        <input
            id="latitude"
            type="number"
            name="latitude"
            step="any"
            min="-90"
            max="90"
            value="{{ old(
                'latitude',
                $attraction['latitude'] ?? ''
            ) }}"
            placeholder="Example: 2.191855"
            required
        >

        <span class="field-help">
            Valid range: -90 to 90.
        </span>

        @error('latitude')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="attraction-field">
        <label for="longitude">
            Longitude
            <span class="required">*</span>
        </label>

        <input
            id="longitude"
            type="number"
            name="longitude"
            step="any"
            min="-180"
            max="180"
            value="{{ old(
                'longitude',
                $attraction['longitude'] ?? ''
            ) }}"
            placeholder="Example: 102.250090"
            required
        >

        <span class="field-help">
            Valid range: -180 to 180.
        </span>

        @error('longitude')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="attraction-field full">
        <label for="busStopId">
            Nearest Bus Stop
        </label>

        <select
            id="busStopId"
            name="busStopId"
            aria-describedby="busStopHelp"
        >
            <option value="">
                No bus stop assigned
            </option>

            @foreach ($busStops as $busStopId => $busStop)
                @if (is_array($busStop))
                    <option
                        value="{{ $busStopId }}"
                        data-name="{{ $busStop['name'] ?? $busStopId }}"
                        data-location="{{
                            $busStop['location']
                                ?? $busStop['address']
                                ?? ''
                        }}"
                        data-route="{{
                            $busStop['routeName']
                                ?? $busStop['routeId']
                                ?? ''
                        }}"
                        @selected(
                            $selectedBusStopId === $busStopId
                        )
                    >
                        {{ $busStop['name'] ?? 'Unnamed Bus Stop' }}
                        ({{ $busStopId }})
                    </option>
                @endif
            @endforeach
        </select>

        <span class="field-help" id="busStopHelp">
            Select the nearest existing bus stop. Leave empty if this
            attraction is not currently connected to a bus stop.
        </span>

        <div
            class="bus-stop-information"
            id="selectedBusStopInformation"
        ></div>

        @error('busStopId')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-section">
        <strong>Visitor Information</strong>

        <span>
            Provide opening hours, entrance fee and estimated visit duration.
        </span>
    </div>

    <div class="attraction-field">
        <label for="openingHours">
            Opening Hours
            <span class="required">*</span>
        </label>

        <input
            id="openingHours"
            type="text"
            name="openingHours"
            value="{{ old(
                'openingHours',
                $attraction['openingHours'] ?? ''
            ) }}"
            placeholder="Example: 9:00 AM - 6:00 PM"
            maxlength="255"
            required
        >

        @error('openingHours')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="attraction-field">
        <label for="entranceFee">
            Entrance Fee
            <span class="required">*</span>
        </label>

        <input
            id="entranceFee"
            type="text"
            name="entranceFee"
            value="{{ old(
                'entranceFee',
                $attraction['entranceFee'] ?? ''
            ) }}"
            placeholder="Example: RM10 or Free"
            maxlength="255"
            required
        >

        @error('entranceFee')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="attraction-field">
        <label for="estimatedDuration">
            Estimated Duration
            <span class="required">*</span>
        </label>

        <input
            id="estimatedDuration"
            type="text"
            name="estimatedDuration"
            value="{{ old(
                'estimatedDuration',
                $attraction['estimatedDuration'] ?? ''
            ) }}"
            placeholder="Example: 1 - 2 hours"
            maxlength="255"
            required
        >

        @error('estimatedDuration')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-section">
        <strong>Attraction Image</strong>

        <span>
            Provide either a Flutter asset path or an online image URL.
        </span>
    </div>

    <div class="attraction-field">
        <label for="image">
            Image / Asset Path
        </label>

        <input
            id="image"
            type="text"
            name="image"
            value="{{ old(
                'image',
                $attraction['image'] ?? ''
            ) }}"
            placeholder="Example: assets/images/a_famosa.jpg"
            maxlength="2048"
        >

        <span class="field-help">
            Use this if the Flutter application loads a local asset.
        </span>

        @error('image')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="attraction-field">
        <label for="imageUrl">
            Online Image URL
        </label>

        <input
            id="imageUrl"
            type="url"
            name="imageUrl"
            value="{{ old(
                'imageUrl',
                $attraction['imageUrl'] ?? ''
            ) }}"
            placeholder="https://example.com/image.jpg"
            maxlength="2048"
        >

        <span class="field-help">
            At least one image field must be entered.
        </span>

        @error('imageUrl')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="attraction-field full">
        <label>Image Preview</label>

        <div class="image-preview-box">
            <img
                id="attractionImagePreview"
                src="{{ $currentImage }}"
                alt="Attraction image preview"
            >

            <span id="imagePreviewMessage">
                Enter an online image URL to preview the image.
            </span>
        </div>
    </div>

    @if ($isEditing)
        <div
            class="attraction-field full"
            style="
                padding: 14px;
                border: 1px solid #dbe5ee;
                border-radius: 10px;
                background: #f8fafc;
            "
        >
            <strong>System-managed information</strong>

            <div class="field-help">
                Rating, rating count, creation date and Attraction ID are
                preserved automatically and cannot be changed from this form.
            </div>
        </div>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const urlInput = document.getElementById('imageUrl');
        const assetInput = document.getElementById('image');
        const preview = document.getElementById(
            'attractionImagePreview'
        );
        const message = document.getElementById(
            'imagePreviewMessage'
        );
        const busStopSelect = document.getElementById('busStopId');
        const busStopInformation = document.getElementById(
            'selectedBusStopInformation'
        );

        function updatePreview() {
            const onlineUrl = urlInput
                ? urlInput.value.trim()
                : '';

            const assetValue = assetInput
                ? assetInput.value.trim()
                : '';

            const assetIsOnline =
                assetValue.startsWith('http://')
                || assetValue.startsWith('https://');

            const previewUrl = onlineUrl
                || (assetIsOnline ? assetValue : '');

            if (!previewUrl) {
                preview.removeAttribute('src');
                preview.style.display = 'none';
                message.style.display = 'block';

                message.textContent = assetValue !== ''
                    ? 'Local Flutter assets cannot be previewed in the browser.'
                    : 'Enter an online image URL to preview the image.';

                return;
            }

            preview.src = previewUrl;
        }

        function updateBusStopInformation() {
            if (!busStopSelect || !busStopInformation) {
                return;
            }

            const option =
                busStopSelect.options[busStopSelect.selectedIndex];

            if (!option || option.value === '') {
                busStopInformation.style.display = 'none';
                busStopInformation.textContent = '';
                return;
            }

            const name = option.dataset.name || option.value;
            const location = option.dataset.location || '';
            const route = option.dataset.route || '';

            const details = [
                'Selected: ' + name,
                'ID: ' + option.value
            ];

            if (location !== '') {
                details.push('Location: ' + location);
            }

            if (route !== '') {
                details.push('Route: ' + route);
            }

            busStopInformation.textContent = details.join(' • ');
            busStopInformation.style.display = 'block';
        }

        preview.addEventListener('error', function () {
            preview.style.display = 'none';
            message.style.display = 'block';
            message.textContent =
                'The image could not be loaded. Check the URL.';
        });

        preview.addEventListener('load', function () {
            preview.style.display = 'block';
            message.style.display = 'none';
        });

        if (urlInput) {
            urlInput.addEventListener('input', updatePreview);
        }

        if (assetInput) {
            assetInput.addEventListener('input', updatePreview);
        }

        if (busStopSelect) {
            busStopSelect.addEventListener(
                'change',
                updateBusStopInformation
            );
        }

        updatePreview();
        updateBusStopInformation();
    });
</script>