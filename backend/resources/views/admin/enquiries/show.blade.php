@extends('layouts.admin')
@section('title', $enquiry->enquiry_number)
@section('heading', 'CRM Enquiry: '.$enquiry->enquiry_number)
@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="badge bg-primary fs-6">{{ $enquiry->status->label() }}</span>
                        <span class="badge bg-secondary">{{ $enquiry->priority }}</span>
                        @if($enquiry->is_duplicate)<span class="badge bg-warning text-dark">Duplicate</span>@endif
                    </div>
                    <div class="d-flex gap-2">
                        <a href="tel:{{ $enquiry->buyer_mobile }}" class="btn btn-success btn-sm"><i class="bi bi-telephone me-1"></i>Call Buyer</a>
                        <a href="https://wa.me/91{{ preg_replace('/\D+/', '', $enquiry->buyer_mobile) }}" target="_blank" class="btn btn-outline-success btn-sm"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>
                    </div>
                </div>
                <div class="row g-2 small mt-2">
                    <div class="col-md-4"><strong>Buyer:</strong> {{ $enquiry->buyer_name }}</div>
                    <div class="col-md-4"><strong>Mobile:</strong> {{ $enquiry->buyer_mobile }}</div>
                    <div class="col-md-4"><strong>Email:</strong> {{ $enquiry->buyer_email ?: '—' }}</div>
                    <div class="col-md-4"><strong>Property:</strong> {{ $enquiry->property ? $enquiry->property->property_code.' — '.$enquiry->property->title : '—' }}</div>
                    <div class="col-md-4"><strong>Budget:</strong> {{ money($enquiry->budget) }}</div>
                    <div class="col-md-4"><strong>Assigned To:</strong> {{ $enquiry->assignee?->name ?? 'Unassigned' }}</div>
                </div>
                @if($enquiry->message)<div class="alert alert-light border small mt-3 mb-0"><strong>Buyer Message:</strong> {{ $enquiry->message }}</div>@endif
            </div>
        </div>

        {{-- Add CRM Activity --}}
        @can('enquiries.add_activity')
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Log Call / CRM Discussion</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.enquiries.activities.store', $enquiry) }}" class="row g-2">
                    @csrf
                    <div class="col-md-4"><label class="form-label small">Activity Type</label><select name="activity_type" class="form-select form-select-sm">@foreach(['CALL','WHATSAPP','SMS','EMAIL','MEETING','SITE_VISIT','OTHER'] as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label small">Call Outcome</label><select name="call_outcome" class="form-select form-select-sm"><option value="">—</option>@foreach(['INTERESTED','NOT_INTERESTED','NO_ANSWER','BUSY','CALL_BACK','FOLLOWUP_REQUIRED'] as $o)<option value="{{ $o }}">{{ $o }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label small">Discussed Budget</label><input type="number" name="discussed_budget" class="form-control form-control-sm"></div>
                    <div class="col-md-6"><label class="form-label small">Customer Feedback</label><textarea name="customer_feedback" rows="2" class="form-control form-control-sm"></textarea></div>
                    <div class="col-md-6"><label class="form-label small">Internal Remarks</label><textarea name="internal_remarks" rows="2" class="form-control form-control-sm"></textarea></div>
                    <div class="col-md-6"><label class="form-label small">Next Follow-up Date &amp; Time</label><input type="datetime-local" name="next_followup_at" class="form-control form-control-sm"></div>
                    <div class="col-md-6"><label class="form-label small">Next Follow-up Notes</label><input type="text" name="next_followup_notes" class="form-control form-control-sm"></div>
                    <div class="col-12"><button class="btn btn-primary btn-sm">Save Activity</button></div>
                </form>
            </div>
        </div>
        @endcan

        {{-- Chronological Timeline --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">CRM Activity Timeline</div>
            <div class="list-group list-group-flush">
                @forelse($enquiry->activities as $act)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between small">
                            <div><span class="badge bg-{{ $act->is_system ? 'secondary' : 'info text-dark' }}">{{ $act->activity_type }}</span> @if($act->call_outcome)<span class="badge bg-light text-dark border">{{ $act->call_outcome }}</span>@endif <strong>{{ $act->creator?->name ?? 'System' }}</strong></div>
                            <span class="text-muted">{{ local_time($act->activity_at) }}</span>
                        </div>
                        @if($act->customer_feedback)<div class="small mt-1"><strong>Feedback:</strong> {{ $act->customer_feedback }}</div>@endif
                        @if($act->internal_remarks)<div class="small text-muted mt-1">{{ $act->internal_remarks }}</div>@endif
                    </div>
                @empty
                    <div class="list-group-item text-muted small">No activity recorded yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @can('enquiries.assign')
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Assign Employee</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.enquiries.assign', $enquiry) }}">
                    @csrf
                    <select name="employee_id" class="form-select form-select-sm mb-2" required>
                        <option value="">Select employee</option>
                        @foreach($employees as $emp)<option value="{{ $emp->id }}" @selected($enquiry->assigned_to==$emp->id)>{{ $emp->name }}</option>@endforeach
                    </select>
                    <input type="text" name="remarks" class="form-control form-control-sm mb-2" placeholder="Assignment remarks">
                    <button class="btn btn-outline-primary btn-sm w-100">Assign / Reassign</button>
                </form>
            </div>
        </div>
        @endcan

        @if(!$enquiry->status->isTerminal())
            @can('enquiries.update_status')
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">Update Status</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.enquiries.status', $enquiry) }}">
                        @csrf
                        <select name="status" class="form-select form-select-sm mb-2">
                            @foreach($statuses->where('is_terminal', false) as $s)<option value="{{ $s->code }}" @selected($enquiry->status->value===$s->code)>{{ $s->label }}</option>@endforeach
                        </select>
                        <input type="text" name="remarks" class="form-control form-control-sm mb-2" placeholder="Remarks">
                        <button class="btn btn-primary btn-sm w-100">Update Status</button>
                    </form>
                </div>
            </div>
            @endcan

            @can('site_visits.manage')
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">Schedule Site Visit</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.site-visits.store', $enquiry) }}">
                        @csrf
                        <input type="datetime-local" name="scheduled_at" class="form-control form-control-sm mb-2" required>
                        <input type="text" name="meeting_location" class="form-control form-control-sm mb-2" placeholder="Meeting location">
                        <button class="btn btn-outline-info btn-sm w-100">Schedule Visit</button>
                    </form>
                </div>
            </div>
            @endcan

            @can('enquiries.close')
            <div class="d-grid gap-2">
                <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#wonModal">Mark WON (Close Deal)</button>
                <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#lostModal">Mark LOST</button>
            </div>
            @endcan
        @else
            @can('enquiries.reopen')
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Reopen Closed Enquiry</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.enquiries.reopen', $enquiry) }}">
                        @csrf
                        <input type="text" name="reason" class="form-control form-control-sm mb-2" placeholder="Reason for reopening" required>
                        <button class="btn btn-warning btn-sm w-100">Reopen Enquiry</button>
                    </form>
                </div>
            </div>
            @endcan
        @endif
    </div>
</div>

{{-- Won Modal --}}
<div class="modal fade" id="wonModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('admin.enquiries.won', $enquiry) }}" class="modal-content">
    @csrf
    <div class="modal-header"><h6 class="modal-title">Close Deal — Mark WON</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body row g-2">
        <div class="col-md-6"><label class="form-label small">Final Agreed Price *</label><input type="number" step="any" name="final_price" class="form-control form-control-sm" value="{{ $enquiry->property?->expected_price }}" required></div>
        <div class="col-md-6"><label class="form-label small">Closure Date *</label><input type="date" name="closure_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required></div>
        <div class="col-md-6"><label class="form-label small">Booking Amount</label><input type="number" step="any" name="booking_amount" class="form-control form-control-sm"></div>
        <div class="col-md-6"><label class="form-label small">Commission / Brokerage</label><input type="number" step="any" name="commission_amount" class="form-control form-control-sm"></div>
        <div class="col-12"><label class="form-label small">Payment Status</label><select name="payment_status" class="form-select form-select-sm">@foreach($paymentStatuses as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
        <div class="col-12"><label class="form-label small">Closure Remarks</label><textarea name="remarks" rows="2" class="form-control form-control-sm"></textarea></div>
    </div>
    <div class="modal-footer"><button class="btn btn-success btn-sm">Confirm WON</button></div>
</form></div></div>

{{-- Lost Modal --}}
<div class="modal fade" id="lostModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('admin.enquiries.lost', $enquiry) }}" class="modal-content">
    @csrf
    <div class="modal-header"><h6 class="modal-title">Close Enquiry — Mark LOST</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body row g-2">
        <div class="col-12"><label class="form-label small">Lost Reason *</label><select name="lost_reason_id" class="form-select form-select-sm" required>@foreach($lostReasons as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
        <div class="col-12"><label class="form-label small">Lost Date *</label><input type="date" name="closure_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required></div>
        <div class="col-12"><label class="form-label small">Final Discussion *</label><textarea name="final_discussion" rows="2" class="form-control form-control-sm" required></textarea></div>
        <div class="col-12"><label class="form-label small">Customer Feedback</label><textarea name="customer_feedback" rows="2" class="form-control form-control-sm"></textarea></div>
        <div class="col-12"><label class="form-label small">Competitor Details (optional)</label><input type="text" name="competitor_details" class="form-control form-control-sm"></div>
    </div>
    <div class="modal-footer"><button class="btn btn-danger btn-sm">Confirm LOST</button></div>
</form></div></div>
@endsection
