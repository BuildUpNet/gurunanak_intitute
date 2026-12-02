<?php

namespace App\Http\Controllers;

use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use App\Models\GallerySubCategory;
use Illuminate\Http\Request;

/**
 * Gallery Manager: the whole gallery as one tree
 * (Category › Sub Category › Event) with add / edit / photos / on-off buttons.
 */
class GalleryManagerController extends Controller
{
    public function index()
    {
        // Same order as the website album pills (newest category first)
        $categories = GalleryCategory::latest()->get();

        $subs = GallerySubCategory::withCount('images')->get();
        $subsByCategory = $subs->groupBy('gallery_category_id')
            ->map(fn($items) => GallerySubCategory::tree($items));

        // Photos directly on a category (no sub category, or its sub category was deleted)
        $subIds = $subs->pluck('id')->all();
        $directCounts = GalleryImage::where(function ($q) use ($subIds) {
            $q->whereNull('gallery_sub_category_id')->orWhereNotIn('gallery_sub_category_id', $subIds ?: [0]);
        })
            ->selectRaw('gallery_category_id, COUNT(*) as total')
            ->groupBy('gallery_category_id')
            ->pluck('total', 'gallery_category_id');

        return view('admin.gallery-manager.index', [
            'categories' => $categories,
            'subsByCategory' => $subsByCategory,
            'directCounts' => $directCounts,
            'maxImages' => GallerySubCategory::MAX_IMAGES,
        ]);
    }

    /** Quick show / hide on the website without opening the edit form. */
    public function toggle(Request $request, string $type, int $id)
    {
        $model = $type === 'category'
            ? GalleryCategory::findOrFail($id)
            : GallerySubCategory::findOrFail($id);

        $model->is_active = $model->is_active ? 0 : 1;
        $model->save();

        $name = $model instanceof GallerySubCategory ? $model->displayTitle() : $model->title;

        return redirect()->route('admin.gallery-manager')
            ->with('success', '"' . $name . '" is now ' . ($model->is_active ? 'shown on' : 'hidden from') . ' the website.');
    }
}
