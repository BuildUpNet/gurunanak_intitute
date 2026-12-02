@extends('admin.layouts.admin')
@section('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/admin-gallery-subcategories-create.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/admin-gallery-subcategories-form.css') }}">
@endsection

@section('content')
<div class="page-title mb-4">
    <h2>Add Gallery Sub Category / Event</h2>
    <p>Add a year / group (e.g. 2026) or an event inside one (e.g. Annual Fest)</p>
</div>

<div class="panel-card subcategory-card">
    <form action="{{ route('admin.gallery-subcategories.store') }}" method="POST">
        @csrf

        <div class="form-section-title">
            <i class="fas fa-layer-group"></i>
            Sub Category / Event Information
        </div>

        @include('admin.gallery-subcategories._fields')

        <div class="form-actions">
            <button type="submit" class="btn save-btn">
                <i class="fas fa-save"></i> Save
            </button>

            <a href="{{ $fromManager ? route('admin.gallery-manager') : route('admin.gallery-subcategories.index') }}" class="btn back-btn">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </form>
</div>
@endsection

@section('scripts')
    <script src="{{ asset('js/admin/admin-gallery-subcategories-form.js') }}"></script>
@endsection
