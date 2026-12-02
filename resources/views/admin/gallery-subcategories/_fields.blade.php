{{-- Shared fields of Add / Edit Gallery Sub Category. $subcategory = null on the Add page. --}}
@php
    $maxImages = \App\Models\GallerySubCategory::MAX_IMAGES;
    $sub = $subcategory;
    $selCategory = old('gallery_category_id', $sub->gallery_category_id ?? $presetCategory);
    $selParent = old('parent_id', $sub->parent_id ?? $presetParent);
    $hasEvents = $sub && $sub->children_count > 0;
@endphp

@if ($fromManager)
    <input type="hidden" name="from_manager" value="1">
@endif

<div class="gal-level-help">
    <i class="fas fa-sitemap"></i>
    <div>
        <strong>Gallery levels:</strong> Main Category (e.g. Events &amp; Fests) › Sub Category (e.g. 2026) › Event (e.g. Annual Fest).
        Photos (max {{ $maxImages }}) can go on any level. Leave <b>"Inside"</b> empty to make a top level sub category (a year / group,
        or a single event); choose one (e.g. 2026) to make this an <b>event inside it</b>.
    </div>
</div>

<div class="row" id="galSubForm">
    <div class="col-md-6 mb-4">
        <label class="form-label">Main Category <span>*</span></label>
        <select name="gallery_category_id" id="galSubCategory" class="form-control custom-input" required>
            <option value="">Select Category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected($selCategory == $category->id)>
                    {{ $category->title }}{{ $category->is_active ? '' : ' (inactive)' }}
                </option>
            @endforeach
        </select>
        @error('gallery_category_id')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>

    <div class="col-md-6 mb-4">
        <label class="form-label">Inside <small class="text-muted">(optional)</small></label>
        <select name="parent_id" id="galSubParent" class="form-control custom-input" @disabled($hasEvents)>
            <option value="">— None: top level (year / group or single event) —</option>
            @foreach ($parents as $parent)
                @continue($sub && $parent->id === $sub->id)
                <option value="{{ $parent->id }}" data-category="{{ $parent->gallery_category_id }}"
                    @selected($selParent == $parent->id)>
                    {{ $parent->title }}{{ $parent->heading && $parent->heading !== $parent->title ? ' — ' . $parent->heading : '' }}
                </option>
            @endforeach
        </select>
        @if ($hasEvents)
            <small class="text-muted d-block mt-1">It has {{ $sub->children_count }} {{ $sub->children_count === 1 ? 'event' : 'events' }} inside it, so it stays at the top level.</small>
        @else
            <small class="text-muted d-block mt-1">Choose e.g. "2026" to make this an event inside it.</small>
        @endif
        @error('parent_id')
            <small class="text-danger d-block">{{ $message }}</small>
        @enderror
    </div>

    <div class="col-md-6 mb-4">
        <label class="form-label">
            <span class="js-top-only">Name <small class="text-muted">(filter chip + URL)</small></span>
            <span class="js-event-only">Event Title</span>
            <span>*</span>
        </label>
        <input type="text" id="title" name="title" value="{{ old('title', $sub->title ?? '') }}"
            class="form-control custom-input" maxlength="255" required
            data-ph-top="e.g. 2026" data-ph-event="e.g. Annual Fest 2026" placeholder="e.g. 2026">
        <small class="text-muted d-block mt-1 js-top-only">Short name on the gallery filter chip and menu, e.g. 2026.</small>
        <small class="text-muted d-block mt-1 js-event-only">Shown as the event title above its photos.</small>
        @error('title')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>

    <div class="col-md-6 mb-4 js-top-only">
        <label class="form-label">Display Title <small class="text-muted">(optional)</small></label>
        <input type="text" name="heading" value="{{ old('heading', $sub->heading ?? '') }}"
            class="form-control custom-input" maxlength="255" placeholder="e.g. Events of 2026">
        <small class="text-muted d-block mt-1">Bigger title on the gallery page. Empty = the name is shown.</small>
        @error('heading')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>

    <div class="col-md-12 mb-4">
        <label class="form-label">Description <small class="text-muted">(optional)</small></label>
        <textarea name="description" rows="2" class="form-control custom-input"
            placeholder="One or two lines shown under the title on the gallery page">{{ old('description', $sub->description ?? '') }}</textarea>
        @error('description')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>

    <div class="col-md-4 mb-4">
        <label class="form-label">Event Date <small class="text-muted">(optional)</small></label>
        <input type="date" name="event_date" value="{{ old('event_date', optional($sub->event_date ?? null)->format('Y-m-d')) }}"
            class="form-control custom-input">
        <small class="text-muted d-block mt-1">Shown right of the title (e.g. 05 April 2026). Newest date comes first.</small>
        @error('event_date')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>

    <div class="col-md-4 mb-4">
        <label class="form-label">Display Order <small class="text-muted">(optional)</small></label>
        <input type="number" name="sort_order" min="0" max="9999" value="{{ old('sort_order', $sub->sort_order ?? 0) }}"
            class="form-control custom-input">
        <small class="text-muted d-block mt-1">0 = automatic (by date). 1, 2, 3 … = fixed position, shown first.</small>
        @error('sort_order')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>

    <div class="col-md-4 mb-4">
        <label class="form-label">Number before the title</label>
        <div class="gal-num-opt">
            <label class="gal-num-opt__check">
                <input type="checkbox" name="show_number" value="1" @checked(old('show_number', $sub->show_number ?? true))>
                Show
            </label>
            <input type="text" name="number_label" value="{{ old('number_label', $sub->number_label ?? '') }}"
                class="form-control custom-input gal-num-opt__input" maxlength="6" placeholder="Auto: 01, 02 …">
        </div>
        <small class="text-muted d-block mt-1">Empty = 01, 02 … · own text (max 6, e.g. A1) · untick = hidden.</small>
        @error('number_label')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>

    <div class="col-md-12 mb-4">
        <label class="status-box">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $sub->is_active ?? true))>
            <div>
                <strong>Active Status</strong>
                <p>Show it on the website gallery. Inactive = hidden (with its events), nothing is deleted.</p>
            </div>
        </label>
    </div>
</div>
