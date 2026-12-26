@extends('layouts.admin')
@section('title', 'Contact Messages')
@section('heading', 'Website Contact Messages')
@section('content')
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>Date</th><th>Name</th><th>Mobile / Email</th><th>Subject &amp; Message</th><th>Status</th><th>Update</th></tr></thead>
            <tbody>
            @forelse($messages as $m)
                <tr>
                    <td class="small text-nowrap">{{ local_time($m->created_at) }}</td>
                    <td class="small fw-medium">{{ $m->name }}</td>
                    <td class="small">{{ $m->mobile }}<div class="text-muted">{{ $m->email }}</div></td>
                    <td class="small"><strong>{{ $m->subject }}</strong><div class="text-muted">{{ $m->message }}</div></td>
                    <td><span class="badge bg-{{ $m->status==='NEW' ? 'primary' : 'secondary' }}">{{ $m->status }}</span></td>
                    <td>
                        <form method="POST" action="{{ route('admin.contacts.update', $m) }}" class="d-flex gap-1">
                            @csrf @method('PUT')
                            <select name="status" class="form-select form-select-sm" style="width:auto">
                                @foreach(['NEW','READ','RESPONDED','CLOSED'] as $s)<option value="{{ $s }}" @selected($m->status===$s)>{{ $s }}</option>@endforeach
                            </select>
                            <button class="btn btn-outline-primary btn-sm py-0">Save</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No contact messages yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $messages->links() }}</div>
@endsection
