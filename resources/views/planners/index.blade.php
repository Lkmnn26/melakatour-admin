@extends('layouts.admin')
@section('title', 'Trip Planner Overview')
@section('content')
<div class="toolbar"><form class="filter" method="GET"><input name="search" value="{{ $search }}" placeholder="Search destination, date or user"><button class="btn secondary">Search</button><a class="btn ghost" href="{{ route('admin.planners.index') }}">Reset</a></form><div class="muted">{{ count($planners) }} planned visit(s)</div></div>
<div class="table-wrap"><table><thead><tr><th>Destination</th><th>Date & Time</th><th>User Key</th><th>Notes / Status</th></tr></thead><tbody>
@forelse($planners as $item)<tr><td><strong>{{ $item['visit']??$item['name']??'-' }}</strong><br><span class="muted code">{{ $item['_id'] }}</span></td><td>{{ $item['date']??$item['visitDate']??'-' }} {{ $item['time']??$item['visitTime']??'' }}</td><td><span class="code">{{ $item['_userKey'] }}</span></td><td>{{ $item['note']??$item['status']??'-' }}</td></tr>@empty<tr><td colspan="4" class="empty">No planner records found.</td></tr>@endforelse
</tbody></table></div>
@endsection
