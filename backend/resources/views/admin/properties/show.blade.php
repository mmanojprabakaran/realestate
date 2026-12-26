@extends('layouts.admin')
@section('title', $property->property_code.' — '.$property->title)
@section('heading', 'Property Review: '.$property->property_code)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('admin.properties.index') }}" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left me-1"></i>All properties</a>
    <div class="d-flex gap-2">
        @if($property->isPubliclyVisible())
            <a href="{{ route('properties.show', $property->slug) }}" target="_blank" class="btn btn-ghost btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>View on website</a>
        @endif
        @can('properties.edit')
            <a href="{{ route('admin.properties.edit', $property) }}" class="btn btn-brand btn-sm"><i class="bi bi-pencil me-1"></i>Edit property</a>
        @endcan
    </div>
</div>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="badge bg-{{ $property->status->color() }}">{{ $property->status->label() }}</span>
                        <span class="badge bg-{{ $property->publication_status->color() }}">{{ $property->publication_status->label() }}</span>
                        <span class="badge bg-dark">{{ $property->availability_status->label() }}</span>
                    </div>
                    <h5 class="fw-bold text-primary mb-0">{{ money($property->expected_price) }}</h5>
                </div>
                <h4 class="fw-bold">{{ $property->title }}</h4>
                <div class="text-muted small mb-3">{{ $property->category?->name }} / {{ $property->type?->name }} &bull; {{ $property->displayLocation() }}</div>
                <p class="small" style="white-space:pre-line">{{ $property->description }}</p>

                @if($property->images->isNotEmpty())
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        @foreach($property->images as $img)
                            <a href="{{ $img->url() }}" target="_blank"><img src="{{ $img->url() }}" style="height:90px;width:130px;object-fit:cover" class="rounded border"></a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @can('properties.view_private')
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Private Seller Contact &amp; Documents</div>
            <div class="card-body">
                <div class="row g-2 small mb-3">
                    <div class="col-md-4"><strong>Seller Account:</strong> {{ $property->seller?->name }} ({{ $property->seller?->mobile }})</div>
                    <div class="col-md-4"><strong>Contact Person:</strong> {{ $property->contact?->contact_person ?? '—' }} ({{ $property->contact?->relationship ?? '' }})</div>
                    <div class="col-md-4"><strong>Contact Mobile:</strong> {{ $property->contact?->contact_mobile ?? '—' }}</div>
                </div>
                <h6 class="small fw-bold text-uppercase text-muted">Uploaded Documents</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Type</th><th>File</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody>
                        @forelse($property->documents as $doc)
                            <tr>
                                <td><span class="badge bg-secondary">{{ $doc->document_type }}</span></td>
                                <td class="small"><a href="{{ route('admin.properties.documents.download', $doc) }}">{{ $doc->original_name }}</a></td>
                                <td><span class="badge bg-{{ $doc->verification_status === 'VERIFIED' ? 'success' : ($doc->verification_status === 'PENDING' ? 'warning' : 'danger') }}">{{ $doc->verification_status }}</span></td>
                                <td>
                                    @can('properties.verify_documents')
                                        <form method="POST" action="{{ route('admin.properties.documents.verify', $doc) }}" class="d-flex gap-1">
                                            @csrf
                                            <select name="verification_status" class="form-select form-select-sm" style="width:auto">
                                                <option value="VERIFIED">Verify</option>
                                                <option value="QUESTIONABLE">Flag Questionable</option>
                                                <option value="REJECTED">Reject</option>
                                            </select>
                                            <button class="btn btn-outline-primary btn-sm py-0">Save</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted small">No private documents uploaded.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endcan

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Approval History</div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Time</th><th>Admin</th><th>Action</th><th>Remarks</th></tr></thead>
                <tbody>
                @forelse($property->approvals as $a)
                    <tr><td class="small">{{ local_time($a->created_at) }}</td><td class="small">{{ $a->actor?->name }}</td><td><code>{{ $a->action }}</code></td><td class="small">{{ $a->remarks ?: '—' }}</td></tr>
                @empty
                    <tr><td colspan="4" class="text-muted small text-center py-3">No approval actions yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="col-lg-4">
        @can('properties.approve')
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Approval &amp; Publishing Actions</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.properties.action', $property) }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">Action</label>
                        <select name="action" class="form-select form-select-sm" required>
                            <option value="APPROVE_PUBLISH">Approve &amp; Publish Immediately</option>
                            <option value="APPROVE">Approve Only (Unpublished)</option>
                            <option value="APPROVE_SCHEDULE">Approve &amp; Schedule Publication</option>
                            <option value="PUBLISH">Publish Now</option>
                            <option value="UNPUBLISH">Unpublish</option>
                            <option value="REQUEST_CHANGES">Request Changes</option>
                            <option value="REJECT">Reject (Reason Mandatory)</option>
                            <option value="SUSPEND">Suspend</option>
                            <option value="ARCHIVE">Archive</option>
                            <option value="MARK_SOLD">Mark Sold</option>
                            <option value="MARK_RENTED">Mark Rented</option>
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small">Schedule Publish Date (optional)</label><input type="datetime-local" name="publish_at" class="form-control form-control-sm"></div>
                    <div class="mb-3"><label class="form-label small">Remarks / Rejection Reason</label><textarea name="remarks" rows="3" class="form-control form-control-sm"></textarea></div>
                    <button class="btn btn-primary btn-sm w-100">Apply Action</button>
                </form>
                @can('properties.publish')
                <form method="POST" action="{{ route('admin.properties.featured', $property) }}" class="mt-2">
                    @csrf
                    <button class="btn btn-outline-warning btn-sm w-100">{{ $property->is_featured ? 'Remove Featured Badge' : 'Mark as Featured' }}</button>
                </form>
                @endcan
            </div>
        </div>
        @endcan
    </div>
</div>
@endsection
