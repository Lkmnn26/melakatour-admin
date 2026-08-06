@extends('layouts.admin')

@section('title', 'Edit Bus Stop')

@section('content')
    <form class="form" method="POST" action="{{ route('admin.bus-stops.update', $id) }}">
        @csrf @method('PATCH')
        @include('bus_stops.form')
        <div class="actions" style="margin-top:18px"><button class="btn" type="submit">Update Bus Stop</button><a class="btn secondary" href="{{ route('admin.bus-stops.index') }}">Cancel</a></div>
    </form>
@endsection
