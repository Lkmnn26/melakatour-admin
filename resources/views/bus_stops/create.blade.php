@extends('layouts.admin')

@section('title', 'Add Bus Stop')

@section('content')
    <form class="form" method="POST" action="{{ route('admin.bus-stops.store') }}">
        @csrf
        @include('bus_stops.form', ['busStop' => []])
        <div class="actions" style="margin-top:18px"><button class="btn" type="submit">Save Bus Stop</button><a class="btn secondary" href="{{ route('admin.bus-stops.index') }}">Cancel</a></div>
    </form>
@endsection
