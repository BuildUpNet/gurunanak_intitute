<?php

namespace App\Http\Controllers;

use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use App\Models\GallerySubCategory;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GallerySubCategoryController extends Controller
{
    public function index(Request $request)
    {
        $sort = in_array($request->get('sort'), ['title', 'is_active', 'created_at'], true)
            ? $request->get('sort')
            : null;
        $direction = $request->get('direction') === 'asc' ? 'asc' : 'desc';

        $query = GallerySubCategory::with(['category', 'parent'])
            ->withCount(['images', 'children'])
            ->when($request->filled('search'), fn($q) => $q->where(function ($q) use ($request) {
                $q->where('title', 'LIKE', '%' . $request->search . '%')
                    ->orWhere('heading', 'LIKE', '%' . $request->search . '%');
            }))
            ->when($request->filled('gallery_category_id'), fn($q) => $q->where('gallery_category_id', $request->gallery_category_id));

        $categories = GalleryCategory::orderBy('title')->get();

        if ($sort) {
            // A column was clicked: plain sorted list
            $subcategories = $query->orderBy($sort, $direction)->paginate(15)->withQueryString();
        } else {
            // Default: tree — category A–Z, each sub category followed by its events
            $catOrder = $categories->pluck('id')->flip();
            $rows = $query->get()
                ->groupBy('gallery_category_id')
                ->sortBy(fn($items, $catId) => $catOrder[$catId] ?? PHP_INT_MAX)
                ->flatMap(fn($items) => GallerySubCategory::tree($items))
                ->values();

            $page = max(1, $request->integer('page', 1));
            $subcategories = new LengthAwarePaginator(
                $rows->forPage($page, 15)->values(),
                $rows->count(),
                15,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        }

        return view('admin.gallery-subcategories.index', [
            'subcategories' => $subcategories,
            'categories' => $categories,
            'sort' => $sort ?? 'created_at',
            'direction' => $direction,
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.gallery-subcategories.create', $this->formData() + [
            'subcategory' => null,
            'presetCategory' => $request->integer('category') ?: null,
            'presetParent' => $request->integer('parent') ?: null,
            'fromManager' => $request->boolean('from_manager'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        GallerySubCategory::create($data);

        return $this->back($request, $data['parent_id'] ? 'Event created successfully.' : 'Gallery sub category created successfully.');
    }

    public function edit(Request $request, GallerySubCategory $gallery_subcategory)
    {
        return view('admin.gallery-subcategories.edit', $this->formData() + [
            'subcategory' => $gallery_subcategory->loadCount('children'),
            'presetCategory' => null,
            'presetParent' => null,
            'fromManager' => $request->boolean('from_manager'),
        ]);
    }

    public function update(Request $request, GallerySubCategory $gallery_subcategory)
    {
        $data = $this->validated($request, $gallery_subcategory);
        $oldCategory = (int) $gallery_subcategory->gallery_category_id;

        $gallery_subcategory->update($data);

        // Moved to another category: its events and all their photos move with it
        if ($oldCategory !== (int) $data['gallery_category_id']) {
            $childIds = $gallery_subcategory->children()->pluck('id');
            $gallery_subcategory->children()->get()->each(function ($child) use ($data) {
                $child->update(['gallery_category_id' => $data['gallery_category_id']]);
            });
            GalleryImage::whereIn('gallery_sub_category_id', $childIds->push($gallery_subcategory->id))
                ->update(['gallery_category_id' => $data['gallery_category_id']]);
        }

        return $this->back($request, $gallery_subcategory->parent_id ? 'Event updated successfully.' : 'Gallery sub category updated successfully.');
    }

    public function destroy(Request $request, GallerySubCategory $gallery_subcategory)
    {
        $events = $gallery_subcategory->children()->count();
        if ($events) {
            return back()->with('error', "\"{$gallery_subcategory->title}\" has {$events} "
                . ($events === 1 ? 'event' : 'events') . ' inside it. Delete or move those events first.');
        }

        $gallery_subcategory->delete();

        return back()->with('success', 'Gallery sub category deleted successfully.');
    }

    /** Categories + every top level sub category (the form's "Inside" dropdown is filtered by JS). */
    private function formData(): array
    {
        return [
            'categories' => GalleryCategory::orderByDesc('is_active')->latest()->get(),
            'parents' => GallerySubCategory::topLevel()->ordered()->get(),
        ];
    }

    private function validated(Request $request, ?GallerySubCategory $current = null): array
    {
        $data = $request->validate([
            'gallery_category_id' => 'required|exists:gallery_categories,id',
            'parent_id' => [
                'nullable',
                'integer',
                // Only a top level sub category of the same category can hold events (max 3 levels)
                Rule::exists('gallery_sub_categories', 'id')
                    ->where('gallery_category_id', $request->input('gallery_category_id'))
                    ->whereNull('parent_id'),
                Rule::notIn($current ? [$current->id] : []),
            ],
            'title' => 'required|string|max:255',
            'heading' => 'nullable|string|max:255',
            'show_number' => 'nullable|boolean',
            'number_label' => 'nullable|string|max:6',
            'description' => 'nullable|string|max:1000',
            'event_date' => 'nullable|date',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
        ], [
            'parent_id.exists' => 'Choose a sub category of the same main category (an event cannot hold other events).',
            'parent_id.not_in' => 'A sub category cannot be placed inside itself.',
        ], [
            'parent_id' => 'inside',
        ]);

        $data['parent_id'] = $data['parent_id'] ?? null;

        if ($current && $data['parent_id'] && $current->children()->exists()) {
            throw ValidationException::withMessages([
                'parent_id' => 'This sub category has events inside it, so it must stay at the top level.',
            ]);
        }

        // An event has one title only (the "Display Title" field is for top level sub categories)
        if ($data['parent_id']) {
            $data['heading'] = null;
        }

        $data['is_active'] = $request->has('is_active') ? 1 : 0;
        $data['show_number'] = $request->boolean('show_number');
        $data['number_label'] = trim((string) ($data['number_label'] ?? '')) ?: null;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function back(Request $request, string $message)
    {
        $route = $request->boolean('from_manager') ? 'admin.gallery-manager' : 'admin.gallery-subcategories.index';

        return redirect()->route($route)->with('success', $message);
    }
}
