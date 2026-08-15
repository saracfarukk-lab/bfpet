<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'disk', 'path', 'legacy_path', 'filename', 'mime_type', 'size',
    'width', 'height', 'alt', 'title', 'caption', 'sizes',
    'legacy_wp_id', 'uploaded_by',
])]
class Media extends Model
{
    use HasFactory;

    protected $table = 'media';

    protected $attributes = [
        'disk' => 'media',
    ];

    protected function casts(): array
    {
        return [
            'sizes' => 'array',
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $like = '%'.trim($term).'%';

        $query->where(function (Builder $q) use ($like): void {
            $q->where('filename', 'like', $like)
                ->orWhere('title', 'like', $like)
                ->orWhere('alt', 'like', $like);
        });
    }

    public function humanSize(): string
    {
        $bytes = (int) $this->size;

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $units = ['KB', 'MB', 'GB'];
        $value = $bytes / 1024;
        $unit = 0;

        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        return number_format($value, $value >= 10 ? 0 : 1, ',', '.').' '.$units[$unit];
    }

    /**
     * Eski medya adresleri korunur. Bir dosyanin WordPress'te bilinen bir
     * yolu varsa aynen o adresten sunulur; aksi halde disk URL'i kullanilir.
     */
    public function url(): string
    {
        if ($this->legacy_path !== null) {
            return rtrim((string) config('kosar.legacy_media.url_prefix'), '/').'/'.ltrim($this->legacy_path, '/');
        }

        return Storage::disk($this->disk)->url($this->path);
    }

    public function sizeUrl(string $size): string
    {
        $file = $this->sizes[$size]['file'] ?? null;

        if ($file === null || $this->legacy_path === null) {
            return $this->url();
        }

        $directory = trim(dirname($this->legacy_path), '.');
        $relative = $directory === '' ? $file : $directory.'/'.$file;

        return rtrim((string) config('kosar.legacy_media.url_prefix'), '/').'/'.ltrim($relative, '/');
    }

    /**
     * Vitrin için tercih edilen türev (canlı WooCommerce boyutlarıyla aynı).
     *
     * @param  list<string>  $preferred
     */
    public function displayUrl(array $preferred = ['woocommerce_single']): string
    {
        foreach ($preferred as $size) {
            if (filled($this->sizes[$size]['file'] ?? null)) {
                return $this->sizeUrl($size);
            }
        }

        return $this->url();
    }

    public function displayWidth(array $preferred = ['woocommerce_single']): ?int
    {
        foreach ($preferred as $size) {
            $width = (int) ($this->sizes[$size]['width'] ?? 0);

            if ($width > 0) {
                return $width;
            }
        }

        return $this->width ? (int) $this->width : null;
    }

    public function displayHeight(array $preferred = ['woocommerce_single']): ?int
    {
        foreach ($preferred as $size) {
            $height = (int) ($this->sizes[$size]['height'] ?? 0);

            if ($height > 0) {
                return $height;
            }
        }

        return $this->height ? (int) $this->height : null;
    }

    public function srcset(): ?string
    {
        $sources = [];

        foreach ((array) $this->sizes as $name => $size) {
            $width = (int) ($size['width'] ?? 0);

            if ($width > 0 && filled($size['file'] ?? null)) {
                $sources[$width] = $this->sizeUrl((string) $name).' '.$width.'w';
            }
        }

        if ((int) $this->width > 0) {
            $sources[(int) $this->width] = $this->url().' '.(int) $this->width.'w';
        }

        if ($sources === []) {
            return null;
        }

        ksort($sources);

        return implode(', ', $sources);
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }
}
