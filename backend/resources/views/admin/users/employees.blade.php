@extends('layouts.admin')
@section('title', 'Employees')
@section('heading', 'Employee Management')
@section('content')
@can('employees.manage')
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold">Add Sales / Admin Employee</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.employees.store') }}" class="row g-2">
            @csrf
            <div class="col-md-3"><input type="text" name="name" class="form-control form-control-sm" placeholder="Full Name *" required></div>
            <div class="col-md-2"><input type="tel" name="mobile" class="form-control form-control-sm" placeholder="10-digit Mobile *" required></div>
            <div class="col-md-3"><input type="email" name="email" class="form-control form-control-sm" placeholder="Email *" required></div>
            <div class="col-md-2"><input type="password" name="password" class="form-control form-control-sm" placeholder="Password *" required></div>
            <div class="col-md-2"><select name="role_id" class="form-select form-select-sm" required>@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><input type="text" name="designation" class="form-control form-control-sm" placeholder="Designation"></div>
            <div class="col-md-3"><input type="text" name="department" class="form-control form-control-sm" placeholder="Department"></div>
            <div class="col-md-3"><select name="manager_id" class="form-select form-select-sm"><option value="">Reporting Manager</option>@foreach($managers as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><button class="btn btn-primary btn-sm w-100">Create Employee</button></div>
        </form>
    </div>
</div>
@endcan
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>Code</th><th>Name</th><th>Role</th><th>Mobile / Email</th><th>Manager</th><th>Status</th></tr></thead>
            <tbody>
            @foreach($employees as $e)
                <tr>
                    <td><code>{{ $e->employeeProfile?->employee_code }}</code></td>
                    <td class="fw-medium">{{ $e->name }}<div class="small text-muted">{{ $e->employeeProfile?->designation }}</div></td>
                    <td>@foreach($e->roles as $r)<span class="badge bg-primary">{{ $r->name }}</span>@endforeach</td>
                    <td class="small">{{ $e->mobile }}<div class="text-muted">{{ $e->email }}</div></td>
                    <td class="small">{{ $e->employeeProfile?->manager?->name ?? '—' }}</td>
                    <td><span class="badge bg-{{ $e->status->color() }}">{{ $e->status->label() }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
