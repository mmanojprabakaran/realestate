@extends('layouts.admin')
@section('title', 'Login History')
@section('heading', 'Login History')
@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form class="row g-2 mb-3">
            <div class="col-md-4"><input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Email or mobile"></div>
            <div class="col-md-3">
                <select name="event" class="form-select form-select-sm">
                    <option value="">All Events</option>
                    @foreach(['LOGIN','LOGOUT','FAILED','LOCKED'] as $ev)<option value="{{ $ev }}" @selected(request('event') === $ev)>{{ $ev }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Filter</button></div>
        </form>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead class="table-light"><tr><th>Time</th><th>Identifier</th><th>User</th><th>Event</th><th>Channel</th><th>Reason</th><th>IP</th></tr></thead>
                <tbody>
                @forelse($logs as $l)
                    <tr>
                        <td class="small text-nowrap">{{ local_time($l->created_at) }}</td>
                        <td class="small">{{ $l->identifier }}</td>
                        <td class="small">{{ $l->user?->name ?? '—' }}</td>
                        <td><span class="badge bg-{{ $l->event === 'LOGIN' ? 'success' : ($l->event === 'LOGOUT' ? 'secondary' : 'danger') }}">{{ $l->event }}</span></td>
                        <td class="small">{{ $l->channel }}</td>
                        <td class="small text-muted">{{ $l->reason }}</td>
                        <td class="small text-muted">{{ $l->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No login logs.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </div>
</div>
@endsection
