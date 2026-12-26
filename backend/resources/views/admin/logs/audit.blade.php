@extends('layouts.admin')
@section('title', 'Audit Logs')
@section('heading', 'Audit Logs')
@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form class="row g-2 mb-3">
            <div class="col-md-3"><input type="text" name="action" value="{{ request('action') }}" class="form-control form-control-sm" placeholder="Action (e.g. property.)"></div>
            <div class="col-md-3"><input type="text" name="user" value="{{ request('user') }}" class="form-control form-control-sm" placeholder="User name or email"></div>
            <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm"></div>
            <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm"></div>
            <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Filter</button></div>
        </form>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead class="table-light"><tr><th>Time</th><th>User</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
                <tbody>
                @forelse($logs as $l)
                    <tr>
                        <td class="small text-nowrap">{{ local_time($l->created_at) }}</td>
                        <td class="small">{{ $l->user?->name ?? 'System' }}</td>
                        <td><code>{{ $l->action }}</code></td>
                        <td class="small">{{ $l->description }}</td>
                        <td class="small text-muted">{{ $l->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No audit entries found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </div>
</div>
@endsection
