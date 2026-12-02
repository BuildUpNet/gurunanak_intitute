<?php
// app/Http/Controllers/PageController.php

namespace App\Http\Controllers;

use App\Support\PathPaginator;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use App\Models\GallerySubCategory;
use App\Models\HeroSlide;
use App\Models\ProgramCategory;
use Illuminate\Http\Request;
use App\Models\ProgramDetail;
use App\Models\Announcement;
use App\Models\AdmissionApplication;
use App\Models\AboutImage;
use App\Models\AwardSection;
use App\Models\SiteSetting;

class PageController extends Controller
{
    public function home()
    {
        $announcements = Announcement::where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->get();

        $slides = HeroSlide::where('status', 1)
            ->orderBy('sort_order')
            ->get();

        $courseCategories = CourseCategory::with(['courses' => function ($q) {
            $q->where('status', 1)->orderBy('title', 'asc');
        }])
            ->where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->get();

        $aboutMainImage = AboutImage::active()->where('position', 'main')->orderBy('sort_order')->first();
        $aboutAccentImage = AboutImage::active()->where('position', 'accent')->orderBy('sort_order')->first();

        return view('pages.home', compact('slides', 'announcements', 'courseCategories', 'aboutMainImage', 'aboutAccentImage'));
    }
    public function about()
    {
        $aboutMainImage = AboutImage::active()->where('position', 'main')->orderBy('sort_order')->first();
        $aboutAccentImage = AboutImage::active()->where('position', 'accent')->orderBy('sort_order')->first();

        return view('pages.about', compact('aboutMainImage', 'aboutAccentImage'));
    }

    public function awards()
    {
        // Only active sections that have at least one active image
        $sections = AwardSection::active()->ordered()
            ->with('activeAwards')
            ->whereHas('activeAwards')
            ->get();

        $pageTitle = AwardSection::pageTitle();
        $pageDescription = AwardSection::pageDescription();
        $pageEyebrow = AwardSection::pageEyebrow();

        return view('pages.awards', compact('sections', 'pageTitle', 'pageDescription', 'pageEyebrow'));
    }

    public function administration()
    {
        return view('pages.administration');
    }

    public function antiRagging()
    {
        return view('pages.anti-ragging');
    }
    public function director()
    {
        return view('pages.director');
    }
    public function vision()
    {
        return view('pages.vision');
    }
    public function infrastructure()
    {
        return view('pages.infrastructure');
    }
    public function rules()
    {
        return view('pages.rules');
    }
    public function academics()
    {
        $courseCategories = CourseCategory::where('status', 1)
            ->with(['programDetails' => fn($q) => $q->where('status', 1)->orderBy('sort_order')])
            ->orderBy('sort_order')->get();

        $programCategories = ProgramCategory::where('status', 1)
            ->with(['programLevels' => fn($q) => $q->whereHas('programDetail', fn($q2) => $q2->where('status', 1))->orderBy('sort_order')])
            ->orderBy('sort_order')->get();

        return view('pages.academics', compact('courseCategories', 'programCategories'));
    }

    public function admissions()
    {
        return view('pages.admissions');
    }
    public function admissionForm()
    {
        $courses = Course::where('status', 1)
            ->orderBy('title', 'asc')
            ->get();
        return view('pages.admission-form', compact('courses'));
    }
    public function results()
    {
        return view('pages.results');
    }
    public function achievers()
    {
        return view('pages.achievers');
    }
    public function testimonials()
    {
        return view('pages.testimonials');
    }
    public function alumni()
    {
        return view('pages.alumni');
    }
    public function placements()
    {
        return view('pages.placements');
    }
    public function gallery(Request $request)
    {
        // Route params read by name: /gallery/{category}[/{sub}][/page/{page}]
        $category = $request->route('category');
        $sub = $request->route('sub');
        $page = $request->route('page');
        $page = $page === null ? null : (int) $page;

        // Hidden on the website: inactive sub categories + events inside an inactive sub category
        $hiddenSubIds = $this->hiddenGallerySubIds();
        $visiblePhotos = function ($q) use ($hiddenSubIds) {
            $q->where('is_active', 1)->where(function ($q) use ($hiddenSubIds) {
                $q->whereNull('gallery_sub_category_id')
                    ->orWhereNotIn('gallery_sub_category_id', $hiddenSubIds ?: [0]);
            });
        };

        // Chips = top level sub categories (e.g. 2026); events are shown inside them
        $categories = GalleryCategory::where('is_active', 1)
            ->with([
                'subcategories' => fn($q) => $q->where('is_active', 1)->topLevel(),
                'subcategories.children' => fn($q) => $q->where('is_active', 1),
            ])
            ->withCount(['images' => $visiblePhotos])
            ->latest()
            ->get()
            ->each(fn($c) => $c->setRelation('subcategories', GallerySubCategory::sortTopLevel($c->subcategories)));

        // Old links (?category=ID&subcategory=ID&page=N) → 301 to the clean URL
        if ($request->hasAny(['category', 'subcategory', 'page'])) {
            $oldCat = $categories->firstWhere('id', (int) $request->query('category'))
                ?? ($category ? $categories->firstWhere('slug', $category) : null)
                ?? $categories->first();
            $oldSubId = (int) $request->query('subcategory');
            // An old event link goes to the page of its sub category
            $oldSubId = GallerySubCategory::whereKey($oldSubId)->value('parent_id') ?: $oldSubId;
            $oldSub = $oldCat ? $oldCat->subcategories->firstWhere('id', $oldSubId) : null;
            $oldSub ??= ($oldCat && $sub) ? $oldCat->subcategories->firstWhere('slug', $sub) : null;

            return redirect()->to($this->galleryUrl($oldCat, $oldSub, (int) $request->query('page', $page ?? 1)), 301);
        }

        // /gallery → first album (there is no "All" view)
        if (!$category) {
            return $categories->isNotEmpty()
                ? redirect()->to($this->galleryUrl($categories->first()))
                : view('pages.gallery', [
                    'categories' => $categories, 'activeCategory' => null, 'activeSub' => null,
                    'selectedCategory' => null, 'selectedSubCategory' => null,
                    'groupImages' => null, 'blocks' => null, 'totalPhotos' => 0,
                ]);
        }

        $activeCategory = $categories->first(fn($c) => strcasecmp($c->slug, $category) === 0);
        abort_unless($activeCategory, 404);
        $activeSub = $sub ? $activeCategory->subcategories->first(fn($s) => strcasecmp($s->slug, $sub) === 0) : null;
        abort_if($sub && !$activeSub, 404);

        // Same page must have one URL: lower-case slugs, no "/page/1"
        $pageInUrl = $page !== null;
        $page = max(1, (int) ($page ?? 1));
        if ($category !== $activeCategory->slug || ($activeSub && $sub !== $activeSub->slug) || ($pageInUrl && $page === 1)) {
            return redirect()->to($this->galleryUrl($activeCategory, $activeSub, $page), 301);
        }

        $selectedCategory = $activeCategory->id;
        $selectedSubCategory = $activeSub->id ?? null;
        $basePath = $this->galleryUrl($activeCategory, $activeSub);

        // Visible sub categories + events of this category, in tree order (sub category, then its events)
        $visibleSubs = GallerySubCategory::tree(
            GallerySubCategory::where('gallery_category_id', $activeCategory->id)
                ->whereNotIn('id', $hiddenSubIds ?: [0])
                ->get()
        );
        $parentIds = $visibleSubs->pluck('parent_id')->filter()->unique()->all();

        // A chip shows its own photos + the photos of its events
        $chipSubIds = $activeSub
            ? $visibleSubs->filter(fn($s) => $s->id === $activeSub->id || $s->parent_id === $activeSub->id)->pluck('id')->all()
            : null;

        $imagesQuery = GalleryImage::with(['category', 'subCategory'])
            ->where('gallery_category_id', $activeCategory->id)
            ->where($visiblePhotos)
            ->when($chipSubIds, fn($q) => $q->whereIn('gallery_sub_category_id', $chipSubIds))
            ->displayOrder();

        $view = compact('categories', 'activeCategory', 'activeSub', 'selectedCategory', 'selectedSubCategory');

        // Design 1 — group photos: plain equal-height photo grid
        if ($activeCategory->isGroupStyle()) {
            // A single sub category / event shows at most MAX_IMAGES photos (fits on one page)
            $single = $activeSub && count($chipSubIds) === 1;
            $total = (clone $imagesQuery)->count();
            $rows = $single
                ? $imagesQuery->take(GallerySubCategory::MAX_IMAGES)->get()
                : $imagesQuery->forPage($page, 12)->get();
            if ($single) {
                $total = min($total, GallerySubCategory::MAX_IMAGES);
            }
            $groupImages = new PathPaginator($rows, $total, 12, $page, ['path' => $basePath]);
            abort_if($page > max(1, $groupImages->lastPage()), 404);

            return view('pages.gallery', $view + [
                'groupImages' => $groupImages,
                'blocks' => null,
                'totalPhotos' => $groupImages->total(),
            ]);
        }

        // Design 2 — events: one block per sub category / event (max MAX_IMAGES photos each);
        // photos without a sub category form one block for the category (shown first).
        // Events of a sub category (e.g. 2026) come under its heading.
        $visibleIds = $visibleSubs->pluck('id')->all();
        $images = $imagesQuery->get()
            ->groupBy(fn($img) => in_array($img->gallery_sub_category_id, $visibleIds) ? $img->gallery_sub_category_id : 0);

        $allBlocks = collect();
        if ($images->has(0)) {
            $allBlocks->push((object) [
                'title' => $activeCategory->title,
                'desc' => $activeCategory->short_description,
                'date' => null,
                'showNo' => true,
                'noLabel' => null,
                'group' => null,
                'items' => $images->get(0)->values(),
            ]);
        }

        $subsById = $visibleSubs->keyBy('id');
        foreach ($visibleSubs as $s) {
            if (!$images->has($s->id)) {
                continue;
            }
            $isGroup = in_array($s->id, $parentIds);
            $groupSub = $s->isEvent() ? $subsById->get($s->parent_id) : ($isGroup ? $s : null);

            $allBlocks->push((object) [
                'title' => $s->displayTitle(),
                // The group heading already shows the description of a sub category with events
                'desc' => $isGroup ? null : $s->description,
                'date' => $s->event_date,
                // Number circle: sub category / event decides (show / hide, custom text)
                'showNo' => (bool) $s->show_number,
                'noLabel' => $s->number_label,
                'group' => $groupSub ? (object) [
                    'id' => $groupSub->id,
                    'title' => $groupSub->displayTitle(),
                    'desc' => $groupSub->description,
                ] : null,
                'items' => $images->get($s->id)->take(GallerySubCategory::MAX_IMAGES)->values(),
            ]);
        }
        $totalPhotos = $allBlocks->sum(fn($b) => $b->items->count());

        $perPage = 6;
        $blocks = new PathPaginator(
            $allBlocks->forPage($page, $perPage)->values(),
            $allBlocks->count(),
            $perPage,
            $page,
            ['path' => $basePath]
        );
        abort_if($page > max(1, $blocks->lastPage()), 404);

        return view('pages.gallery', $view + [
            'groupImages' => null,
            'blocks' => $blocks,
            'totalPhotos' => $totalPhotos,
        ]);
    }

    /** Sub category ids hidden on the website: inactive ones + events inside an inactive one. */
    private function hiddenGallerySubIds(): array
    {
        $inactive = GallerySubCategory::where('is_active', 0)->pluck('id')->all();
        if (!$inactive) {
            return [];
        }

        return array_values(array_unique(array_merge(
            $inactive,
            GallerySubCategory::whereIn('parent_id', $inactive)->pluck('id')->all()
        )));
    }

    /** Clean gallery URL: /gallery/{category}[/{sub}][/page/{n}] */
    private function galleryUrl($category, $sub = null, int $page = 1): string
    {
        if (!$category) {
            return route('gallery');
        }

        if ($page > 1) {
            return $sub
                ? route('gallery.sub.page', [$category->slug, $sub->slug, $page])
                : route('gallery.category.page', [$category->slug, $page]);
        }

        return $sub
            ? route('gallery.sub', [$category->slug, $sub->slug])
            : route('gallery.category', $category->slug);
    }

    public function galleryView(Request $request)
    {
        $selectedCategory = $request->get('category');
        $selectedSubCategory = $request->get('subcategory');
        $activeImageId = (int) $request->get('image', 0);

        $images = GalleryImage::with(['category', 'subCategory'])
            ->where('is_active', 1)
            ->when($selectedCategory, function ($q) use ($selectedCategory) {
                $q->where('gallery_category_id', $selectedCategory);
            })
            ->when($selectedSubCategory, function ($q) use ($selectedSubCategory) {
                $q->where('gallery_sub_category_id', $selectedSubCategory);
            })
            ->latest()
            ->get();

        $startIndex = $images->search(fn($img) => $img->id === $activeImageId) ?: 0;

        return view('pages.gallery-view', compact(
            'images',
            'startIndex',
            'selectedCategory',
            'selectedSubCategory'
        ));
    }

    public function news()
    {
        $newsItems = Announcement::where('status', 1)
            ->orderByRaw('date IS NULL, date DESC')
            ->orderBy('sort_order')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('pages.news', compact('newsItems'));
    }

    public function newsShow(Announcement $announcement)
    {
        abort_unless($announcement->status == 1, 404);

        $related = Announcement::where('status', 1)
            ->where('id', '!=', $announcement->id)
            ->orderByRaw('date IS NULL, date DESC')
            ->limit(3)
            ->get();

        return view('pages.news-show', ['news' => $announcement, 'related' => $related]);
    }
    public function media()
    {
        return view('pages.media');
    }
    public function contactPatiala()
    {
        $courseCategories = CourseCategory::with(['courses' => function ($q) {
            $q->where('status', 1)->orderBy('title', 'asc');
        }])
            ->where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->get();

        return view('pages.contact-patiala', compact('courseCategories'));
    }
    public function contactKarnal()
    {
        $courseCategories = CourseCategory::with(['courses' => function ($q) {
            $q->where('status', 1)->orderBy('title', 'asc');
        }])
            ->where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->get();

        return view('pages.contact-karnal', compact('courseCategories'));
    }
    public function privacy()
    {
        return view('pages.privacy');
    }
    public function terms()
    {
        return view('pages.terms');
    }
    public function disclaimer()
    {
        return view('pages.disclaimer');
    }
    public function portalLogin()
    {
        return view('pages.portal-login');
    }
    public function dashboard()
    {
        // Staff only get the numbers for sections their role can open
        $user = auth()->user();
        $canPrograms = $user->can('programs.manage');
        $canAnnouncements = $user->can('announcements.manage');
        $canForms = $user->can('forms.view');
        $canGallery = $user->can('gallery.manage');

        $totalCourses = $canPrograms ? Course::count() : null;
        $totalPrograms = $canPrograms ? ProgramDetail::count() : null;
        $totalAnnouncements = $canAnnouncements ? Announcement::count() : null;
        $totalAdmissions = $canForms ? AdmissionApplication::count() : null;
        $totalGalleryImages = $canGallery ? GalleryImage::count() : null;
        $totalGalleryCategories = $canGallery ? GalleryCategory::count() : null;

        $latestAnnouncements = $canAnnouncements ? Announcement::latest()->take(3)->get() : null;
        $latestAdmissions = $canForms ? AdmissionApplication::latest()->take(3)->get() : null;

        return view('admin.dashboard', compact(
            'totalCourses',
            'totalPrograms',
            'totalAnnouncements',
            'totalAdmissions',
            'totalGalleryImages',
            'totalGalleryCategories',
            'latestAnnouncements',
            'latestAdmissions'
        ));
    }
}
