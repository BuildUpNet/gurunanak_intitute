@extends('admin.layouts.admin')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/admin-gallery-subcategories-index.css') }}">
@endsection

@section('content')
    @php use Illuminate\Support\Str; @endphp

    <div class="page-title mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2>Gallery Sub Categories &amp; Events</h2>
                <p>Top level sub categories (e.g. 2026) with their events listed under them</p>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('admin.gallery-manager') }}" class="btn btn-outline-primary gsc-btn">
                    <i class="fas fa-sitemap"></i> Gallery Manager
                </a>
                <a href="{{ route('admin.gallery-subcategories.create') }}" class="btn gsc-add-btn">
                    <i class="fas fa-plus"></i> Add Sub Category / Event
                </a>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="panel-card mb-3 admin-filter-bar">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search name / display title...">
            </div>
            <div class="col-md-4">
                <select name="gallery_category_id" class="form-select">
                    <option value="">— All Categories —</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('gallery_category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill"><i class="fas fa-filter me-1"></i>Filter</button>
                <a href="{{ route('admin.gallery-subcategories.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Category</th>
                        <th class="sortable-th">
                            <a href="{{ request()->fullUrlWithQuery(['sort' => 'title', 'direction' => $sort === 'title' && $direction === 'asc' ? 'desc' : 'asc']) }}">
                                Title
                                @if ($sort === 'title')
                                    <i class="fas fa-sort-{{ $direction === 'asc' ? 'up' : 'down' }}"></i>
                                @else
                                    <i class="fas fa-sort text-muted"></i>
                                @endif
                            </a>
                        </th>
                        <th>Level</th>
                        <th>Photos</th>
                        <th class="sortable-th">
                            <a href="{{ request()->fullUrlWithQuery(['sort' => 'is_active', 'direction' => $sort === 'is_active' && $direction === 'asc' ? 'desc' : 'asc']) }}">
                                Status
                                @if ($sort === 'is_active')
                                    <i class="fas fa-sort-{{ $direction === 'asc' ? 'up' : 'down' }}"></i>
                                @else
                                    <i class="fas fa-sort text-muted"></i>
                                @endif
                            </a>
                        </th>
                        <th class="gsc-actions">Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($subcategories as $subcategory)
                        <tr>

                            <td>{{ $subcategory->category->title ?? '-' }}</td>

                            <td @class(['gsc-event' => $subcategory->isEvent()])>
                                @if ($subcategory->isEvent())
                                    <i class="fas fa-level-up-alt fa-rotate-90 gsc-event__arrow" aria-hidden="true"></i>
                                @endif
                                <strong>{{ $subcategory->title }}</strong><br>
                                <small class="text-muted">{{ Str::limit($subcategory->heading ?: $subcategory->description, 45) }}</small>
                            </td>

                            <td>
                                @if ($subcategory->isEvent())
                                    <span class="gsc-tag gsc-tag--event">Event in {{ $subcategory->parent->title ?? '?' }}</span>
                                @else
                                    <span class="gsc-tag">Top level</span>
                                    @if ($subcategory->children_count)
                                        <small class="text-muted d-block">{{ $subcategory->children_count }} {{ $subcategory->children_count === 1 ? 'event' : 'events' }}</small>
                                    @endif
                                @endif
                            </td>

                            <td>{{ $subcategory->images_count }} / {{ \App\Models\GallerySubCategory::MAX_IMAGES }}</td>


                            <td>
                                <span class="badge {{ $subcategory->is_active ? 'bg-success' : 'bg-danger' }}">
                                    {{ $subcategory->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>

                            <td>
                                <a href="{{ route('admin.gallery-images.group', [$subcategory->gallery_category_id, $subcategory->id]) }}"
                                    class="btn btn-primary btn-sm" title="Photos">
                                    <i class="fas fa-images"></i>
                                </a>

                                <a href="{{ route('admin.gallery-subcategories.edit', $subcategory->id) }}"
                                    class="btn btn-warning btn-sm" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>

                                <form action="{{ route('admin.gallery-subcategories.destroy', $subcategory->id) }}"
                                    method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')

                                    <button class="btn btn-danger btn-sm" onclick="return confirm('Delete Sub Category?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No Record Found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-center mt-3">
            {{ $subcategories->links() }}
        </div>
    </div>
@endsection
