<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class GallerySubCategory extends Model
{
    protected $fillable = [
        'gallery_category_id',
        'parent_id',
        'title',
        'slug',
        'heading',
        'show_number',
        'number_label',
        'description',
        'event_date',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'event_date' => 'date',
        'show_number' => 'boolean',
        'parent_id' => 'integer',
        'sort_order' => 'integer',
    ];

    // Max photos one sub category (event) can hold
    public const MAX_IMAGES = 8;

    // Slug words that would clash with gallery routes (/gallery/{cat}/page/2)
    private const RESERVED_SLUGS = ['page'];

    protected static function booted(): void
    {
        // Slug is made from the title automatically (unique inside its category)
        static::saving(function (GallerySubCategory $sub) {
            if (!$sub->slug || $sub->isDirty('title') || $sub->isDirty('gallery_category_id')) {
                $sub->slug = $sub->makeUniqueSlug();
            }
        });
    }

    public function makeUniqueSlug(): string
    {
        $base = Str::slug($this->title) ?: 'event';
        if (in_array($base, self::RESERVED_SLUGS, true)) {
            $base .= '-photos';
        }

        $slug = $base;
        $n = 2;
        while (static::where('gallery_category_id', $this->gallery_category_id)
            ->where('slug', $slug)
            ->when($this->exists, fn($q) => $q->where('id', '!=', $this->id))
            ->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }

    /** Give a slug to rows saved before slugs existed (old/live data). */
    public static function fillMissingSlugs($subs): void
    {
        foreach ($subs as $sub) {
            if (!$sub->slug) {
                $sub->save();
            }
        }
    }

    /** Title shown on the gallery page: Display Title, else the sub category name. */
    public function displayTitle(): string
    {
        return $this->heading ?: $this->title;
    }

    /** Top level of a category (a year / group, or a stand-alone event). */
    public function scopeTopLevel($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Display order: fixed Display Order (1, 2, 3 …) first, then 0 = automatic:
     * event date newest first, no date last, newest created first.
     */
    public function scopeOrdered($query)
    {
        return $query->orderByRaw('sort_order = 0')
            ->orderBy('sort_order')
            ->orderByRaw('event_date IS NULL')
            ->orderByDesc('event_date')
            ->orderByDesc('id');
    }

    /**
     * Date used for ordering: a sub category with events (e.g. "2026", no date of its own)
     * sorts by its newest event date. Set by tree() / sortTopLevel(); not a DB column.
     */
    public $orderDate = null;

    private function sortDate()
    {
        if ($this->orderDate) {
            return $this->orderDate;
        }
        if ($this->relationLoaded('children')) {
            return collect([$this->event_date])->merge($this->children->pluck('event_date'))->filter()->max();
        }

        return $this->event_date;
    }

    /** Same order as scopeOrdered() (with event dates of children), for loaded collections. */
    public static function compareOrder(self $a, self $b): int
    {
        $key = function (self $s) {
            $date = $s->sortDate();

            return [
                $s->sort_order ? 0 : 1,
                (int) $s->sort_order,
                $date ? 0 : 1,
                $date ? -$date->timestamp : 0,
                -$s->id,
            ];
        };

        return $key($a) <=> $key($b);
    }

    /** Sort top level sub categories (load "children" first so a year sorts by its events). */
    public static function sortTopLevel($subs)
    {
        return collect($subs)->sort([self::class, 'compareOrder'])->values();
    }

    /**
     * Flat tree list: each top level sub category followed by its events.
     * Events whose parent is not in the list come last.
     */
    public static function tree($subs)
    {
        $subs = collect($subs);

        // A sub category with events sorts by its newest event date (when it has no date itself)
        $childDates = $subs->filter(fn($s) => $s->parent_id)->groupBy('parent_id')
            ->map(fn($items) => $items->pluck('event_date')->filter()->max());
        foreach ($subs as $s) {
            if (!$s->parent_id) {
                $s->orderDate = collect([$s->event_date, $childDates->get($s->id)])->filter()->max();
            }
        }

        $sorted = $subs->sort([self::class, 'compareOrder'])->values();
        $ids = $sorted->pluck('id')->all();
        $children = $sorted->filter(fn($s) => $s->parent_id && in_array($s->parent_id, $ids))->groupBy('parent_id');

        $list = collect();
        foreach ($sorted as $sub) {
            if ($sub->parent_id && in_array($sub->parent_id, $ids)) {
                continue;
            }
            $list->push($sub);
            foreach ($children->get($sub->id, []) as $child) {
                $list->push($child);
            }
        }

        return $list;
    }

    /** True when this sub category is an event inside another sub category. */
    public function isEvent(): bool
    {
        return (bool) $this->parent_id;
    }

    /** Admin label: "2026 › Annual Fest" for an event, the title for a top level one. */
    public function pathLabel(): string
    {
        $own = $this->isEvent() ? $this->displayTitle() : $this->title;

        return $this->isEvent() && $this->parent ? $this->parent->title . ' › ' . $own : $own;
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function category()
    {
        return $this->belongsTo(GalleryCategory::class, 'gallery_category_id');
    }

    public function images()
    {
        return $this->hasMany(GalleryImage::class, 'gallery_sub_category_id');
    }
}
