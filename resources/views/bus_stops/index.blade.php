@extends('layouts.admin')

@section('title', 'Manage Bus Stops')

@section('content')
    <style>
        .import-card {
            margin-bottom: 18px;
            padding: 20px;
            border: 1px solid #DBE7F3;
            border-radius: 12px;
            background: #FFFFFF;
        }

        .import-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 16px;
        }

        .import-header h3 {
            margin: 0 0 6px;
        }

        .import-form {
            display: flex;
            align-items: flex-end;
            gap: 12px;
            flex-wrap: wrap;
        }

        .import-file-field {
            flex: 1;
            min-width: 260px;
        }

        .import-file-field label {
            display: block;
            margin-bottom: 7px;
            font-size: 14px;
            font-weight: 700;
        }

        .import-file-field input {
            width: 100%;
        }

        .import-warning {
            margin-top: 14px;
            padding: 12px 14px;
            border: 1px solid #FDE68A;
            border-radius: 9px;
            background: #FFFBEB;
            color: #92400E;
            font-size: 13px;
            line-height: 1.6;
        }

        .json-example {
            display: none;
            margin-top: 16px;
            overflow: auto;
            padding: 16px;
            border-radius: 9px;
            background: #0F172A;
            color: #E2E8F0;
            font-family: monospace;
            font-size: 12px;
            line-height: 1.6;
            white-space: pre;
        }

        .record-summary {
            margin-bottom: 16px;
            padding: 14px 18px;
        }

        .coordinate-text {
            display: inline-block;
            margin-top: 5px;
        }

        @media (max-width: 760px) {
            .import-header {
                flex-direction: column;
            }

            .import-form {
                align-items: stretch;
            }

            .import-file-field {
                min-width: 100%;
            }
        }
    </style>

    {{-- Import JSON section --}}
    <div class="import-card">
        <div class="import-header">
            <div>
                <h3>Import Bus Stops from JSON</h3>

                <div class="muted">
                    Add new bus stops or update existing bus stops
                    using their Firebase IDs.
                </div>
            </div>

            <button
                class="btn ghost"
                type="button"
                id="toggleBusStopJsonExample"
            >
                Show JSON Format
            </button>
        </div>

        <form
            class="import-form"
            method="POST"
            action="{{ route('admin.bus-stops.import') }}"
            enctype="multipart/form-data"
            onsubmit="return confirm(
                'Import these bus stop records into Firebase? Existing IDs will be updated.'
            )"
        >
            @csrf

            <div class="import-file-field">
                <label for="busStopJsonFile">
                    Select JSON File
                </label>

                <input
                    id="busStopJsonFile"
                    type="file"
                    name="json_file"
                    accept=".json,application/json"
                    required
                >

                @error('json_file')
                    <div
                        style="
                            margin-top: 6px;
                            color: #DC2626;
                            font-size: 13px;
                        "
                    >
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <button class="btn" type="submit">
                Import JSON
            </button>

            <button
                class="btn secondary"
                type="button"
                id="downloadBusStopTemplate"
            >
                Download Template
            </button>
        </form>

        <div class="import-warning">
            <strong>Import method: Merge/Update.</strong>
            New Firebase IDs will be added and matching IDs will be
            updated. Existing bus stops that are not included in the
            JSON file will remain unchanged. Other database nodes such
            as users, buses, attractions and planners will not be
            deleted.
        </div>

        <pre
            class="json-example"
            id="busStopJsonExample"
        >{
  "melaka_sentral": {
    "name": "Melaka Sentral",
    "location": "Plaza Melaka Sentral, Melaka",
    "latitude": 2.2214,
    "longitude": 102.2492,
    "routeName": "Route 1",
    "description": "Main bus terminal in Melaka.",
    "status": "Active"
  },
  "dataran_pahlawan": {
    "name": "Dataran Pahlawan Bus Stop",
    "location": "Bandar Hilir, Melaka",
    "latitude": 2.1896,
    "longitude": 102.2507,
    "routeName": "Route 1",
    "description": "Bus stop near Dataran Pahlawan.",
    "status": "Active"
  }
}</pre>
    </div>

    {{-- Toolbar --}}
    <div class="toolbar">
        <div class="muted">
            Firebase path: /busStops
        </div>

        <a
            class="btn"
            href="{{ route('admin.bus-stops.create') }}"
        >
            + Add Bus Stop
        </a>
    </div>

    {{-- Record count --}}
    <div class="card record-summary">
        <strong>{{ count($busStops) }}</strong>

        <span class="muted">
            bus stop(s) found in Firebase
        </span>
    </div>

    {{-- Bus stops table --}}
    <div class="table-wrap">
        <table style="min-width: 1100px;">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Route</th>
                    <th>Status</th>
                    <th>Location</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($busStops as $id => $busStop)
                    @php
                        $latitude = $busStop['latitude'] ?? null;
                        $longitude = $busStop['longitude'] ?? null;

                        $hasCoordinates =
                            is_numeric($latitude)
                            && is_numeric($longitude);

                        $status =
                            $busStop['status'] ?? 'Inactive';

                        $statusClass =
                            strtolower($status) === 'active'
                                ? 'active'
                                : 'inactive';
                    @endphp

                    <tr>
                        <td>
                            <strong>
                                {{ $busStop['name'] ?? '-' }}
                            </strong>

                            <br>

                            <span class="muted code">
                                {{ $id }}
                            </span>
                        </td>

                        <td>
                            {{ $busStop['routeName'] ?? '-' }}
                        </td>

                        <td>
                            <span class="badge {{ $statusClass }}">
                                {{ $status }}
                            </span>
                        </td>

                        <td style="max-width: 280px;">
                            <strong>
                                {{ $busStop['location'] ?? '-' }}
                            </strong>

                            <br>

                            @if ($hasCoordinates)
                                <span class="muted code coordinate-text">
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
                                <span class="muted coordinate-text">
                                    No coordinates
                                </span>
                            @endif
                        </td>

                        <td style="max-width: 320px;">
                            {{
                                \Illuminate\Support\Str::limit(
                                    $busStop['description'] ?? '-',
                                    100
                                )
                            }}
                        </td>

                        <td>
                            <div class="actions">
                                <a
                                    class="btn small secondary"
                                    href="{{ route(
                                        'admin.bus-stops.edit',
                                        $id
                                    ) }}"
                                >
                                    Edit
                                </a>

                                <form
                                    class="inline"
                                    method="POST"
                                    action="{{ route(
                                        'admin.bus-stops.destroy',
                                        $id
                                    ) }}"
                                    onsubmit="return confirm(
                                        'Delete this bus stop permanently?'
                                    )"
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
                        <td colspan="6" class="empty">
                            No bus stops found in Firebase.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleButton = document.getElementById(
                'toggleBusStopJsonExample'
            );

            const exampleBox = document.getElementById(
                'busStopJsonExample'
            );

            const downloadButton = document.getElementById(
                'downloadBusStopTemplate'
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
                        melaka_sentral: {
                            name: 'Melaka Sentral',
                            location:
                                'Plaza Melaka Sentral, Melaka',
                            latitude: 2.2214,
                            longitude: 102.2492,
                            routeName: 'Route 1',
                            description:
                                'Main bus terminal in Melaka.',
                            status: 'Active'
                        },
                        dataran_pahlawan: {
                            name:
                                'Dataran Pahlawan Bus Stop',
                            location:
                                'Bandar Hilir, Melaka',
                            latitude: 2.1896,
                            longitude: 102.2507,
                            routeName: 'Route 1',
                            description:
                                'Bus stop near Dataran Pahlawan.',
                            status: 'Active'
                        }
                    };

                    const jsonContent = JSON.stringify(
                        template,
                        null,
                        2
                    );

                    const blob = new Blob(
                        [jsonContent],
                        {
                            type: 'application/json'
                        }
                    );

                    const downloadUrl =
                        URL.createObjectURL(blob);

                    const link =
                        document.createElement('a');

                    link.href = downloadUrl;
                    link.download = 'bus-stops-template.json';

                    document.body.appendChild(link);
                    link.click();
                    link.remove();

                    URL.revokeObjectURL(downloadUrl);
                });
            }
        });
    </script>
@endsection