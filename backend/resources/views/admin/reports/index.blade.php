@extends('layouts.admin')
@section('title', 'Reports')
@section('heading', 'Reports & Analytics')
@section('content')
<div class="row g-3">
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm"><div class="list-group list-group-flush small">
            @foreach($reports as $k => $title)
                <a href="{{ route('admin.reports.index', $k) }}" class="list-group-item list-group-item-action {{ $report===$k ? 'active' : '' }}">{{ $title }}</a>
            @endforeach
        </div></div>
    </div>
    <div class="col-lg-9">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="mb-0 fw-semibold">{{ $reports[$report] }}</h6>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.reports.index', array_merge([$report], request()->query(), ['export' => 'csv'])) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export Excel/CSV</a>
                    <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print / PDF</button>
                </div>
            </div>
            <div class="card-body">
                <form class="row g-2 mb-3">
                    <div class="col-md-3"><input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm"></div>
                    <div class="col-md-3"><input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm"></div>
                    <div class="col-md-3"><select name="employee_id" class="form-select form-select-sm"><option value="">All Employees</option>@foreach($employees as $e)<option value="{{ $e->id }}" @selected(request('employee_id')==$e->id)>{{ $e->name }}</option>@endforeach</select></div>
                    <div class="col-md-3"><button class="btn btn-primary btn-sm w-100">Apply Filter</button></div>
                </form>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light"><tr>@foreach($columns as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                        <tbody>
                        @forelse($rows as $row)
                            <tr>@foreach($row as $cell)<td class="small">{{ $cell ?? '—' }}</td>@endforeach</tr>
                        @empty
                            <tr><td colspan="{{ count($columns) }}" class="text-center text-muted py-4">No records for the selected filters.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
