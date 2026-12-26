@extends('layouts.admin')
@section('title', 'System Settings')
@section('heading', 'System Settings')
@section('content')
<ul class="nav nav-tabs mb-3">
    @foreach($groups as $k => $label)
        <li class="nav-item"><a class="nav-link {{ $group === $k ? 'active' : '' }}" href="{{ route('admin.settings.edit', $k) }}">{{ $label }}</a></li>
    @endforeach
</ul>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.settings.update', $group) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="row g-3">
                @foreach($definitions as $key => $def)
                    <div class="{{ in_array($def['type'], ['text','secret']) ? 'col-12' : 'col-md-6' }}">
                        @if($def['type'] === 'bool')
                            <div class="form-check mt-3">
                                <input class="form-check-input" type="checkbox" name="{{ $key }}" value="1" id="s_{{ $key }}" @checked((bool)($values[$key] ?? false))>
                                <label class="form-check-label" for="s_{{ $key }}">{{ $def['label'] }}</label>
                            </div>
                        @elseif($def['type'] === 'text')
                            <label class="form-label">{{ $def['label'] }}</label>
                            <textarea name="{{ $key }}" rows="3" class="form-control">{{ old($key, $values[$key] ?? '') }}</textarea>
                        @elseif($def['type'] === 'secret')
                            <label class="form-label">{{ $def['label'] }} <span class="text-muted small">(leave blank to keep existing)</span></label>
                            <input type="password" name="{{ $key }}" class="form-control" autocomplete="new-password">
                        @elseif($def['type'] === 'image')
                            <label class="form-label">{{ $def['label'] }}</label>
                            <input type="file" name="{{ $key }}" class="form-control" accept="image/*">
                            @if(!empty($values[$key]))
                                <div class="mt-2"><img src="{{ asset('storage/'.$values[$key]) }}" alt="" style="height:72px;border-radius:8px;object-fit:cover"></div>
                            @endif
                        @else
                            <label class="form-label">{{ $def['label'] }}</label>
                            <input type="{{ $def['type'] === 'int' ? 'number' : 'text' }}" name="{{ $key }}" value="{{ old($key, $values[$key] ?? '') }}" class="form-control">
                        @endif
                    </div>
                @endforeach
            </div>
            <button class="btn btn-primary mt-4">Save {{ $groups[$group] }}</button>
        </form>
    </div>
</div>
@endsection
