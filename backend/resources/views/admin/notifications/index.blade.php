@extends('layouts.admin')
@section('title', 'Notifications')
@section('heading', 'Notifications')
@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Notification History</span>
        <form method="POST" action="{{ route('admin.notifications.read-all') }}">@csrf<button class="btn btn-outline-primary btn-sm">Mark All Read</button></form>
    </div>
    <div class="list-group list-group-flush">
        @forelse($notifications as $n)
            <div class="list-group-item d-flex justify-content-between align-items-start {{ $n->read_at ? '' : 'bg-light' }}">
                <div>
                    <div class="fw-semibold small">{{ $n->title }}</div>
                    <div class="small text-muted">{{ $n->body }}</div>
                    <div class="text-muted" style="font-size:.75rem">{{ local_time($n->created_at) }}</div>
                </div>
                @if(!$n->read_at)
                    <form method="POST" action="{{ route('admin.notifications.read', $n) }}">@csrf<button class="btn btn-link btn-sm p-0">Mark read</button></form>
                @endif
            </div>
        @empty
            <div class="list-group-item text-center text-muted py-4">No notifications.</div>
        @endforelse
    </div>
</div>
<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
