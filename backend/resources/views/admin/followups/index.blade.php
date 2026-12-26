@extends('layouts.admin')
@section('title', 'Follow-ups')
@section('heading', 'Follow-up Management')
@section('content')
<ul class="nav nav-tabs mb-3">
    @foreach(['today'=>'Today ('.$counts['today'].')','overdue'=>'Overdue ('.$counts['overdue'].')','upcoming'=>'Upcoming ('.$counts['upcoming'].')','completed'=>'Completed ('.$counts['completed'].')','all'=>'All'] as $k=>$label)
        <li class="nav-item"><a class="nav-link {{ $tab===$k ? 'active' : '' }} {{ $k==='overdue' && $counts['overdue']>0 ? 'text-danger fw-semibold' : '' }}" href="{{ route('admin.followups.index', ['tab'=>$k]) }}">{{ $label }}</a></li>
    @endforeach
</ul>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>Scheduled</th><th>Enquiry</th><th>Buyer</th><th>Employee</th><th>Description</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($followups as $f)
                <tr>
                    <td class="small text-nowrap {{ $f->status->value==='PENDING' && $f->scheduled_at->isPast() ? 'text-danger fw-semibold' : '' }}">{{ local_time($f->scheduled_at) }}</td>
                    <td><a href="{{ route('admin.enquiries.show', $f->enquiry_id) }}"><code>{{ $f->enquiry?->enquiry_number }}</code></a></td>
                    <td class="small">{{ $f->enquiry?->buyer_name }}<div class="text-muted">{{ $f->enquiry?->buyer_mobile }}</div></td>
                    <td class="small">{{ $f->employee?->name }}</td>
                    <td class="small">{{ $f->description ?: '—' }}</td>
                    <td><span class="badge bg-{{ $f->status->value==='COMPLETED' ? 'success' : ($f->status->value==='PENDING' ? 'warning text-dark' : 'secondary') }}">{{ $f->status->value }}</span></td>
                    <td class="text-end text-nowrap">
                        @if($f->status->value === 'PENDING')
                            <button class="btn btn-success btn-sm py-0" onclick="openComplete({{ $f->id }})">Complete</button>
                            <button class="btn btn-outline-primary btn-sm py-0" onclick="openReschedule({{ $f->id }})">Reschedule</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No follow-ups in this view.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $followups->links() }}</div>

<div class="modal fade" id="completeModal" tabindex="-1"><div class="modal-dialog"><form method="POST" id="completeForm" class="modal-content">
    @csrf
    <div class="modal-header"><h6 class="modal-title">Complete Follow-up</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label small">Discussion Remarks *</label><textarea name="completion_remarks" rows="3" class="form-control form-control-sm" required></textarea></div>
        <div class="mb-2"><label class="form-label small">Schedule Next Follow-up (optional)</label><input type="datetime-local" name="next_scheduled_at" class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label small">Next Follow-up Notes</label><input type="text" name="next_description" class="form-control form-control-sm"></div>
    </div>
    <div class="modal-footer"><button class="btn btn-success btn-sm">Mark Completed</button></div>
</form></div></div>

<div class="modal fade" id="reschedModal" tabindex="-1"><div class="modal-dialog"><form method="POST" id="reschedForm" class="modal-content">
    @csrf
    <div class="modal-header"><h6 class="modal-title">Reschedule Follow-up</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label small">New Date &amp; Time *</label><input type="datetime-local" name="scheduled_at" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label small">Reason</label><input type="text" name="reason" class="form-control form-control-sm"></div>
    </div>
    <div class="modal-footer"><button class="btn btn-primary btn-sm">Reschedule</button></div>
</form></div></div>
@endsection
@push('scripts')
<script>
const cModal = new bootstrap.Modal(document.getElementById('completeModal'));
const rModal = new bootstrap.Modal(document.getElementById('reschedModal'));
function openComplete(id) { document.getElementById('completeForm').action = `{{ url('admin/followups') }}/${id}/complete`; cModal.show(); }
function openReschedule(id) { document.getElementById('reschedForm').action = `{{ url('admin/followups') }}/${id}/reschedule`; rModal.show(); }
</script>
@endpush
