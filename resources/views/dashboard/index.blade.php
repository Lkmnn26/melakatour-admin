@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        crossorigin=""
    >

    <style>
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 16px;
        }

        .dashboard-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .05);
            padding: 18px;
        }

        .dashboard-card .metric {
            color: #12324a;
            font-size: 30px;
            font-weight: 800;
            line-height: 1.2;
            margin-top: 6px;
        }

        .dashboard-card .muted,
        .live-muted {
            color: #64748b;
        }

        .dashboard-section {
            margin-top: 18px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .summary-line {
            align-items: center;
            display: flex;
            justify-content: space-between;
            margin-top: 12px;
        }

        .live-header,
        .live-filters {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: space-between;
        }

        .live-filters {
            justify-content: flex-start;
            margin-top: 14px;
        }

        .live-filters select,
        .live-filters input {
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            min-height: 42px;
            padding: 8px 12px;
        }

        .live-map-layout {
            display: grid;
            gap: 16px;
            grid-template-columns: minmax(0, 2fr) minmax(280px, .8fr);
            margin-top: 16px;
        }

        #live-bus-map {
            background: #e2e8f0;
            border-radius: 14px;
            height: 520px;
            overflow: hidden;
            width: 100%;
            z-index: 1;
        }

        .bus-list {
            max-height: 520px;
            overflow-y: auto;
        }

        .bus-item {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            cursor: pointer;
            margin-bottom: 10px;
            padding: 13px;
            transition: .15s ease;
        }

        .bus-item:hover {
            border-color: #42a5f5;
            transform: translateY(-1px);
        }

        .bus-item-title {
            align-items: center;
            display: flex;
            gap: 8px;
            justify-content: space-between;
        }

        .status-dot {
            border-radius: 999px;
            display: inline-block;
            height: 10px;
            margin-right: 6px;
            width: 10px;
        }

        .status-active { background: #22c55e; }
        .status-delayed { background: #f59e0b; }
        .status-offline { background: #94a3b8; }

        .live-bus-icon {
            align-items: center;
            border: 3px solid #fff;
            border-radius: 50%;
            box-shadow: 0 4px 12px rgba(15, 23, 42, .28);
            color: #fff;
            display: flex;
            font-size: 16px;
            height: 36px;
            justify-content: center;
            width: 36px;
        }

        .route-stop-icon {
            background: #fff;
            border: 3px solid #1e88e5;
            border-radius: 50%;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .25);
            height: 16px;
            width: 16px;
        }

        .map-alert {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            border-radius: 10px;
            color: #9a3412;
            display: none;
            margin-top: 12px;
            padding: 10px 12px;
        }

        @media (max-width: 900px) {
            .live-map-layout,
            .summary-grid {
                grid-template-columns: 1fr;
            }

            #live-bus-map { height: 430px; }
            .bus-list { max-height: 390px; }
        }
    </style>

    <div class="dashboard-grid">
        @foreach ([
            'attractions' => 'Total Attractions',
            'buses' => 'Total Buses',
            'users' => 'Total Users',
            'drivers' => 'Total Drivers',
            'busStops' => 'Total Bus Stops',
            'routes' => 'Total Routes',
            'applications' => 'Driver Applications',
        ] as $countKey => $countLabel)
            <div class="dashboard-card">
                <div class="muted">{{ $countLabel }}</div>
                <div class="metric">{{ $counts[$countKey] ?? 0 }}</div>
            </div>
        @endforeach
    </div>

    <div class="dashboard-section summary-grid">
        <div class="dashboard-card">
            <h3>Application Summary</h3>
            @foreach (['Pending', 'Approved', 'Rejected'] as $status)
                <div class="summary-line">
                    <span class="badge {{ strtolower($status) }}">{{ $status }}</span>
                    <strong>{{ $applicationSummary[$status] ?? 0 }}</strong>
                </div>
            @endforeach
        </div>

        <div class="dashboard-card">
            <h3>Bus Status Summary</h3>
            @foreach (['Active', 'Delayed', 'Offline'] as $status)
                <div class="summary-line">
                    <span class="badge {{ strtolower($status) }}">{{ $status }}</span>
                    <strong id="summary-{{ strtolower($status) }}">
                        {{ $busSummary[$status] ?? 0 }}
                    </strong>
                </div>
            @endforeach
        </div>
    </div>

    <div class="dashboard-section dashboard-card">
        <div class="live-header">
            <div>
                <h2 style="margin:0">Live Bus Monitoring</h2>
                <div class="live-muted" id="live-update-text">
                    Loading current bus locations...
                </div>
            </div>
            <div>
                <span class="status-dot status-active"></span>Active&nbsp;&nbsp;
                <span class="status-dot status-delayed"></span>Delayed&nbsp;&nbsp;
                <span class="status-dot status-offline"></span>Offline
            </div>
        </div>

        <div class="live-filters">
            <input
                id="bus-search"
                type="search"
                placeholder="Search bus or driver..."
                aria-label="Search bus or driver"
            >

            <select id="bus-status-filter" aria-label="Filter bus status">
                <option value="">All Statuses</option>
                <option value="Active">Active</option>
                <option value="Delayed">Delayed</option>
                <option value="Offline">Offline</option>
            </select>

            <select id="bus-route-filter" aria-label="Filter bus route">
                <option value="">All Routes</option>
                @foreach ($routeOptions as $routeId => $routeName)
                    <option value="{{ $routeId }}">
                        {{ $routeName }} ({{ $routeId }})
                    </option>
                @endforeach
            </select>

            <strong id="visible-bus-count">0 buses shown</strong>
        </div>

        <div id="map-alert" class="map-alert"></div>

        <div class="live-map-layout">
            <div id="live-bus-map"></div>
            <div id="bus-list" class="bus-list"></div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const initialBuses = @json($mapBuses ?? []);
            const initialBusStops = @json($mapBusStops ?? []);
            const busesUrl = @json($firebaseBusesUrl);
            const busStopsUrl = @json($firebaseBusStopsUrl);
            const routes = @json($routeOptions ?? []);
            const defaultCentre = [2.1896, 102.2501];

            const map = L.map('live-bus-map').setView(defaultCentre, 12);
            const markers = {};
            let buses = normaliseCollection(initialBuses);
            let busStops = normaliseBusStops(initialBusStops);
            let routeLayer = L.layerGroup().addTo(map);
            let routeDrawVersion = 0;
            const routeGeometryCache = {};
            let hasFittedBounds = false;

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19,
            }).addTo(map);

            const searchInput = document.getElementById('bus-search');
            const statusFilter = document.getElementById('bus-status-filter');
            const routeFilter = document.getElementById('bus-route-filter');
            const busList = document.getElementById('bus-list');
            const visibleCount = document.getElementById('visible-bus-count');
            const updateText = document.getElementById('live-update-text');
            const mapAlert = document.getElementById('map-alert');

            [searchInput, statusFilter, routeFilter].forEach(function (control) {
                control.addEventListener('input', render);
                control.addEventListener('change', render);
            });

            function escapeHtml(value) {
                const element = document.createElement('div');
                element.textContent = String(value ?? '');
                return element.innerHTML;
            }

            function normaliseStatus(value) {
                const status = String(value ?? '').toLowerCase();
                if (status === 'active' || status === 'online') return 'Active';
                if (status === 'delayed' || status === 'delay') return 'Delayed';
                return 'Offline';
            }

            function parseCoordinate(value) {
                const parsed = Number(value);
                return Number.isFinite(parsed) ? parsed : null;
            }

            function normaliseCollection(raw) {
                const result = {};

                Object.entries(raw || {}).forEach(function ([id, source]) {
                    if (!source || typeof source !== 'object') return;

                    const location = source.location && typeof source.location === 'object'
                        ? source.location
                        : {};
                    const routeId = String(source.routeId ?? '');

                    result[id] = {
                        id: String(source.id ?? id),
                        name: String(source.name ?? id),
                        status: normaliseStatus(source.status),
                        latitude: parseCoordinate(
                            source.latitude ?? source.lat
                            ?? location.latitude ?? location.lat
                        ),
                        longitude: parseCoordinate(
                            source.longitude ?? source.lng ?? source.lon
                            ?? location.longitude ?? location.lng ?? location.lon
                        ),
                        routeId: routeId,
                        routeName: String(
                            source.routeName ?? routes[routeId] ?? 'Unassigned'
                        ),
                        driverId: String(source.driverId ?? ''),
                        driverName: String(
                            source.driverName ?? source.driverEmail ?? 'Not assigned'
                        ),
                        isTracking: Boolean(source.isTracking),
                        lastUpdated: String(
                            source.lastUpdated ?? source.updatedAt ?? ''
                        ),
                    };
                });

                return result;
            }

            function normaliseBusStops(raw) {
                const result = {};

                Object.entries(raw || {}).forEach(function ([id, source]) {
                    if (!source || typeof source !== 'object') return;

                    const latitude = parseCoordinate(source.latitude ?? source.lat);
                    const longitude = parseCoordinate(
                        source.longitude ?? source.lng ?? source.lon
                    );

                    if (latitude === null || longitude === null) return;

                    result[id] = {
                        id: String(source.id ?? id),
                        name: String(source.name ?? id),
                        routeId: String(source.routeId ?? ''),
                        routeName: String(source.routeName ?? ''),
                        order: Number(source.order ?? source.sequence ?? 0),
                        latitude: latitude,
                        longitude: longitude,
                    };
                });

                return result;
            }

            function hasCoordinates(bus) {
                return bus.latitude !== null
                    && bus.longitude !== null
                    && bus.latitude >= -90
                    && bus.latitude <= 90
                    && bus.longitude >= -180
                    && bus.longitude <= 180;
            }

            function statusColour(status) {
                if (status === 'Active') return '#22c55e';
                if (status === 'Delayed') return '#f59e0b';
                return '#94a3b8';
            }

            function formatTime(value) {
                if (!value) return 'No update time';

                const numericValue = Number(value);
                let date;

                if (Number.isFinite(numericValue) && numericValue > 0) {
                    date = new Date(numericValue < 100000000000
                        ? numericValue * 1000
                        : numericValue);
                } else {
                    date = new Date(value);
                }

                return Number.isNaN(date.getTime())
                    ? String(value)
                    : date.toLocaleString();
            }

            function filteredBuses() {
                const query = searchInput.value.trim().toLowerCase();

                return Object.values(buses).filter(function (bus) {
                    const searchable = [
                        bus.id,
                        bus.name,
                        bus.driverName,
                        bus.routeName,
                    ].join(' ').toLowerCase();

                    return (!query || searchable.includes(query))
                        && (!statusFilter.value || bus.status === statusFilter.value)
                        && (!routeFilter.value || bus.routeId === routeFilter.value);
                });
            }

            function markerIcon(bus) {
                return L.divIcon({
                    className: '',
                    html: '<div class="live-bus-icon" style="background:'
                        + statusColour(bus.status) + '">&#128652;</div>',
                    iconAnchor: [18, 18],
                    iconSize: [36, 36],
                    popupAnchor: [0, -21],
                });
            }

            function popupContent(bus) {
                return '<strong>' + escapeHtml(bus.name) + '</strong>'
                    + '<br>Bus ID: ' + escapeHtml(bus.id)
                    + '<br>Status: ' + escapeHtml(bus.status)
                    + '<br>Route: ' + escapeHtml(bus.routeName)
                    + '<br>Driver: ' + escapeHtml(bus.driverName)
                    + '<br>Tracking: ' + (bus.isTracking ? 'On' : 'Off')
                    + '<br>Updated: ' + escapeHtml(formatTime(bus.lastUpdated));
            }

            function updateSummary() {
                ['Active', 'Delayed', 'Offline'].forEach(function (status) {
                    const element = document.getElementById(
                        'summary-' + status.toLowerCase()
                    );
                    if (element) {
                        element.textContent = Object.values(buses).filter(
                            bus => bus.status === status
                        ).length;
                    }
                });
            }

            function stopsForRoute(routeId) {
                return Object.values(busStops)
                    .filter(stop => stop.routeId === routeId)
                    .sort(function (a, b) {
                        return a.order - b.order || a.name.localeCompare(b.name);
                    });
            }

            async function roadCoordinates(routeId, stops) {
                const cacheKey = stops.map(
                    stop => stop.id + ':' + stop.latitude + ',' + stop.longitude
                ).join('|');

                if (routeGeometryCache[routeId]?.key === cacheKey) {
                    return routeGeometryCache[routeId].points;
                }

                const coordinates = stops
                    .map(stop => stop.longitude + ',' + stop.latitude)
                    .join(';');
                const url = 'https://router.project-osrm.org/route/v1/driving/'
                    + coordinates
                    + '?overview=full&geometries=geojson&steps=false';
                const response = await fetch(url, { headers: { Accept: 'application/json' } });

                if (!response.ok) throw new Error('OSRM returned HTTP ' + response.status);

                const data = await response.json();
                if (!data.routes || !data.routes[0] || !data.routes[0].geometry) {
                    throw new Error('OSRM did not return a route');
                }

                const points = data.routes[0].geometry.coordinates.map(
                    coordinate => [coordinate[1], coordinate[0]]
                );

                routeGeometryCache[routeId] = { key: cacheKey, points: points };
                return points;
            }

            async function drawRoutes(visibleBuses) {
                const drawVersion = ++routeDrawVersion;
                routeLayer.clearLayers();

                const routeIds = routeFilter.value
                    ? [routeFilter.value]
                    : [...new Set(visibleBuses.map(bus => bus.routeId).filter(Boolean))];
                const allBounds = [];

                for (const routeId of routeIds) {
                    const stops = stopsForRoute(routeId);
                    if (stops.length < 2) continue;

                    let points;
                    try {
                        points = await roadCoordinates(routeId, stops);
                    } catch (error) {
                        points = stops.map(stop => [stop.latitude, stop.longitude]);
                        console.warn('Using direct route fallback for ' + routeId, error);
                    }

                    if (drawVersion !== routeDrawVersion) return;

                    const colour = routeFilter.value ? '#1e88e5' : '#7c3aed';
                    L.polyline(points, {
                        color: colour,
                        opacity: .9,
                        weight: 6,
                    }).bindTooltip(routes[routeId] ?? routeId).addTo(routeLayer);

                    stops.forEach(function (stop, index) {
                        const point = [stop.latitude, stop.longitude];
                        allBounds.push(point);
                        L.marker(point, {
                            icon: L.divIcon({
                                className: '',
                                html: '<div class="route-stop-icon"></div>',
                                iconAnchor: [8, 8],
                                iconSize: [16, 16],
                            }),
                        }).bindPopup(
                            '<strong>' + escapeHtml(stop.name) + '</strong>'
                            + '<br>Stop ' + (index + 1)
                            + '<br>Route: ' + escapeHtml(routes[routeId] ?? routeId)
                        ).addTo(routeLayer);
                    });
                }

                if (routeFilter.value && allBounds.length) {
                    map.fitBounds(allBounds, { padding: [40, 40], maxZoom: 16 });
                }
            }

            function render() {
                const visibleBuses = filteredBuses();
                const visibleIds = new Set(visibleBuses.map(bus => bus.id));
                const bounds = [];

                Object.entries(markers).forEach(function ([busId, marker]) {
                    if (!visibleIds.has(busId)) {
                        map.removeLayer(marker);
                        delete markers[busId];
                    }
                });

                visibleBuses.forEach(function (bus) {
                    if (!hasCoordinates(bus)) return;

                    const position = [bus.latitude, bus.longitude];
                    bounds.push(position);

                    if (!markers[bus.id]) {
                        markers[bus.id] = L.marker(position, {
                            icon: markerIcon(bus),
                        }).addTo(map);
                    } else {
                        markers[bus.id]
                            .setLatLng(position)
                            .setIcon(markerIcon(bus));
                    }

                    markers[bus.id].bindPopup(popupContent(bus));
                });

                busList.innerHTML = visibleBuses.length
                    ? visibleBuses.map(function (bus) {
                        return '<div class="bus-item" data-bus-id="'
                            + escapeHtml(bus.id) + '">'
                            + '<div class="bus-item-title"><strong>'
                            + escapeHtml(bus.name) + '</strong><span><span class="status-dot status-'
                            + bus.status.toLowerCase() + '"></span>'
                            + escapeHtml(bus.status) + '</span></div>'
                            + '<div class="live-muted">'
                            + escapeHtml(bus.routeName) + '</div>'
                            + '<div>Driver: ' + escapeHtml(bus.driverName) + '</div>'
                            + '<small class="live-muted">Updated: '
                            + escapeHtml(formatTime(bus.lastUpdated)) + '</small>'
                            + (!hasCoordinates(bus)
                                ? '<div style="color:#dc2626;margin-top:5px">Location unavailable</div>'
                                : '')
                            + '</div>';
                    }).join('')
                    : '<div class="live-muted">No buses match the selected filters.</div>';

                busList.querySelectorAll('.bus-item').forEach(function (item) {
                    item.addEventListener('click', function () {
                        const marker = markers[item.dataset.busId];
                        if (marker) {
                            map.setView(marker.getLatLng(), 16);
                            marker.openPopup();
                        }
                    });
                });

                visibleCount.textContent = visibleBuses.length
                    + (visibleBuses.length === 1 ? ' bus shown' : ' buses shown');

                if (!hasFittedBounds && bounds.length) {
                    map.fitBounds(bounds, { padding: [35, 35], maxZoom: 15 });
                    hasFittedBounds = true;
                }

                updateSummary();
                drawRoutes(visibleBuses);
            }

            async function refreshBuses() {
                try {
                    const response = await fetch(busesUrl, {
                        cache: 'no-store',
                        headers: { Accept: 'application/json' },
                    });

                    if (!response.ok) {
                        throw new Error('Firebase returned HTTP ' + response.status);
                    }

                    buses = normaliseCollection(await response.json());
                    render();
                    updateText.textContent = 'Live update: '
                        + new Date().toLocaleTimeString()
                        + ' (refreshes every 5 seconds)';
                    mapAlert.style.display = 'none';
                } catch (error) {
                    updateText.textContent = 'Showing the latest server data';
                    mapAlert.textContent = 'Live refresh is unavailable. The map will keep showing the latest loaded locations.';
                    mapAlert.style.display = 'block';
                    console.error(error);
                }
            }

            async function refreshBusStops() {
                try {
                    const response = await fetch(busStopsUrl, {
                        cache: 'no-store',
                        headers: { Accept: 'application/json' },
                    });

                    if (!response.ok) {
                        throw new Error('Firebase returned HTTP ' + response.status);
                    }

                    busStops = normaliseBusStops(await response.json());
                    render();
                } catch (error) {
                    console.error('Bus stops could not be refreshed.', error);
                }
            }

            render();
            refreshBuses();
            refreshBusStops();
            window.setInterval(refreshBuses, 5000);
            window.setInterval(refreshBusStops, 30000);

            window.setTimeout(function () {
                map.invalidateSize();
            }, 200);
        });
    </script>
@endsection
