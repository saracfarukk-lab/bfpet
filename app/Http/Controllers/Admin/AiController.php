<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\Ai\OpenAiService;
use App\Support\Content\RichContent;
use App\Support\Content\SlugGenerator;
use App\Support\Seo\MetaSuggestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class AiController extends Controller
{
    private const TYPES = ['product', 'category', 'brand', 'blog', 'page'];

    /** @var array<string, class-string> */
    private const ENTITY_MODELS = [
        'products' => Product::class,
        'categories' => ProductCategory::class,
        'brands' => Brand::class,
        'posts' => Post::class,
        'blog_posts' => Post::class,
        'pages' => Page::class,
    ];

    public function __construct(
        private readonly SlugGenerator $slugs,
        private readonly OpenAiService $openAi,
    ) {}

    public function slug(Request $request): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:255'],
            'entity' => ['required', 'string', 'in:'.implode(',', array_keys(self::ENTITY_MODELS))],
            'exclude_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $model = self::ENTITY_MODELS[$data['entity']];

        return response()->json([
            'slug' => $this->slugs->unique(
                $data['text'],
                $model,
                $data['exclude_id'] ?? null,
            ),
        ]);
    }

    public function meta(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'in:'.implode(',', self::TYPES)],
            'use_ai' => ['sometimes', 'boolean'],
            'context' => ['required', 'array'],
        ]);

        $context = $this->enrichContext($data['type'], $data['context']);
        $suggestion = MetaSuggestion::suggest($data['type'], $context);

        if ($request->boolean('use_ai')) {
            if (! $this->openAi->isConfigured()) {
                return response()->json([
                    'message' => 'OpenAI API anahtarı tanımlı değil. Entegrasyonlar → AI.',
                ], 422);
            }

            try {
                $suggestion = $this->openAi->suggestMeta($data['type'], $context);
            } catch (RuntimeException $e) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
        }

        return response()->json($suggestion);
    }

    public function generate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'in:'.implode(',', self::TYPES)],
            'field' => ['required', 'string', 'max:64'],
            'context' => ['required', 'array'],
        ]);

        if (! $this->openAi->isConfigured()) {
            return response()->json([
                'message' => 'OpenAI API anahtarı tanımlı değil. Entegrasyonlar → AI.',
            ], 422);
        }

        $context = $this->enrichContext($data['type'], $data['context']);

        try {
            $content = $this->openAi->generateField($data['type'], $data['field'], $context);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        if (in_array($data['field'], ['description', 'content'], true)) {
            $content = RichContent::normalize($content) ?? '';
        }

        return response()->json(['content' => $content]);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function enrichContext(string $type, array $context): array
    {
        if (! empty($context['brand_id']) && empty($context['brand_name'])) {
            $brand = Brand::query()->find($context['brand_id']);
            if ($brand !== null) {
                $context['brand_name'] = $brand->name;
            }
        }

        return $context;
    }
}
