@extends('layouts.admin')

@section('title', 'Edit Attraction')

@section('content')
    <div class="card">
        <div style="margin-bottom: 22px;">
            <h2 style="margin: 0 0 6px;">
                Edit Attraction
            </h2>

            <div class="muted">
                Attraction ID:
                <span class="code">{{ $id }}</span>
            </div>
        </div>

        @if ($errors->any())
            <div
                style="
                    margin-bottom: 20px;
                    padding: 14px 16px;
                    border: 1px solid #fecaca;
                    border-radius: 10px;
                    background: #fef2f2;
                    color: #991b1b;
                "
            >
                <strong>
                    Please correct the following information:
                </strong>

                <ul style="margin: 10px 0 0; padding-left: 20px;">
                    @foreach ($errors->all() as $error)
                        <li style="margin-bottom: 4px;">
                            {{ $error }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{
                route('admin.attractions.update', $id)
            }}"
        >
            @csrf
            @method('PATCH')

            @include('attractions.form', [
                'id' => $id,
                'attraction' => $attraction,
                'categories' => $categories,
                'statuses' => $statuses,
                'busStops' => $busStops,
            ])

            <div
                class="actions"
                style="
                    margin-top: 24px;
                    padding-top: 20px;
                    border-top: 1px solid #dbe5ee;
                "
            >
                <button class="btn" type="submit">
                    Update Attraction
                </button>

                <a
                    class="btn secondary"
                    href="{{ route('admin.attractions.index') }}"
                >
                    Cancel
                </a>
            </div>
        </form>
    </div>
@endsection