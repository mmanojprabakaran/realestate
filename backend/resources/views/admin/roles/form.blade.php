@extends('layouts.admin')
@section('title', $role->exists ? 'Edit Role' : 'New Role')
@section('heading', $role->exists ? 'Edit Role: '.$role->name : 'Create Role')
@section('content')
<form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}">
    @csrf @if($role->exists) @method('PUT') @endif
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body row g-3">
            <div class="col-md-5"><label class="form-label">Role Name *</label><input type="text" name="name" value="{{ old('name', $role->name) }}" class="form-control" @readonly($role->is_system) required></div>
            <div class="col-md-5"><label class="form-label">Description</label><input type="text" name="description" value="{{ old('description', $role->description) }}" class="form-control"></div>
            <div class="col-md-2 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="active" @checked(old('is_active', $role->is_active))><label class="form-check-label" for="active">Active</label></div></div>
        </div>
    </div>
    @if($role->is_staff)
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Permissions</div>
            <div class="card-body row g-3">
                @foreach($permissions as $module => $items)
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <div class="fw-semibold text-uppercase small text-primary mb-2">{{ str_replace('_', ' ', $module) }}</div>
                            @foreach($items as $p)
                                <div class="form-check small">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $p->id }}" id="p{{ $p->id }}" @checked(in_array($p->id, old('permissions', $assigned)))>
                                    <label class="form-check-label" for="p{{ $p->id }}">{{ $p->name }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    <button class="btn btn-primary">Save Role</button>
    <a href="{{ route('admin.roles.index') }}" class="btn btn-light">Cancel</a>
</form>
@endsection
