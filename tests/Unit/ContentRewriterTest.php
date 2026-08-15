<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Seo\ContentRewriter;
use Tests\TestCase;

class ContentRewriterTest extends TestCase
{
    public function test_body_h1_tags_are_demoted_to_h2(): void
    {
        $html = ContentRewriter::html('<H1>Başlık</H1><p>Metin</p><h1 class="x">İkinci</h1>');

        $this->assertSame('<h2>Başlık</h2><p>Metin</p><h2 class="x">İkinci</h2>', $html);
        $this->assertSame(0, substr_count(strtolower($html), '<h1'));
    }
}
