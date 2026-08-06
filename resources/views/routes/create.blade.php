@extends('layouts.admin')

@section('title', 'Add Bus Route')

@section('content')
    <div class="page-heading">
        <div>
            <h2>Add Bus Route</h2>

            <p class="muted">
                Create a route and arrange its bus stops according
                to the travelling sequence.
            </p>
        </div>

        <a
            class="btn ghost"
            href="{{ route('admin.routes.index') }}"
        >
            Back to Routes
        </a>
    </div>

    @include('routes.form', [
        'route' => [],
        'routeId' => '',
        'busStops' => $busStops,
        'selectedStopIds' => [],
    ])
@endsection