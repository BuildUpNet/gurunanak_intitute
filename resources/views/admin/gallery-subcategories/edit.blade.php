@extends('admin.layouts.admin')
@section('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/admin-gallery-subcategories-edit.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/admin-gallery-subcategories-form.css') }}">
@endsection

@section('content')
<div class="page-title mb-4">
    <h2>Update Gallery Sub Category / Event</h2>
    <p>Update the details below</p>
</div>

<div class="panel-card subcategory-card">
    <form action="{{ route('admin.gallery-subcategories.update', $subcategory->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="form-section-title">
            <i class="fas fa-layer-group"></i>
            Sub Category / Event Information
        </div>

        @include('admin.gallery-subcategories._fields')

        <div class="form-actions">
            <button type="submit" class="btn save-btn">
                <i class="fas fa-save"></i> Update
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
