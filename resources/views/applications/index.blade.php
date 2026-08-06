@extends('layouts.admin')

@section('title', 'Driver Applications')

@section('content')
    <style>
        .application-statistics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }

        .application-statistic {
            padding: 17px;
            border: 1px solid #dbe5ee;
            border-radius: 12px;
            background: #ffffff;
        }

        .application-statistic .label {
            color: #64748b;
            font-size: 13px;
        }

        .application-statistic .value {
            display: block;
            margin-top: 7px;
            color: #12324a;
            font-size: 26px;
            font-weight: 800;
        }

        .application-statistic.pending {
            border-left: 4px solid #f59e0b;
        }

        .application-statistic.approved {
            border-left: 4px solid #22c55e;
        }

        .application-statistic.rejected {
            border-left: 4px solid #ef4444;
        }

        .application-filter {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 12px;
            width: 100%;
        }

        .application-filter-field {
            min-width: 190px;
        }

        .application-filter-field.search {
            flex: 1;
            min-width: 260px;
        }

        .application-filter-field label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 700;
        }

        .application-filter-field input,
        .application-filter-field select {
            width: 100%;
        }

        .applicant-information {
            min-width: 220px;
        }

        .applicant-information .email {
            display: block;
            margin-top: 5px;
        }

        .application-id {
            display: block;
            margin-top: 5px;
            font-size: 12px;
        }

        .date-information {
            min-width: 145px;
            white-space: normal;
        }

        .review-information {
            min-width: 150px;
        }

        .empty-result {
            padding: 35px 20px;
            color: #64748b;
            text-align: center;
        }

        @media (max-width: 900px) {
            .application-statistics {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 560px) {
            .application-statistics {
                grid-template-columns: 1fr;
            }

            .application-filter-field,
            .application-filter-field.search {
                width: 100%;
                min-width: 0;
            }
        }
    </style>

    <div class="application-statistics">
        <div class="application-statistic">
            <span class="label">All Applications</span>

            <span class="value">
                {{ $statistics['All'] ?? 0 }}
            </span>
        </div>

        <div class="application-statistic pending">
            <span class="label">Pending Review</span>

            <span class="value">
                {{ $statistics['Pending'] ?? 0 }}
            </span>
        </div>

        <div class="application-statistic approved">
            <span class="label">Approved</span>

            <span class="value">
                {{ $statistics['Approved'] ?? 0 }}
            </span>
        </div>

        <div class="application-statistic rejected">
            <span class="label">Rejected</span>

            <span class="value">
                {{ $statistics['Rejected'] ?? 0 }}
            </span>
        </div>
    </div>

    <div class="toolbar">
        <form
            class="application-filter"
            method="GET"
            action="{{ route('admin.applications.index') }}"
        >
            <div class="application-filter-field search">
                <label for="search">
                    Search Application
                </label>

                <input
                    id="search"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Name, email, phone, licence, user ID or bus..."
                >
            </div>

            <div class="application-filter-field">
                <label for="status">
                    Application Status
                </label>

                <select id="status" name="status">
                    <option value="">All statuses</option>

                    @foreach ($statuses as $status)
                        <option
                            value="{{ $status }}"
                            @selected($selectedStatus === $status)
                        >
                            {{ $status }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button class="btn secondary" type="submit">
                Search
            </button>

            @if ($search !== '' || $selectedStatus !== '')
                <a
                    class="btn ghost"
                    href="{{ route('admin.applications.index') }}"
                >
                    Reset
                </a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Applicant</th>
                    <th>Phone</th>
                    <th>Licence</th>
                    <th>Status</th>
                    <th>Assigned Bus</th>
                    <th>Applied</th>
                    <th>Reviewed</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($applications as $id => $application)
                    @php
                        $status = ucfirst(strtolower(trim(
                            (string) ($application['status'] ?? 'Pending')
                        )));

                        if (! in_array(
                            $status,
                            ['Pending', 'Approved', 'Rejected'],
                            true
                        )) {
                            $status = 'Pending';
                        }

                        $applicantName = $application['username']
                            ?? $application['name']
                            ?? 'Unnamed Applicant';

                        $assignedBusId = trim(
                            (string) (
                                $application['assignedBusId'] ?? ''
                            )
                        );
                    @endphp

                    <tr>
                        <td class="applicant-information">
                            <strong>{{ $applicantName }}</strong>

                            <span class="email">
                                {{ $application['email'] ?? '-' }}
                            </span>

                            <span class="muted application-id">
                                Application:
                                <span class="code">{{ $id }}</span>
                            </span>

                            @if (! empty($application['userId']))
                                <span class="muted application-id">
                                    User:
                                    <span class="code">
                                        {{ $application['userId'] }}
                                    </span>
                                </span>
                            @endif
                        </td>

                        <td>
                            {{ $application['phone'] ?? '-' }}
                        </td>

                        <td>
                            <strong>
                                {{ $application['licenseNumber'] ?? '-' }}
                            </strong>
                        </td>

                        <td>
                            <span class="badge {{ strtolower($status) }}">
                                {{ $status }}
                            </span>
                        </td>

                        <td>
                            @if ($assignedBusId !== '')
                                <span class="code">
                                    {{ $assignedBusId }}
                                </span>
                            @else
                                <span class="muted">
                                    Not assigned
                                </span>
                            @endif
                        </td>

                        <td class="date-information">
                            {{ $application['appliedAt'] ?? '-' }}
                        </td>

                        <td class="review-information">
                            @if (! empty($application['reviewedAt']))
                                {{ $application['reviewedAt'] }}

                                @if (! empty($application['reviewedBy']))
                                    <div
                                        class="muted"
                                        style="margin-top: 5px;"
                                    >
                                        By:
                                        {{ $application['reviewedBy'] }}
                                    </div>
                                @endif
                            @else
                                <span class="muted">
                                    Not reviewed
                                </span>
                            @endif
                        </td>

                        <td>
                            <a
                                class="btn small secondary"
                                href="{{
                                    route(
                                        'admin.applications.show',
                                        $id
                                    )
                                }}"
                            >
                                {{ $status === 'Pending'
                                    ? 'Review'
                                    : 'View' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-result">
                            @if (
                                $search !== ''
                                || $selectedStatus !== ''
                            )
                                No driver applications match your search
                                or selected status.
                            @else
                                No driver applications have been submitted.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection