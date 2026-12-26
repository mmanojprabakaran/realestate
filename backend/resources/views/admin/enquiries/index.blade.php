@extends('layouts.admin')
@section('title', 'CRM & Enquiries')
@section('heading', 'Enquiry Management (CRM)')
@section('content')
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form class="row g-2 align-items-end">
            <div class="col-md-3"><input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Enquiry #, buyer name/mobile…"></div>
            <div class="col-md-2"><select name="status" class="form-select form-select-sm"><option value="">All Statuses</option>@foreach($statuses as $s)<option value="{{ $s->code }}" @selected(request('status')===$s->code)>{{ $s->label }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="priority" class="form-select form-select-sm"><option value="">All Priorities</option>@foreach($priorities as $k=>$v)<option value="{{ $k }}" @selected(request('priority')===$k)>{{ $v }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="assigned_to" class="form-select form-select-sm"><option value="">All Employees</option>@foreach($employees as $e)<option value="{{ $e->id }}" @selected(request('assigned_to')==$e->id)>{{ $e->name }}</option>@endforeach</select></div>
            <div class="col-md-3 d-flex gap-1"><button class="btn btn-primary btn-sm flex-grow-1">Filter</button><a href="{{ route('admin.enquiries.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a></div>
        </form>
    </div>
</div>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>Enquiry #</th><th>Buyer</th><th>Property</th><th>Budget</th><th>Assigned To</th><th>Priority</th><th>Status</th><th>Next Follow-up</th><th></th></tr></thead>
            <tbody>
            @forelse($enquiries as $e)
                <tr>
                    <td><code>{{ $e->enquiry_number }}</code> @if($e->is_duplicate)<span class="badge bg-warning text-dark">Dup</span>@endif</td>
                    <td class="small fw-medium">{{ $e->buyer_name }}<div class="text-muted">{{ $e->buyer_mobile }}</div></td>
                    <td class="small">{{ $e->property ? $e->property->property_code.' — '.$e->property->title : '—' }}</td>
                    <td class="small">{{ short_money($e->budget) }}</td>
                    <td class="small">{{ $e->assignee?->name ?? 'Unassigned' }}</td>
                    <td><span class="badge bg-secondary">{{ $e->priority }}</span></td>
                    <td><span class="badge bg-primary">{{ $e->status->label() }}</span></td>
                    <td class="small {{ $e->next_followup_at?->isPast() ? 'text-danger fw-semibold' : 'text-muted' }}">{{ local_time($e->next_followup_at) }}</td>
                    <td class="text-end"><a href="{{ route('admin.enquiries.show', $e) }}" class="btn btn-outline-primary btn-sm py-0">Open CRM</a></td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">No enquiries found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $enquiries->links() }}</div>
@endsection
