@extends('layouts.admin')

@section('title', 'Edit Bus')

@section('content')
    <div class="toolbar">
        <div>
            <strong>Edit Bus: {{ $id }}</strong>

            <div class="muted">
                Update the bus, route and location information.
            </div>
        </div>

        <a
            class="btn secondary"
            href="{{ route('admin.buses.index') }}"
        >
            Back to Buses
        </a>
    </div>

    @if ($errors->any())
        <div class="alert error">
            <strong>Please correct the following errors:</strong>

            <ul style="margin: 8px 0 0 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('admin.buses.update', $id) }}"
        onsubmit="
            return confirm(
                'Save the changes for {{ $id }}?'
            );
        "
    >
        @csrf
        @method('PUT')

        @include('buses.form')

        <div
            class="actions"
            style="margin-top: 20px;"
        >
            <button
                class="btn"
                type="submit"
            >
                Save Changes
            </button>

            <a
                class="btn secondary"
                href="{{ route('admin.buses.index') }}"
            >
                Cancel
            </a>
        </div>
    </form>
@endsection