<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Product extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    /**
     * Auto-generate a unique slug from the name when one isn't set (kept stable
     * afterwards so shared URLs don't break).
     */
    protected static function booted(): void
    {
        static::saving(function (self $product) {
            if (empty($product->slug) && ! empty($product->name)) {
                $product->slug = self::uniqueSlug($product->name, $product->getKey());
            }
        });

        // Old URLs keep working: a renamed product's old slug points to the new
        // URL, a deleted product's slug to its category (301, see routes/web.php).
        static::updated(function (self $product) {
            $old = $product->getOriginal('slug');
            if ($product->wasChanged('slug') && filled($old)) {
                ProductRedirect::remember($old, '/products/'.$product->slug);
            }
            // If this slug was once redirected elsewhere, the live product wins.
            ProductRedirect::where('old_slug', $product->slug)->delete();
        });

        static::created(function (self $product) {
            ProductRedirect::where('old_slug', $product->slug)->delete();
        });

        static::deleted(function (self $product) {
            if (filled($product->slug)) {
                ProductRedirect::remember($product->slug, $product->categoryUrl());
            }
        });
    }

    /** Listing page of the product's category, or the whole catalog. */
    public function categoryUrl(): string
    {
        $slug = $this->category()->value('slug');

        return $slug ? '/products?category='.$slug : '/products';
    }

    public static function uniqueSlug(string $name, $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'produkt';
        $slug = $base;
        $i = 2;
        while (self::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /**
     * Scope: products listed under a category, i.e. in it or in one of its
     * subcategories.
     */
    public function scopeInCategory(\Illuminate\Database\Eloquent\Builder $query, Category $category): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereIn('category_id', $category->familyIds());
    }

    /**
     * Scope: only products with positive price and stock.
     */
    public function scopeAvailable(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('price_per_day', '>', 0)->where('stock', '>', 0);
    }

    public function bundleItems(): BelongsToMany
    {
        // Products that compose this product as a bundle (child products with quantities)
        return $this->belongsToMany(Product::class, 'bundle_items', 'bundle_product_id', 'product_id')
            ->withPivot('amount');
    }

    /**
     * Sets (bundles) that contain this product.
     */
    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'bundle_items', 'product_id', 'bundle_product_id')
            ->withPivot('amount');
    }

    /**
     * A set's name without "Set " and the summary in brackets:
     * "Set DJ párty (2 reproduktory, mixpult, světla)" is "DJ párty". Where the
     * page already says these are sets (the homepage); the catalogue keeps the
     * full name. Other products keep theirs.
     */
    public function shortName(): string
    {
        if (! str_starts_with((string) $this->name, 'Set ')) {
            return (string) $this->name;
        }
        $short = trim((string) preg_replace('/\s*\(.*\)\s*$/u', '', mb_substr($this->name, 4)));

        return $short !== '' ? $short : (string) $this->name;
    }

    /**
     * Whether this product is a bundle (has bundle item relations).
     */
    public function isBundle(): bool
    {
        // Use exists() for efficiency (avoids COUNT(*))
        return $this->bundleItems()->exists();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'status',
        'category_id',
        'price_per_day',
        'stock',
    ];

    /**
     * `status` is an unused leftover from the original scaffold, but the live
     * products table has it NOT NULL without a default, so new rows get ''.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => '',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'category_id' => 'integer',
        'price_per_day' => 'decimal:2',
        'stock' => 'integer',
    ];

    public function ports(): BelongsToMany
    {
        return $this->belongsToMany(Port::class)->withPivot('amount');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function reservationItems(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Most units out at the same moment within [start, end), the end not
     * included. Not the sum of every overlapping reservation: with 1 unit
     * booked on Saturday and another on Sunday, a Saturday–Sunday term still
     * has only 1 unit out at a time. A reservation that ends when another
     * starts doesn't overlap it.
     */
    public function reservedAmountBetween(string|\DateTimeInterface $start, string|\DateTimeInterface $end): int
    {
        $term = \App\Support\Term::tryFromInterval($start, $end);
        if (! $term) {
            return 0;
        }
        $from = $term->startString();
        $until = $term->endString();

        $rows = $this->reservationItems()
            ->join('reservations', 'reservations.id', '=', 'reservation_items.reservation_id')
            ->where('reservations.start_date', '<', $until)
            ->where('reservations.end_date', '>', $from)
            ->get(['reservations.start_date as booked_from', 'reservations.end_date as booked_until', 'reservation_items.amount']);

        // Sweep the starts and ends in time order, ends first at the same moment.
        $events = [];
        foreach ($rows as $row) {
            $events[] = [max(substr((string) $row->booked_from, 0, 19), $from), 1, (int) $row->amount];
            $events[] = [min(substr((string) $row->booked_until, 0, 19), $until), 0, -(int) $row->amount];
        }
        usort($events, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        $out = 0;
        $peak = 0;
        foreach ($events as [, , $delta]) {
            $out += $delta;
            $peak = max($peak, $out);
        }

        return $peak;
    }

    /**
     * Calculate available stock for the given date range.
     */
    public function availableForRange(string|\DateTimeInterface $start, string|\DateTimeInterface $end): int
    {
        $stock = (int) ($this->stock ?? 0);
        $reserved = $this->reservedAmountBetween($start, $end);
        $available = $stock - $reserved;
        return $available > 0 ? $available : 0;
    }
    /**
     * URL of the product's main image, with fallback across collections.
     * Photos are stored in the "avatar" collection (Filament + MCP), with an
     * optional "product-images" gallery. Returns null when there is no image.
     */
    public function mainImageUrl(): ?string
    {
        return $this->mainImage()?->getUrl();
    }

    /** The product's main photo (see mainImageUrl), or null. */
    public function mainImage(): ?Media
    {
        foreach (['avatar', 'product-images', 'default'] as $collection) {
            if ($media = $this->getFirstMedia($collection)) {
                return $media;
            }
        }

        return null;
    }

    /**
     * All of the product's own photos, the main one first (same order as
     * mainImageUrl), for the thumbnails on the product page.
     *
     * @return \Illuminate\Support\Collection<int, Media>
     */
    public function photos(): \Illuminate\Support\Collection
    {
        return collect(['avatar', 'product-images', 'default'])
            ->flatMap(fn (string $collection) => $this->getMedia($collection))
            ->values();
    }

    /**
     * Image to show for the product: its own photo, or for a set without one, the
     * photo of its main component (largest share of the set's value, e.g. the
     * speakers rather than a stand).
     */
    public function displayImageUrl(): ?string
    {
        return $this->displayImage()?->getUrl();
    }

    /**
     * The same picture sized for product cards and homepage tiles (the "card"
     * conversion, a few dozen kB instead of a multi-MB original). Falls back to
     * the original while the conversion hasn't been generated yet.
     */
    public function cardImageUrl(): ?string
    {
        $media = $this->displayImage();
        if (! $media) {
            return null;
        }

        return in_array($media->mime_type, self::NO_CARD_COPY, true)
            ? $media->getUrl()
            : $media->getAvailableUrl(['card']);
    }

    /**
     * Photo types that get no "card" copy: they are small already, and the
     * hosting's GD writes AVIF without transparency (a black box round the item).
     */
    private const NO_CARD_COPY = ['image/avif', 'image/webp'];

    /** The photo behind displayImageUrl(): own, or the main component's for a set. */
    public function displayImage(): ?Media
    {
        if ($media = $this->mainImage()) {
            return $media;
        }

        $byWeight = $this->bundleItems->sortByDesc(
            fn (Product $child) => (float) $child->price_per_day * max(1, (int) $child->pivot->amount)
        );

        foreach ($byWeight as $child) {
            if ($media = $child->mainImage()) {
                return $media;
            }
        }

        return null;
    }

    /**
     * Which icon to show when the product has no photo yet.
     * Matched on the product name first, then falls back to the category.
     */
    public function placeholderKind(): string
    {
        $section = $this->category?->root()->slug;

        // Stage gear (stands, truss) — brand names like "Elation" would otherwise match lights.
        if ($section === 'stage') {
            return 'stand';
        }

        // Sets ("… + mikrofony" in the name would otherwise read as a mic).
        if ($section === 'sety') {
            return 'package';
        }

        // A subcategory that says it all (names like "sE8 Stereo (pár)" would
        // otherwise read as a PAR light).
        if ($this->category?->slug === 'mikrofony') {
            return 'mic';
        }

        $name = Str::slug((string) $this->name, ' ');

        $rules = [
            'package' => ['balicek'],
            'stagebox' => ['stagebox', 'stage box'],
            'reel' => ['buben', 'bubnu'],
            'power' => ['rozvadec', 'pdb', 'amprack', 'amp rack', 'powerbox', 'h07rn', 'sez 32a', 'sez 16a'],
            'cable' => ['kabel', 'xlr', 'speakon', 'cat 5', 'cat5', 'tf34', 'neutrik', 'klotz'],
            'mic' => ['mikrofon', 'shure', 'sennheiser', 'audix', 'akg', 'dji', 'rode'],
            'stand' => ['stojan', 'konigmeyer', 'konig', 'adam hall s', 'gravity'],
            'haze' => ['haze', 'hazer', 'mlh'],
            'light' => ['svetlo', 'elation', 'chauvet', 'cameo', 'fractal', 'varytec', 'spot', 'wash', 'par '],
        ];

        foreach ($rules as $kind => $needles) {
            foreach ($needles as $needle) {
                if (str_contains($name.' ', $needle)) {
                    return $kind;
                }
            }
        }

        return match ($section) {
            'zvuk' => 'speaker',
            'svetla' => 'light',
            'stage' => 'stand',
            'distro' => 'power',
            'pocitace' => 'laptop',
            default => 'generic',
        };
    }

    public function registerMediaCollections(): void
    {
        // PDF guides for customers, offered for download on the product page.
        $this->addMediaCollection('manuals')
            ->acceptsMimeTypes(['application/pdf']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Thumbnails only for photos; the PDF manuals stay as they are.
        $photoCollections = ['default', 'avatar', 'product-images'];

        $this
            ->addMediaConversion('preview')
            ->performOnCollections(...$photoCollections)
            ->keepOriginalImageFormat()
            ->fit(Fit::Contain, 50, 50)
            ->nonQueued();
        // Product cards and homepage tiles: at most 800 px, never upscaled.
        if (! in_array($media?->mime_type, self::NO_CARD_COPY, true)) {
            $this
                ->addMediaConversion('card')
                ->performOnCollections(...$photoCollections)
                ->keepOriginalImageFormat()
                ->fit(Fit::Max, 800, 800)
                ->quality(82)
                ->nonQueued();
        }
        $this->addMediaConversion('thumb')
            ->performOnCollections(...$photoCollections)
            ->keepOriginalImageFormat()
            ->width(100)  // Resize to 100px width
            ->height(100) // Resize to 100px height
            // Optional: sharpen the image for clarity
            ->sharpen(10)
            ->nonQueued();
    }
}
