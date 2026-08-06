@extends('layouts.admin')

@section('title', 'Application Details')

@section('content')
    <style>
        .application-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 20px;
        }

        .application-header h2 {
            margin: 0 0 6px;
            color: #12324a;
        }

        .application-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(320px, 0.65fr);
            gap: 20px;
            align-items: start;
        }

        .application-column {
            display: grid;
            gap: 20px;
        }

        .detail-card {
            padding: 22px;
            border: 1px solid #dbe5ee;
            border-radius: 12px;
            background: #ffffff;
        }

        .detail-card h3 {
            margin: 0 0 18px;
            color: #12324a;
        }

        .detail-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .detail-item {
            min-width: 0;
        }

        .detail-item.full {
            grid-column: 1 / -1;
        }

        .detail-label {
            display: block;
            margin-bottom: 5px;
            color: #64748b;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        .detail-value {
            color: #12324a;
            line-height: 1.55;
            overflow-wrap: anywhere;
        }

        .reason-box {
            margin: 0;
            padding: 14px;
            border: 1px solid #dbe5ee;
            border-radius: 9px;
            background: #f8fafc;
            color: #334155;
            line-height: 1.65;
            white-space: pre-wrap;
        }

        .review-form {
            padding-top: 18px;
            border-top: 1px solid #dbe5ee;
        }

        .review-form:first-of-type {
            padding-top: 0;
            border-top: 0;
        }

        .review-form + .review-form {
            margin-top: 22px;
        }

        .review-form label {
            display: block;
            margin-bottom: 7px;
            color: #12324a;
            font-size: 13px;
            font-weight: 700;
        }

        .review-form select,
        .review-form textarea {
            width: 100%;
        }

        .review-form textarea {
            min-height: 105px;
            resize: vertical;
        }

        .review-field {
            margin-bottom: 15px;
        }

        .field-help {
            display: block;
            margin-top: 6px;
            color: #64748b;
            font-size: 12px;
            line-height: 1.5;
        }

        .field-error {
            display: block;
            margin-top: 6px;
            color: #dc2626;
            font-size: 12px;
            font-weight: 600;
        }

        .bus-information {
            display: none;
            margin-top: 9px;
            padding: 10px 12px;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            background: #eff6ff;
            color: #1e40af;
            font-size: 12px;
            line-height: 1.5;
        }

        .unavailable-bus-message {
            color: #b45309;
        }

        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 16px;
        }

        .reviewed-box {
            padding: 16px;
            border: 1px solid #dbe5ee;
            border-radius: 10px;
            background: #f8fafc;
        }

        .reviewed-box.approved {
            border-color: #bbf7d0;
            background: #f0fdf4;
        }

        .reviewed-box.rejected {
            border-color: #fecaca;
            background: #fef2f2;
        }

        .reviewed-box h4 {
            margin: 0 0 8px;
            color: #12324a;
        }

        .reviewed-box p {
            margin: 5px 0;
            line-height: 1.55;
        }

        .warning-box {
            margin-bottom: 18px;
            padding: 13px 15px;
            border: 1px solid #fde68a;
            border-radius: 9px;
            background: #fffbeb;
            color: #92400e;
            font-size: 13px;
            line-height: 1.55;
        }

        .error-summary {
            margin-bottom: 20px;
            padding: 14px 16px;
            border: 1px solid #fecaca;
            border-radius: 10px;
            background: #fef2f2;
            color: #991b1b;
        }

        .error-summary ul {
            margin: 9px 0 0;
            padding-left: 20px;
        }

        @media (max-width: 920px) {
            .application-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .detail-list {
                grid-template-columns: 1fr;
            }

            .detail-item.full {
                grid-column: auto;
            }

            .application-header {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>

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
            (string) ($application['assignedBusId'] ?? '')
        );

        $adminNote = trim(
            (string) ($application['adminNote'] ?? '')
        );

        $rejectionReason = trim(
            (string) ($application['rejectionReason'] ?? '')
        );
    @endphp

    <div class="application-header">
        <div>
            <h2>Driver Application Details</h2>

            <div class="muted">
                Application ID:
                <span class="code">{{ $id }}</span>
            </div>
        </div>

        <a
            class="btn secondary"
            href="{{ route('admin.applications.index') }}"
        >
            Back to Applications
        </a>
    </div>

    @if ($errors->any())
        <div class="error-summary">
            <strong>
                Please correct the following information:
            </strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="application-layout">
        <div class="application-column">
            <div class="detail-card">
                <h3>Applicant Information</h3>

                <div class="detail-list">
                    <div class="detail-item">
                        <span class="detail-label">
                            Full Name
                        </span>

                        <div class="detail-value">
                            <strong>{{ $applicantName }}</strong>
                        </div>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">
                            Application Status
                        </span>

                        <div class="detail-value">
                            <span class="badge {{ strtolower($status) }}">
                                {{ $status }}
                            </span>
                        </div>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">
                            Email Address
                        </span>

                        <div class="detail-value">
                            {{ $application['email'] ?? '-' }}
                        </div>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">
                            Phone Number
                        </span>

                        <div class="detail-value">
                            {{ $application['phone'] ?? '-' }}
                        </div>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">
                            User ID
                        </span>

                        <div class="detail-value">
                            @if (! empty($application['userId']))
                                <span class="code">
                                    {{ $application['userId'] }}
                                </span>
                            @else
                                <span class="muted">
                                    Not connected
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">
                            Driving Licence Number
                        </span>

                        <div class="detail-value">
                            <strong>
                                {{ $application['licenseNumber'] ?? '-' }}
                            </strong>
                        </div>
                    </div>

                    <div class="detail-item full">
                        <span class="detail-label">
                            Address
                        </span>

                        <div class="detail-value">
                            {{ $application['address'] ?? '-' }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="detail-card">
                <h3>Application Reason</h3>

                <p class="reason-box">{{
                    $application['reason']
                    ?? 'No application reason was provided.'
                }}</p>
            </div>

            <div class="detail-card">
                <h3>Application Timeline</h3>

                <div class="detail-list">
                    <div class="detail-item">
                        <span class="detail-label">
                            Applied At
                        </span>

                        <div class="detail-value">
                            {{ $application['appliedAt'] ?? '-' }}
                        </div>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">
                            Reviewed At
                        </span>

                        <div class="detail-value">
                            {{ $application['reviewedAt'] ?? 'Not reviewed' }}
                        </div>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">
                            Reviewed By
                        </span>

                        <div class="detail-value">
                            {{ $application['reviewedBy'] ?? 'Not reviewed' }}
                        </div>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">
                            Assigned Bus
                        </span>

                        <div class="detail-value">
                            @if ($assignedBusId !== '')
                                <span class="code">
                                    {{ $assignedBusId }}
                                </span>
                            @else
                                <span class="muted">
                                    Not assigned
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="application-column">
            <div class="detail-card">
                <h3>Review Action</h3>

                @if ($status === 'Pending')
                    <div class="warning-box">
                        Approving this application will change the
                        applicant’s role to <strong>driver</strong> and
                        assign the selected bus to their account.
                    </div>

                    <form
                        class="review-form"
                        method="POST"
                        action="{{
                            route(
                                'admin.applications.approve',
                                $id
                            )
                        }}"
                        onsubmit="
                            return confirm(
                                'Approve this driver application?'
                            );
                        "
                    >
                        @csrf
                        @method('PATCH')

                        <div class="review-field">
                            <label for="assignedBusId">
                                Assign Bus
                                <span style="color: #dc2626;">*</span>
                            </label>

                            <select
                                id="assignedBusId"
                                name="assignedBusId"
                                required
                                aria-describedby="selectedBusInformation"
                            >
                                <option value="">
                                    Select an available bus
                                </option>

                                @foreach ($buses as $busId => $bus)
                                    @php
                                        $busIsAvailable = (bool) (
                                            $bus['_isAvailable'] ?? false
                                        );

                                        $busName = $bus['name']
                                            ?? $bus['busNumber']
                                            ?? 'Unnamed Bus';

                                        $busRoute = $bus['routeName']
                                            ?? $bus['routeId']
                                            ?? '';

                                        $driverName = trim(
                                            (string) (
                                                $bus['_driverName'] ?? ''
                                            )
                                        );
                                    @endphp

                                    <option
                                        value="{{ $busId }}"
                                        data-name="{{ $busName }}"
                                        data-route="{{ $busRoute }}"
                                        data-driver="{{ $driverName }}"
                                        data-available="{{
                                            $busIsAvailable ? '1' : '0'
                                        }}"
                                        @selected(
                                            old(
                                                'assignedBusId',
                                                $assignedBusId
                                            ) === (string) $busId
                                        )
                                        @disabled(! $busIsAvailable)
                                    >
                                        {{ $busId }} — {{ $busName }}

                                        @if ($busRoute !== '')
                                            — {{ $busRoute }}
                                        @endif

                                        @unless ($busIsAvailable)
                                            — Assigned to {{ $driverName }}
                                        @endunless
                                    </option>
                                @endforeach
                            </select>

                            <span class="field-help">
                                Buses assigned to another driver cannot
                                be selected.
                            </span>

                            <div
                                class="bus-information"
                                id="selectedBusInformation"
                            ></div>

                            @error('assignedBusId')
                                <span class="field-error">
                                    {{ $message }}
                                </span>
                            @enderror
                        </div>

                        <div class="review-field">
                            <label for="approvalAdminNote">
                                Admin Note
                            </label>

                            <textarea
                                id="approvalAdminNote"
                                name="adminNote"
                                maxlength="1000"
                                placeholder="Optional internal note about this approval..."
                            >{{ old('adminNote') }}</textarea>

                            <span class="field-help">
                                This note is optional and will be stored
                                with the application.
                            </span>

                            @error('adminNote')
                                <span class="field-error">
                                    {{ $message }}
                                </span>
                            @enderror
                        </div>

                        <div class="action-buttons">
                            <button class="btn" type="submit">
                                Approve Application
                            </button>
                        </div>
                    </form>

                    <form
                        class="review-form"
                        method="POST"
                        action="{{
                            route(
                                'admin.applications.reject',
                                $id
                            )
                        }}"
                        onsubmit="
                            return confirm(
                                'Reject this driver application?'
                            );
                        "
                    >
                        @csrf
                        @method('PATCH')

                        <div class="review-field">
                            <label for="rejectionReason">
                                Rejection Reason
                                <span style="color: #dc2626;">*</span>
                            </label>

                            <textarea
                                id="rejectionReason"
                                name="rejectionReason"
                                minlength="5"
                                maxlength="1000"
                                placeholder="Explain why this application is rejected..."
                                required
                            >{{ old('rejectionReason') }}</textarea>

                            <span class="field-help">
                                Enter at least five characters. This
                                reason is saved in Firebase.
                            </span>

                            @error('rejectionReason')
                                <span class="field-error">
                                    {{ $message }}
                                </span>
                            @enderror
                        </div>

                        <div class="review-field">
                            <label for="rejectionAdminNote">
                                Admin Note
                            </label>

                            <textarea
                                id="rejectionAdminNote"
                                name="adminNote"
                                maxlength="1000"
                                placeholder="Optional internal note about this rejection..."
                            >{{ old('adminNote') }}</textarea>
                        </div>

                        <div class="action-buttons">
                            <button
                                class="btn danger"
                                type="submit"
                            >
                                Reject Application
                            </button>
                        </div>
                    </form>
                @else
                    <div
                        class="reviewed-box {{ strtolower($status) }}"
                    >
                        <h4>
                            Application {{ $status }}
                        </h4>

                        <p>
                            This application has already been reviewed
                            and cannot be processed again.
                        </p>

                        <p>
                            <strong>Reviewed at:</strong>
                            {{ $application['reviewedAt'] ?? '-' }}
                        </p>

                        <p>
                            <strong>Reviewed by:</strong>
                            {{ $application['reviewedBy'] ?? '-' }}
                        </p>

                        @if ($assignedBusId !== '')
                            <p>
                                <strong>Assigned bus:</strong>
                                <span class="code">
                                    {{ $assignedBusId }}
                                </span>
                            </p>
                        @endif
                    </div>

                    @if ($status === 'Rejected')
                        <div style="margin-top: 18px;">
                            <span class="detail-label">
                                Rejection Reason
                            </span>

                            <p class="reason-box">{{
                                $rejectionReason !== ''
                                    ? $rejectionReason
                                    : 'No rejection reason was recorded.'
                            }}</p>
                        </div>
                    @endif

                    @if ($adminNote !== '')
                        <div style="margin-top: 18px;">
                            <span class="detail-label">
                                Admin Note
                            </span>

                            <p class="reason-box">
                                {{ $adminNote }}
                            </p>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const busSelect = document.getElementById(
                'assignedBusId'
            );

            const busInformation = document.getElementById(
                'selectedBusInformation'
            );

            function updateBusInformation() {
                if (!busSelect || !busInformation) {
                    return;
                }

                const option =
                    busSelect.options[busSelect.selectedIndex];

                if (!option || option.value === '') {
                    busInformation.style.display = 'none';
                    busInformation.textContent = '';
                    return;
                }

                const name = option.dataset.name || 'Unnamed Bus';
                const route = option.dataset.route || '';
                const driver = option.dataset.driver || '';
                const available =
                    option.dataset.available === '1';

                const details = [
                    'Selected: ' + name,
                    'ID: ' + option.value
                ];

                if (route !== '') {
                    details.push('Route: ' + route);
                }

                if (driver !== '') {
                    details.push('Current driver: ' + driver);
                }

                details.push(
                    available
                        ? 'Status: Available'
                        : 'Status: Unavailable'
                );

                busInformation.textContent = details.join(' • ');
                busInformation.style.display = 'block';

                busInformation.classList.toggle(
                    'unavailable-bus-message',
                    !available
                );
            }

            if (busSelect) {
                busSelect.addEventListener(
                    'change',
                    updateBusInformation
                );

                updateBusInformation();
            }
        });
    </script>
@endsection