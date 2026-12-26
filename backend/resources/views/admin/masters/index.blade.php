@extends('layouts.admin')
@section('title', 'Master Settings — '.$master['title'])
@section('heading', 'Master Settings')
@section('content')
<div class="row g-3">
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-2">
                @foreach($menu as $section => $items)
                    <div class="text-uppercase text-muted fw-semibold px-2 pt-2 pb-1" style="font-size:.7rem">{{ $section }}</div>
                    <div class="list-group list-group-flush mb-1">
                        @foreach($items as $k => $title)
                            <a href="{{ route('admin.masters.index', $k) }}" class="list-group-item list-group-item-action py-1 px-2 border-0 rounded small {{ $master['key'] === $k ? 'active' : '' }}">{{ $title }}</a>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-lg-9">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="mb-0 fw-semibold">{{ $master['title'] }}</h6>
                    @if(!empty($master['help']))<div class="text-muted small">{{ $master['help'] }}</div>@endif
                </div>
                <div class="d-flex gap-2">
                    @foreach($master['filters'] ?? [] as $fname => $fopts)
                        <form method="GET" class="d-inline">
                            <select name="{{ $fname }}" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">All</option>
                                @foreach($fopts as $v => $l)<option value="{{ $v }}" @selected(request($fname) === $v)>{{ $l }}</option>@endforeach
                            </select>
                        </form>
                    @endforeach
                    @if(empty($master['no_create']))
                        <button class="btn btn-primary btn-sm" onclick="openMasterModal()"><i class="bi bi-plus-lg me-1"></i>Add New</button>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="masterTable" class="table table-hover table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                @foreach($listFields as $f)<th>{{ $f['label'] }}</th>@endforeach
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($records as $r)
                            <tr>
                                @foreach($listFields as $f)
                                    <td>
                                        @if(isset($f['display']))
                                            {{ ($f['display'])($r) }}
                                        @elseif($f['type'] === 'bool')
                                            <span class="badge bg-{{ $r->{$f['name']} ? 'success' : 'secondary' }}">{{ $r->{$f['name']} ? 'Yes' : 'No' }}</span>
                                        @elseif(!empty($f['badge']))
                                            <span class="badge bg-{{ $r->{$f['name']} ?: 'secondary' }}">{{ $r->{$f['name']} }}</span>
                                        @else
                                            {{ \Illuminate\Support\Str::limit((string) $r->{$f['name']}, 70) }}
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-end text-nowrap">
                                    <button class="btn btn-outline-primary btn-sm py-0" onclick='openMasterModal(@json($r))'><i class="bi bi-pencil"></i></button>
                                    @if(empty($master['no_delete']))
                                        <button class="btn btn-outline-danger btn-sm py-0" onclick="deleteMaster({{ $r->getKey() }})"><i class="bi bi-trash"></i></button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="masterModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="masterForm">
            <div class="modal-header"><h6 class="modal-title" id="masterModalTitle">Add Record</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div id="masterErr" class="alert alert-danger d-none small"></div>
                <div class="row g-3">
                    @foreach($master['fields'] as $f)
                        <div class="{{ in_array($f['type'], ['textarea','html']) ? 'col-12' : 'col-md-6' }}">
                            @if($f['type'] === 'bool')
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" name="{{ $f['name'] }}" id="f_{{ $f['name'] }}" value="1" @checked($f['default'] ?? false)>
                                    <label class="form-check-label" for="f_{{ $f['name'] }}">{{ $f['label'] }}</label>
                                </div>
                            @elseif($f['type'] === 'select')
                                <label class="form-label small">{{ $f['label'] }} @if($f['required'] ?? false)*@endif</label>
                                <select name="{{ $f['name'] }}" id="f_{{ $f['name'] }}" class="form-select form-select-sm" @required($f['required'] ?? false)>
                                    <option value="">Select…</option>
                                    @foreach($options[$f['name']] ?? [] as $k => $v)
                                        @if(is_array($v))
                                            <option value="{{ $v['id'] }}" data-type="{{ $v['type'] }}">{{ $v['name'] }} ({{ $v['type'] }})</option>
                                        @else
                                            <option value="{{ $k }}">{{ $v }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            @elseif(in_array($f['type'], ['textarea','html']))
                                <label class="form-label small">{{ $f['label'] }} @if($f['required'] ?? false)*@endif</label>
                                <textarea name="{{ $f['name'] }}" id="f_{{ $f['name'] }}" rows="{{ $f['type'] === 'html' ? 8 : 3 }}" class="form-control form-control-sm"></textarea>
                            @else
                                <label class="form-label small">{{ $f['label'] }} @if($f['required'] ?? false)*@endif</label>
                                <input type="{{ $f['type'] === 'number' ? 'number' : 'text' }}" step="any" name="{{ $f['name'] }}" id="f_{{ $f['name'] }}" class="form-control form-control-sm" @required($f['required'] ?? false)>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-sm">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
const masterKey = @json($master['key']);
const fields = @json($master['fields']);
const csrf = document.querySelector('meta[name="csrf-token"]').content;
let editId = null;
const modal = new bootstrap.Modal(document.getElementById('masterModal'));
$(() => { $('#masterTable').DataTable({ pageLength: 25, order: [] }); });

function openMasterModal(record = null) {
    editId = record ? record.id : null;
    document.getElementById('masterModalTitle').textContent = (editId ? 'Edit ' : 'Add ') + @json($master['title']);
    document.getElementById('masterErr').classList.add('d-none');
    fields.forEach(f => {
        const el = document.getElementById('f_' + f.name);
        if (!el) return;
        el.disabled = Boolean(editId && f.readonly_on_edit);
        if (f.type === 'bool') el.checked = record ? Boolean(record[f.name]) : Boolean(f.default);
        else el.value = record && record[f.name] !== null && record[f.name] !== undefined ? record[f.name] : '';
    });
    modal.show();
}

document.getElementById('masterForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const body = {};
    fields.forEach(f => {
        const el = document.getElementById('f_' + f.name);
        if (!el || el.disabled) return;
        body[f.name] = f.type === 'bool' ? (el.checked ? 1 : 0) : el.value;
    });
    const url = editId ? `{{ url('admin/masters') }}/${masterKey}/${editId}` : `{{ url('admin/masters') }}/${masterKey}`;
    const res = await fetch(url, { method: editId ? 'PUT' : 'POST', headers: {'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'}, body: JSON.stringify(body) });
    const j = await res.json();
    if (j.success) return location.reload();
    const err = document.getElementById('masterErr');
    err.textContent = j.message + (j.errors ? ' ' + Object.values(j.errors).flat().join(' ') : '');
    err.classList.remove('d-none');
});

async function deleteMaster(id) {
    if (!confirm('Delete this record?')) return;
    const res = await fetch(`{{ url('admin/masters') }}/${masterKey}/${id}`, { method: 'DELETE', headers: {'X-CSRF-TOKEN':csrf,'Accept':'application/json'} });
    const j = await res.json();
    if (j.success) location.reload(); else alert(j.message);
}
</script>
@endpush
