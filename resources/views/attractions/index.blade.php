@extends('layouts.admin')

@section('title', 'Manage Attractions')

@section('content')
    <style>
        .import-card {
            margin-bottom: 18px;
            padding: 20px;
            border: 1px solid #dbe7f3;
            border-radius: 12px;
            background: #ffffff;
        }

        .import-header,
        .import-form {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .import-header {
            align-items: flex-start;
            margin-bottom: 16px;
        }

        .import-header h3 {
            margin: 0 0 6px;
        }

        .import-file-field {
            flex: 1;
            min-width: 260px;
        }

        .import-file-field label {
            display: block;
            margin-bottom: 7px;
            font-weight: 700;
        }

        .import-file-field input {
            width: 100%;
        }

        .import-note {
            margin-top: 14px;
            padding: 12px 14px;
            border: 1px solid #bfdbfe;
            border-radius: 9px;
            background: #eff6ff;
            color: #1e40af;
            font-size: 13px;
            line-height: 1.6;
        }

        .json-example {
            display: none;
            margin-top: 16px;
            overflow: auto;
            padding: 16px;
            border-radius: 9px;
            background: #0f172a;
            color: #e2e8f0;
            font-family: monospace;
            font-size: 12px;
            line-height: 1.6;
            white-space: pre;
        }

        .attraction-image,
        .image-placeholder {
            width: 82px;
            height: 62px;
            border: 1px solid #dbe7f3;
            border-radius: 8px;
        }

        .attraction-image {
            object-fit: cover;
        }

        .image-placeholder {
            display: grid;
            place-items: center;
            background: #f1f5f9;
            color: #64748b;
            font-size: 12px;
            text-align: center;
        }

        .status-active {
            background: #dcfce7;
            color: #166534;
        }

        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .related-bus {
            display: inline-block;
            margin: 3px 3px 0 0;
            padding: 3px 7px;
            border-radius: 6px;
            background: #e0f2fe;
            color: #075985;
            font-size: 12px;
            font-weight: 600;
        }

        @media (max-width: 760px) {
            .import-header,
            .import-form {
                flex-direction: column;
                align-items: stretch;
            }

            .import-file-field {
                min-width: 100%;
            }
        }
    </style>

    <div class="import-card">
        <div class="import-header">
            <div>
                <h3>Import Attractions from JSON</h3>

                <div class="muted">
                    Add new attractions or merge changes into existing records.
                </div>
            </div>

            <button
                class="btn ghost"
                type="button"
                id="toggleJsonExample"
            >
                Show JSON Format
            </button>
        </div>

        <form
            class="import-form"
            method="POST"
            action="{{ route('admin.attractions.import') }}"
            enctype="multipart/form-data"
            onsubmit="
                return confirm(
                    'Import using Merge/Update? Existing ratings and other attractions will be preserved.'
                );
            "
        >
            @csrf

            <div class="import-file-field">
                <label for="attractionJsonFile">
                    Select JSON File
                </label>

                <input
                    id="attractionJsonFile"
                    type="file"
                    name="json_file"
                    accept=".json,.txt,application/json,text/plain"
                    required
                >

                @error('json_file')
                    <div style="margin-top: 6px; color: #dc2626;">
                        {!! nl2br(e($message)) !!}
                    </div>
                @enderror
            </div>

            <button class="btn" type="submit">
                Import JSON
            </button>

            <button
                class="btn secondary"
                type="button"
                id="downloadAttractionTemplate"
            >
                Download Template
            </button>
        </form>

        <div class="import-note">
            <strong>Merge/Update:</strong>
            Matching attraction IDs will be updated without deleting ratings,
            existing attractions or other Firebase nodes. The selected
            <code>busStopId</code> must already exist.
        </div>

        <pre
            class="json-example"
            id="attractionJsonExample"
        >{
  "a_famosa": {
    "name": "A Famosa",
    "category": "Historical",
    "status": "Active",
    "description": "A historical landmark in Melaka.",
    "image": "assets/images/a_famosa.jpg",
    "imageUrl": "",
    "location": "Bandar Hilir",
    "address": "Jalan Parameswara, Bandar Hilir, Melaka",
    "openingHours": "24 Hours",
    "entranceFee": "Free",
    "estimatedDuration": "1 hour",
    "latitude": 2.1919,
    "longitude": 102.2501,
    "busStopId": "stop_001"
  }
}</pre>
    </div>

    <div class="toolbar">
        <form
            class="filter"
            method="GET"
            action="{{ route('admin.attractions.index') }}"
            style="align-items: flex-end; flex-wrap: wrap;"
        >
            <div>
                <label for="search">Search</label>

                <input
                    id="search"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="ID, attraction, location or bus stop"
                    style="min-width: 260px;"
                >
            </div>

            <div>
                <label for="category">Category</label>

                <select id="category" name="category">
                    <option value="">All categories</option>

                    @foreach ($categories as $category)
                        <option
                            value="{{ $category }}"
                            @selected($selectedCategory === $category)
                        >
                            {{ $category }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status">Status</label>

                <select id="status" name="status">
                    <option value="">All statuses</option>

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

            <button class="btn secondary" type="submit">
                Apply Filter
            </button>

            <a
                class="btn ghost"
                href="{{ route('admin.attractions.index') }}"
            >
                Reset
            </a>
        </form>

        <a
            class="btn"
            href="{{ route('admin.attractions.create') }}"
        >
            + Add Attraction
        </a>
    </div>

    <div
        class="card"
        style="margin-bottom: 16px; padding: 14px 18px;"
    >
        <strong>{{ count($attractions) }}</strong>

        <span class="muted">
            attraction(s) found
        </span>
    </div>

    <div class="table-wrap">
        <table style="min-width: 1500px;">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Attraction</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Location</th>
                    <th>Bus Stop & Buses</th>
                    <th>Opening & Fee</th>
                    <th>Coordinates</th>
                    <th>Quick Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($attractions as $id => $attraction)
                    @php
                        $imageUrl = trim(
                            (string) ($attraction['imageUrl'] ?? '')
                        );

                        $image = trim(
                            (string) ($attraction['image'] ?? '')
                        );

                        $imageSource =
                            $imageUrl !== '' ? $imageUrl : $image;

                        $isOnlineImage =
                            str_starts_with($imageSource, 'http://')
                            || str_starts_with($imageSource, 'https://');

                        $status =
                            $attraction['status'] ?? 'Active';

                        $busStopId = trim(
                            (string) ($attraction['busStopId'] ?? '')
                        );

                        $busStop =
                            $attraction['_busStop'] ?? [];

                        $relatedBuses =
                            $attraction['_buses'] ?? [];

                        $latitude =
                            $attraction['latitude'] ?? null;

                        $longitude =
                            $attraction['longitude'] ?? null;

                        $hasCoordinates =
                            is_numeric($latitude)
                            && is_numeric($longitude);

                        $deleteDisabled = $busStopId !== '';
                    @endphp

                    <tr>
                        <td>
                            @if ($isOnlineImage)
                                <img
                                    class="attraction-image"
                                    src="{{ $imageSource }}"
                                    alt="{{ $attraction['name'] ?? 'Attraction' }}"
                                    onerror="
                                        this.style.display='none';
                                        this.nextElementSibling.style.display='grid';
                                    "
                                >

                                <div
                                    class="image-placeholder"
                                    style="display: none;"
                                >
                                    Image unavailable
                                </div>
                            @elseif ($imageSource !== '')
                                <div
                                    class="image-placeholder"
                                    title="{{ $imageSource }}"
                                >
                                    Local asset
                                </div>
                            @else
                                <div class="image-placeholder">
                                    No image
                                </div>
                            @endif
                        </td>

                        <td style="max-width: 300px;">
                            <strong>
                                {{ $attraction['name'] ?? 'Unnamed Attraction' }}
                            </strong>

                            <br>

                            <span class="muted code">{{ $id }}</span>

                            <div class="muted" style="margin-top: 7px;">
                                {{
                                    \Illuminate\Support\Str::limit(
                                        $attraction['description'] ?? '-',
                                        100
                                    )
                                }}
                            </div>

                            @if (! empty($attraction['estimatedDuration']))
                                <div class="muted" style="margin-top: 5px;">
                                    Duration:
                                    {{ $attraction['estimatedDuration'] }}
                                </div>
                            @endif
                        </td>

                        <td>
                            <span class="badge user">
                                {{ $attraction['category'] ?? '-' }}
                            </span>
                        </td>

                        <td>
                            <span
                                class="badge {{
                                    $status === 'Active'
                                        ? 'status-active'
                                        : 'status-inactive'
                                }}"
                            >
                                {{ $status }}
                            </span>
                        </td>

                        <td style="max-width: 240px;">
                            <strong>
                                {{ $attraction['location'] ?? '-' }}
                            </strong>

                            <div class="muted" style="margin-top: 5px;">
                                {{ $attraction['address'] ?? '-' }}
                            </div>
                        </td>

                        <td style="max-width: 250px;">
                            @if ($busStopId !== '')
                                <strong>
                                    {{
                                        is_array($busStop)
                                            ? ($busStop['name'] ?? $busStopId)
                                            : $busStopId
                                    }}
                                </strong>

                                <br>

                                <span class="muted">
                                    {{ $busStopId }}
                                </span>

                                <div style="margin-top: 7px;">
                                    @forelse ($relatedBuses as $busId => $bus)
                                        <span class="related-bus">
                                            {{ $bus['name'] ?? $busId }}
                                        </span>
                                    @empty
                                        <span class="muted">
                                            No related buses
                                        </span>
                                    @endforelse
                                </div>
                            @else
                                <span class="muted">
                                    No bus stop assigned
                                </span>
                            @endif
                        </td>

                        <td>
                            <strong>Hours:</strong><br>
                            {{ $attraction['openingHours'] ?? '-' }}

                            <br><br>

                            <strong>Fee:</strong><br>
                            {{ $attraction['entranceFee'] ?? '-' }}
                        </td>

                        <td>
                            @if ($hasCoordinates)
                                <span class="code">
                                    {{ $latitude }}, {{ $longitude }}
                                </span>

                                <br><br>

                                <a
                                    class="btn small ghost"
                                    href="https://www.google.com/maps?q={{ $latitude }},{{ $longitude }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    Open Map
                                </a>
                            @else
                                <span class="muted">
                                    No coordinates
                                </span>
                            @endif
                        </td>

                        <td>
                            <form
                                method="POST"
                                action="{{
                                    route('admin.attractions.status', $id)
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
                                            @selected($status === $statusOption)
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
                        </td>

                        <td>
                            <div class="actions">
                                <a
                                    class="btn small secondary"
                                    href="{{
                                        route(
                                            'admin.attractions.edit',
                                            $id
                                        )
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
                                        title="Remove the bus stop connection first"
                                    >
                                        Delete
                                    </button>

                                    <div
                                        class="muted"
                                        style="margin-top: 5px; max-width: 180px;"
                                    >
                                        Remove bus stop connection before deleting.
                                    </div>
                                @else
                                    <form
                                        class="inline"
                                        method="POST"
                                        action="{{
                                            route(
                                                'admin.attractions.destroy',
                                                $id
                                            )
                                        }}"
                                        onsubmit="
                                            return confirm(
                                                'Delete {{ $id }} permanently? This action cannot be undone.'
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
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="empty">
                            @if (
                                $search !== ''
                                || $selectedCategory !== ''
                                || $selectedStatus !== ''
                            )
                                No attractions match the selected filters.
                            @else
                                No attractions found.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleButton = document.getElementById(
                'toggleJsonExample'
            );

            const exampleBox = document.getElementById(
                'attractionJsonExample'
            );

            const downloadButton = document.getElementById(
                'downloadAttractionTemplate'
            );

            if (toggleButton && exampleBox) {
                toggleButton.addEventListener('click', function () {
                    const isVisible =
                        exampleBox.style.display === 'block';

                    exampleBox.style.display =
                        isVisible ? 'none' : 'block';

                    toggleButton.textContent =
                        isVisible
                            ? 'Show JSON Format'
                            : 'Hide JSON Format';
                });
            }

            if (downloadButton) {
                downloadButton.addEventListener('click', function () {
                    const template = {
                        a_famosa: {
                            name: 'A Famosa',
                            category: 'Historical',
                            status: 'Active',
                            description:
                                'A historical landmark in Melaka.',
                            image:
                                'assets/images/a_famosa.jpg',
                            imageUrl: '',
                            location: 'Bandar Hilir',
                            address:
                                'Jalan Parameswara, Bandar Hilir, Melaka',
                            openingHours: '24 Hours',
                            entranceFee: 'Free',
                            estimatedDuration: '1 hour',
                            latitude: 2.1919,
                            longitude: 102.2501,
                            busStopId: 'stop_001'
                        }
                    };

                    const blob = new Blob(
                        [JSON.stringify(template, null, 2)],
                        { type: 'application/json' }
                    );

                    const downloadUrl =
                        URL.createObjectURL(blob);

                    const link =
                        document.createElement('a');

                    link.href = downloadUrl;
                    link.download =
                        'attractions-template.json';

                    document.body.appendChild(link);
                    link.click();
                    link.remove();

                    URL.revokeObjectURL(downloadUrl);
                });
            }
        });
    </script>
@endsection