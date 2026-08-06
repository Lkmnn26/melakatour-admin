<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private FirebaseService $firebase)
    {
    }

    public function index(): View
    {
        $attractions = $this->firebase->list('attractions');
        $buses = $this->firebase->list('buses');
        $users = $this->firebase->list('users');
        $busStops = $this->firebase->list('busStops');
        $routes = $this->firebase->list('routes');
        $applications = $this->firebase->list('driverApplications');

        $drivers = array_filter(
            $users,
            fn ($user) => is_array($user)
                && strtolower((string) ($user['role'] ?? '')) === 'driver'
        );

        $applicationSummary = [
            'Pending' => $this->countByValue($applications, 'status', 'Pending'),
            'Approved' => $this->countByValue($applications, 'status', 'Approved'),
            'Rejected' => $this->countByValue($applications, 'status', 'Rejected'),
        ];

        $busSummary = [
            'Active' => $this->countByValue($buses, 'status', 'Active'),
            'Offline' => $this->countByValue($buses, 'status', 'Offline'),
            'Delayed' => $this->countByValue($buses, 'status', 'Delayed'),
        ];

        $mapBuses = [];

        foreach ($buses as $busId => $bus) {
            if (! is_array($bus)) {
                continue;
            }

            $location = is_array($bus['location'] ?? null)
                ? $bus['location']
                : [];

            $latitude = $bus['latitude']
                ?? $bus['lat']
                ?? $location['latitude']
                ?? $location['lat']
                ?? null;

            $longitude = $bus['longitude']
                ?? $bus['lng']
                ?? $bus['lon']
                ?? $location['longitude']
                ?? $location['lng']
                ?? $location['lon']
                ?? null;

            $routeId = (string) ($bus['routeId'] ?? '');
            $route = is_array($routes[$routeId] ?? null)
                ? $routes[$routeId]
                : [];

            $mapBuses[(string) $busId] = [
                'id' => (string) $busId,
                'name' => (string) ($bus['name'] ?? $busId),
                'status' => $this->normaliseStatus($bus['status'] ?? 'Offline'),
                'latitude' => is_numeric($latitude) ? (float) $latitude : null,
                'longitude' => is_numeric($longitude) ? (float) $longitude : null,
                'routeId' => $routeId,
                'routeName' => (string) (
                    $bus['routeName']
                    ?? $route['name']
                    ?? 'Unassigned'
                ),
                'driverId' => (string) ($bus['driverId'] ?? ''),
                'driverName' => (string) (
                    $bus['driverName']
                    ?? $bus['driverEmail']
                    ?? 'Not assigned'
                ),
                'isTracking' => (bool) ($bus['isTracking'] ?? false),
                'lastUpdated' => (string) (
                    $bus['lastUpdated']
                    ?? $bus['updatedAt']
                    ?? ''
                ),
            ];
        }

        $routeOptions = [];

        foreach ($routes as $routeId => $route) {
            if (! is_array($route)) {
                continue;
            }

            $routeOptions[(string) $routeId] = (string) (
                $route['name'] ?? $routeId
            );
        }

        // Some MelakaTour records store route information directly on buses
        // and bus stops instead of creating a separate /routes record.
        foreach ($buses as $bus) {
            if (! is_array($bus) || empty($bus['routeId'])) {
                continue;
            }

            $routeId = (string) $bus['routeId'];
            $routeOptions[$routeId] = (string) (
                $bus['routeName'] ?? $routeOptions[$routeId] ?? $routeId
            );
        }

        foreach ($busStops as $stop) {
            if (! is_array($stop) || empty($stop['routeId'])) {
                continue;
            }

            $routeId = (string) $stop['routeId'];
            $routeOptions[$routeId] = (string) (
                $stop['routeName'] ?? $routeOptions[$routeId] ?? $routeId
            );
        }

        $mapBusStops = [];

        foreach ($busStops as $stopId => $stop) {
            if (! is_array($stop)) {
                continue;
            }

            $latitude = $stop['latitude'] ?? $stop['lat'] ?? null;
            $longitude = $stop['longitude']
                ?? $stop['lng']
                ?? $stop['lon']
                ?? null;

            if (! is_numeric($latitude) || ! is_numeric($longitude)) {
                continue;
            }

            $mapBusStops[(string) $stopId] = [
                'id' => (string) $stopId,
                'name' => (string) ($stop['name'] ?? $stopId),
                'routeId' => (string) ($stop['routeId'] ?? ''),
                'routeName' => (string) ($stop['routeName'] ?? ''),
                'order' => (int) ($stop['order'] ?? $stop['sequence'] ?? 0),
                'latitude' => (float) $latitude,
                'longitude' => (float) $longitude,
            ];
        }

        asort($routeOptions, SORT_NATURAL | SORT_FLAG_CASE);

        return view('dashboard.index', [
            'counts' => [
                'attractions' => count($attractions),
                'buses' => count($buses),
                'users' => count($users),
                'drivers' => count($drivers),
                'busStops' => count($busStops),
                'routes' => count($routes),
                'applications' => count($applications),
            ],
            'applicationSummary' => $applicationSummary,
            'busSummary' => $busSummary,
            'mapBuses' => $mapBuses,
            'mapBusStops' => $mapBusStops,
            'routeOptions' => $routeOptions,
            'firebaseBusesUrl' => rtrim(
                (string) config(
                    'services.firebase.database_url',
                    'https://melakatour-2609s-default-rtdb.asia-southeast1.firebasedatabase.app'
                ),
                '/'
            ).'/buses.json',
            'firebaseBusStopsUrl' => rtrim(
                (string) config(
                    'services.firebase.database_url',
                    'https://melakatour-2609s-default-rtdb.asia-southeast1.firebasedatabase.app'
                ),
                '/'
            ).'/busStops.json',
        ]);
    }

    private function countByValue(array $items, string $key, string $value): int
    {
        return count(array_filter(
            $items,
            fn ($item) => is_array($item)
                && strcasecmp((string) ($item[$key] ?? ''), $value) === 0
        ));
    }

    private function normaliseStatus(mixed $status): string
    {
        return match (strtolower(trim((string) $status))) {
            'active', 'online' => 'Active',
            'delayed', 'delay' => 'Delayed',
            default => 'Offline',
        };
    }
}
