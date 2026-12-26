@extends('layouts.admin')
@section('title', 'Roles & Permissions')
@section('heading', 'Roles & Permissions')
@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Roles</span>
        <a href="{{ route('admin.roles.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New Role</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light"><tr><th>Role</th><th>Slug</th><th>Type</th><th>Users</th><th>Permissions</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @foreach($roles as $r)
                <tr>
                    <td class="fw-medium">{{ $r->name }}<div class="text-muted small">{{ $r->description }}</div></td>
                    <td><code>{{ $r->slug }}</code></td>
                    <td><span class="badge bg-{{ $r->is_staff ? 'primary' : 'secondary' }}">{{ $r->is_staff ? 'Staff' : 'Portal' }}</span></td>
                    <td>{{ $r->users_count }}</td>
                    <td>{{ $r->slug === 'super-admin' ? 'All' : $r->permissions_count }}</td>
                    <td class="text-end">
                        @if($r->slug !== 'super-admin')
                            <a href="{{ route('admin.roles.edit', $r) }}" class="btn btn-outline-primary btn-sm">Edit</a>
                        @endif
                        @if(!$r->is_system)
                            <form method="POST" action="{{ route('admin.roles.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Delete this role?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
