@extends('layouts.admin')

@section('title', 'Add Bus')

@section('content')
    <div class="toolbar">
        <div>
            <strong>Add New Bus</strong>

            <div class="muted">
                Register a new bus and its initial route information.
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
        action="{{ route('admin.buses.store') }}"
        onsubmit="
            return confirm(
                'Add this bus to the system?'
            );
        "
    >
        @csrf

        @include('buses.form')

        <div
            class="actions"
            style="margin-top: 20px;"
        >
            <button
                class="btn"
                type="submit"
            >
                Add Bus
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