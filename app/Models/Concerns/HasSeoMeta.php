<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\SeoMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * @mixin Model
 */
trait HasSeoMeta
{
    /**
     * @return MorphOne<SeoMeta, $this>
     */
    public function seoMeta(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    /**
     * Kaydi olmayan modeller icin bos bir SeoMeta doner; boylece sablonlar
     * her yerde null kontrolu yapmak zorunda kalmaz.
     */
    public function seo(): SeoMeta
    {
        return $this->loadMissing('seoMeta')->seoMeta ?? $this->seoMeta()->make();
    }
}
