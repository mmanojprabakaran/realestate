@extends('layouts.admin')
@section('title', $property->exists ? 'Edit property' : 'Add property')
@section('heading', $property->exists ? 'Edit property '.$property->property_code : 'Add property')
@section('content')
@include('properties._wizard', [
    'mode' => 'admin',
    'action' => $property->exists ? route('admin.properties.update', $property) : route('admin.properties.store'),
    'cancelUrl' => $property->exists ? route('admin.properties.show', $property) : route('admin.properties.index'),
    'canPublish' => auth()->user()->can('properties.approve') && auth()->user()->can('properties.publish'),
])
@endsection
