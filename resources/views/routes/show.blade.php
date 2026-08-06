@extends('layouts.admin')

@section('title', 'Route Details')

@section('content')
    @php
        $routeName = (string) ($route['name'] ?? 'Unnamed Route');
        $status = (string) ($route['status'] ?? 'Active');
        $mapStops = collect($stops)
            ->filter(fn ($stop) => ($stop['_hasCoordinates'] ?? false))
            ->map(fn ($stop) => [
                'id' => (string) $stop['_id'],
                'order' => (int) $stop['_order'],
                'name' => (string) ($stop['name'] ?? 'Unnamed Stop'),
                'latitude' => (float) $stop['_latitude'],
                'longitude' => (float) $stop['_longitude'],
            ])
            ->values()
            ->all();
    @endphp

    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >

    <style>
        .route-heading,
        .route-summary,
        .route-grid,
        .route-actions {
            display: flex;
            gap: 16px;
        }
        .route-heading {
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 22px;
        }
        .route-actions { flex-wrap: wrap; }
        .route-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            margin-bottom: 20px;
        }
        .route-grid {
            display: grid;
            grid-template-columns: minmax(300px, 0.8fr) minmax(420px, 1.2fr);
            align-items: start;
        }
        .route-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .05);
            padding: 20px;
        }
        .route-card h3 { margin: 0 0 14px; }
        .summary-value {
            color: #0f172a;
            font-size: 26px;
            font-weight: 700;
        }
        .summary-label { color: #64748b; margin-top: 4px; }
        .status-pill {
            border-radius: 999px;
            display: inline-block;
            font-size: 13px;
            font-weight: 700;
            padding: 6px 11px;
        }
        .status-active { background: #dcfce7; color: #166534; }
        .status-inactive { background: #fee2e2; color: #991b1b; }
        .stop-list { list-style: none; margin: 0; padding: 0; }
        .stop-item {
            border-left: 3px solid #2563eb;
            margin-left: 15px;
            padding: 0 0 20px 25px;
            position: relative;
        }
        .stop-item:last-child { padding-bottom: 0; }
        .stop-number {
            align-items: center;
            background: #2563eb;
            border: 3px solid #dbeafe;
            border-radius: 50%;
            color: #fff;
            display: flex;
            font-size: 12px;
            font-weight: 700;
            height: 30px;
            justify-content: center;
            left: -17px;
            position: absolute;
            top: 0;
            width: 30px;
        }
        .stop-name { color: #0f172a; font-weight: 700; }
        .stop-meta { color: #64748b; font-size: 13px; margin-top: 4px; }
        #route-map {
            border-radius: 12px;
            height: 520px;
            overflow: hidden;
            width: 100%;
        }
        .route-map-status {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            color: #1e40af;
            font-size: 13px;
            margin-bottom: 12px;
            padding: 10px 12px;
        }
        .route-map-status.warning {
            background: #fff7ed;
            border-color: #fed7aa;
            color: #9a3412;
        }
        .warning-box {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            border-radius: 10px;
            color: #9a3412;
            margin-bottom: 16px;
            padding: 12px 14px;
        }
        .bus-table { border-collapse: collapse; margin-top: 12px; width: 100%; }
        .bus-table th, .bus-table td {
            border-bottom: 1px solid #e2e8f0;
            padding: 11px 8px;
            text-align: left;
        }
        .empty-state { color: #64748b; padding: 18px 0; text-align: center; }
        @media (max-width: 900px) {
            .route-grid, .route-summary { grid-template-columns: 1fr; }
            .route-heading { flex-direction: column; }
            #route-map { height: 400px; }
        }
    </style>

    <div class="route-heading">
        <div>
            <h2>{{ $routeName }}</h2>
            <p class="muted">
                Route ID: <strong>{{ $routeId }}</strong>
                &nbsp;·&nbsp;
                <span class="status-pill {{ $status === 'Active' ? 'status-active' : 'status-inactive' }}">
                    {{ $status }}
                </span>
            </p>
            @if (! empty($route['description']))
                <p class="muted">{{ $route['description'] }}</p>
            @endif
        </div>

        <div class="route-actions">
            <a class="btn ghost" href="{{ route('admin.routes.index') }}">
                Back to Routes
            </a>
            <a class="btn primary" href="{{ route('admin.routes.edit', $routeId) }}">
                Edit Route
            </a>
        </div>
    </div>

    <div class="route-summary">
        <div class="route-card">
            <div class="summary-value">{{ count($stops) }}</div>
            <div class="summary-label">Bus stops found</div>
        </div>
        <div class="route-card">
            <div class="summary-value">{{ count($mapStops) }}</div>
            <div class="summary-label">Stops shown on map</div>
        </div>
        <div class="route-card">
            <div class="summary-value">{{ count($buses) }}</div>
            <div class="summary-label">Assigned buses</div>
        </div>
    </div>

    @if ($missingStopIds !== [])
        <div class="warning-box">
            The following stop IDs no longer exist in Firebase:
            <strong>{{ implode(', ', $missingStopIds) }}</strong>
        </div>
    @endif

    <div class="route-grid">
        <section class="route-card">
            <h3>Bus Stop Sequence</h3>

            @if ($stops === [])
                <div class="empty-state">No bus stops are assigned.</div>
            @else
                <ol class="stop-list">
                    @foreach ($stops as $stop)
                        <li class="stop-item">
                            <span class="stop-number">{{ $stop['_order'] }}</span>
                            <div class="stop-name">
                                {{ $stop['name'] ?? 'Unnamed Stop' }}
                            </div>
                            <div class="stop-meta">
                                {{ $stop['_id'] }}
                                @if (! empty($stop['address']))
                                    · {{ $stop['address'] }}
                                @endif
                            </div>
                            @if (! ($stop['_hasCoordinates'] ?? false))
                                <div class="stop-meta" style="color:#b45309">
                                    Coordinates are missing
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section class="route-card">
            <h3>Route Map</h3>
            @if (count($mapStops) > 0)
                <div id="route-map-status" class="route-map-status">
                    Calculating road route...
                </div>
                <div id="route-map"></div>
            @else
                <div class="empty-state">
                    Add latitude and longitude to the bus stops to display the map.
                </div>
            @endif
        </section>
    </div>

    <section class="route-card" style="margin-top:20px">
        <h3>Assigned Buses</h3>
        @if ($buses === [])
            <div class="empty-state">No buses currently use this route.</div>
        @else
            <div style="overflow-x:auto">
                <table class="bus-table">
                    <thead>
                        <tr>
                            <th>Bus ID</th>
                            <th>Name</th>
                            <th>Status</th>
                            <th>Driver</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($buses as $bus)
                            <tr>
                                <td>{{ $bus['_id'] }}</td>
                                <td>{{ $bus['name'] ?? $bus['busName'] ?? '—' }}</td>
                                <td>{{ $bus['status'] ?? '—' }}</td>
                                <td>{{ $bus['driverEmail'] ?? 'Not assigned' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if (count($mapStops) > 0)
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', async function () {
                const stops = @json($mapStops);
                const map = L.map('route-map');
                const statusBox = document.getElementById('route-map-status');
                const coordinates = stops.map(function (stop) {
                    return [stop.latitude, stop.longitude];
                });

                L.tileLayer(
                    'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                    {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap contributors'
                    }
                ).addTo(map);

                stops.forEach(function (stop) {
                    L.marker([stop.latitude, stop.longitude])
                        .addTo(map)
                        .bindPopup(
                            '<strong>' + stop.order + '. ' +
                            escapeHtml(stop.name) + '</strong><br>' +
                            escapeHtml(stop.id)
                        );
                });

                if (coordinates.length === 1) {
                    map.setView(coordinates[0], 15);
                    statusBox.textContent = 'Only one stop is available.';
                    return;
                }

                try {
                    const waypoints = stops.map(function (stop) {
                        return stop.longitude + ',' + stop.latitude;
                    }).join(';');

                    const routingUrl =
                        'https://router.project-osrm.org/route/v1/driving/' +
                        waypoints +
                        '?overview=full&geometries=geojson&steps=false';

                    const response = await fetch(routingUrl);

                    if (!response.ok) {
                        throw new Error('Routing service returned HTTP ' + response.status);
                    }

                    const result = await response.json();

                    if (
                        result.code !== 'Ok' ||
                        !result.routes ||
                        !result.routes[0] ||
                        !result.routes[0].geometry
                    ) {
                        throw new Error('No road route was found.');
                    }

                    const selectedRoute = result.routes[0];
                    const roadCoordinates = selectedRoute.geometry.coordinates
                        .map(function (point) {
                            return [point[1], point[0]];
                        });

                    const roadLine = L.polyline(roadCoordinates, {
                        color: '#2563eb',
                        weight: 5,
                        opacity: 0.9,
                        lineJoin: 'round'
                    }).addTo(map);

                    map.fitBounds(roadLine.getBounds(), {
                        padding: [35, 35]
                    });

                    const distanceKm = selectedRoute.distance / 1000;
                    const durationMinutes = Math.round(
                        selectedRoute.duration / 60
                    );

                    statusBox.textContent =
                        'Road route: ' + distanceKm.toFixed(1) +
                        ' km · Estimated driving time: ' +
                        durationMinutes + ' min';
                } catch (error) {
                    const fallbackLine = L.polyline(coordinates, {
                        color: '#f59e0b',
                        weight: 4,
                        opacity: 0.85,
                        dashArray: '8, 8'
                    }).addTo(map);

                    map.fitBounds(fallbackLine.getBounds(), {
                        padding: [35, 35]
                    });

                    statusBox.classList.add('warning');
                    statusBox.textContent =
                        'Road route could not be loaded. The dashed line is ' +
                        'only a temporary connection between bus stops.';

                    console.error('OSRM routing error:', error);
                }

                function escapeHtml(value) {
                    const element = document.createElement('div');
                    element.textContent = String(value);
                    return element.innerHTML;
                }
            });
        </script>
    @endif
@endsection
