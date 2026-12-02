@extends('admin.layouts.admin')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/admin-gallery-manager.css') }}">
@endsection

@section('content')
    <div class="page-title mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2>Gallery Manager</h2>
                <p>The whole gallery in one place: Category › Sub Category › Event › Photos</p>
            </div>
            <a href="{{ route('admin.gallery-categories.create', ['from_manager' => 1]) }}" class="btn gm-btn gm-btn--primary">
                <i class="fas fa-plus"></i> Add Category
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="gm-steps">
        <div class="gm-step"><span>1</span><div><strong>Category</strong> e.g. Events &amp; Fests — a pill on the gallery page.</div></div>
        <div class="gm-step"><span>2</span><div><strong>Sub Category</strong> <em>(optional)</em> e.g. 2026 — a filter chip + menu link.</div></div>
        <div class="gm-step"><span>3</span><div><strong>Event</strong> <em>(optional)</em> e.g. Annual Fest — title, description, date + max {{ $maxImages }} photos.</div></div>
        <div class="gm-step"><span><i class="fas fa-images"></i></span><div><strong>Photos</strong> can be added on any level — even a category alone can go live.</div></div>
    </div>

    @forelse ($categories as $category)
        @php
            $subs = $subsByCategory->get($category->id, collect());
            $direct = (int) ($directCounts[$category->id] ?? 0);
        @endphp
        <section @class(['gm-cat', 'gm-off' => !$category->is_active])>
            <header class="gm-cat__head">
                <div class="gm-cat__info">
                    <h3>
                        <i class="fas fa-folder"></i> {{ $category->title }}
                        @include('admin.gallery-manager._toggle', ['type' => 'category', 'item' => $category])
                    </h3>
                    <small>
                        {{ $category->isGroupStyle() ? 'Group Photos Grid' : 'Events Layout' }}
                        · {{ $subs->where('parent_id', null)->count() }} sub categories
                        · {{ $subs->whereNotNull('parent_id')->count() }} events
                    </small>
                </div>
                <div class="gm-actions">
                    @if ($category->is_active && $category->slug)
                        <a href="{{ route('gallery.category', $category->slug) }}" target="_blank" rel="noopener" class="btn gm-btn" title="View on website">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                    @endif
                    <a href="{{ route('admin.gallery-categories.edit', [$category->id, 'from_manager' => 1]) }}" class="btn gm-btn" title="Edit category">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="{{ route('admin.gallery-images.group', [$category->id, 0]) }}" class="btn gm-btn" title="Photos directly in this category">
                        <i class="fas fa-images"></i> Photos ({{ $direct }})
                    </a>
                    <a href="{{ route('admin.gallery-subcategories.create', ['category' => $category->id, 'from_manager' => 1]) }}" class="btn gm-btn gm-btn--primary">
                        <i class="fas fa-plus"></i> Sub Category
                    </a>
                </div>
            </header>

            @if ($subs->isEmpty())
                <p class="gm-empty">No sub category yet. Add photos straight to this category, or add a sub category (e.g. 2026).</p>
            @else
                <ul class="gm-tree">
                    @foreach ($subs as $sub)
                        <li @class(['gm-row', 'gm-row--event' => $sub->isEvent(), 'gm-off' => !$sub->is_active])>
                            <div class="gm-row__info">
                                <i class="fas {{ $sub->isEvent() ? 'fa-calendar-day' : 'fa-folder-open' }}" aria-hidden="true"></i>
                                <div>
                                    <strong>{{ $sub->isEvent() ? $sub->displayTitle() : $sub->title }}</strong>
                                    @if (!$sub->isEvent() && $sub->heading && $sub->heading !== $sub->title)
                                        <span class="gm-muted">— {{ $sub->heading }}</span>
                                    @endif
                                    <div class="gm-meta">
                                        <span @class(['gm-count', 'gm-count--full' => $sub->images_count >= $maxImages])>
                                            {{ $sub->images_count }} / {{ $maxImages }} photos
                                        </span>
                                        @if ($sub->event_date)
                                            <span>{{ $sub->event_date->format('d M Y') }}</span>
                                        @endif
                                        @if ($sub->sort_order)
                                            <span>Order {{ $sub->sort_order }}</span>
                                        @endif
                                        @include('admin.gallery-manager._toggle', ['type' => 'sub', 'item' => $sub])
                                    </div>
                                </div>
                            </div>
                            <div class="gm-actions">
                                @if (!$sub->isEvent() && $sub->is_active && $category->is_active && $category->slug && $sub->slug)
                                    <a href="{{ route('gallery.sub', [$category->slug, $sub->slug]) }}" target="_blank" rel="noopener" class="btn gm-btn" title="View on website">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                @endif
                                <a href="{{ route('admin.gallery-subcategories.edit', [$sub->id, 'from_manager' => 1]) }}" class="btn gm-btn" title="Edit">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="{{ route('admin.gallery-images.group', [$category->id, $sub->id]) }}" class="btn gm-btn" title="Add / change photos">
                                    <i class="fas fa-images"></i> Photos
                                </a>
                                @unless ($sub->isEvent())
                                    <a href="{{ route('admin.gallery-subcategories.create', ['category' => $category->id, 'parent' => $sub->id, 'from_manager' => 1]) }}" class="btn gm-btn gm-btn--primary">
                                        <i class="fas fa-plus"></i> Event
                                    </a>
                                @endunless
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @empty
        <div class="gm-cat">
            <p class="gm-empty">No gallery category yet. Click "Add Category" to start.</p>
        </div>
    @endforelse
@endsection
