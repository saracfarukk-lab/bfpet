<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use App\Support\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(): View
    {
        return view('admin.promotions.index', [
            'promotions' => Promotion::query()->orderByDesc('priority')->orderByDesc('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.promotions.form', [
            'promotion' => new Promotion,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $promotion = Promotion::query()->create($this->validated($request));
        $this->logger->log('promotion.created', $promotion->name, $promotion);

        return redirect()
            ->route('admin.promotions.index')
            ->with('status', 'Kampanya eklendi.');
    }

    public function edit(Promotion $promotion): View
    {
        return view('admin.promotions.form', [
            'promotion' => $promotion,
        ]);
    }

    public function update(Request $request, Promotion $promotion): RedirectResponse
    {
        $promotion->update($this->validated($request));
        $this->logger->log('promotion.updated', $promotion->name, $promotion);

        return redirect()
            ->route('admin.promotions.index')
            ->with('status', 'Kampanya güncellendi.');
    }

    public function destroy(Promotion $promotion): RedirectResponse
    {
        $name = $promotion->name;
        $promotion->delete();
        $this->logger->log('promotion.deleted', $name);

        return redirect()
            ->route('admin.promotions.index')
            ->with('status', 'Kampanya silindi.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in([
                Promotion::TYPE_PERCENT,
                Promotion::TYPE_FIXED,
                Promotion::TYPE_FREE_SHIPPING,
                Promotion::TYPE_BUY_X_GET_Y,
            ])],
            'value' => ['nullable', 'numeric', 'min:0'],
            'buy_qty' => ['nullable', 'integer', 'min:1'],
            'free_qty' => ['nullable', 'integer', 'min:1'],
            'min_cart' => ['nullable', 'numeric', 'min:0'],
            'priority' => ['nullable', 'integer'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $data['active'] = $request->boolean('active', true);
        $data['auto_apply'] = $request->boolean('auto_apply', true);
        $data['priority'] = (int) ($data['priority'] ?? 0);

        return $data;
    }
}
