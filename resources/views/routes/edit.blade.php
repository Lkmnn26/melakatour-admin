@extends('layouts.admin')

@section('title', 'Edit Bus Route')

@section('content')
    <div class="page-heading">
        <div>
            <h2>Edit Bus Route</h2>

            <p class="muted">
                Update the route information and rearrange its
                bus-stop sequence.
            </p>
        </div>

        <a
            class="btn ghost"
            href="{{ route('admin.routes.index') }}"
        >
            Back to Routes
        </a>
    </div>

    @include('routes._form', [
        'route' => $route,
        'routeId' => $routeId,
        'busStops' => $busStops,
        'selectedStopIds' => $selectedStopIds,
    ])
@endsection