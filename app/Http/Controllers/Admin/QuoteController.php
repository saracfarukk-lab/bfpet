<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\InquiryStatus;
use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Models\BulkQuote;
use App\Models\ContactInquiry;
use App\Support\Audit\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuoteController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        $quotes = BulkQuote::query()
            ->with('product')
            ->when($request->string('q')->value(), function (Builder $query, string $term): void {
                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('reference', 'like', "%{$term}%")
                        ->orWhere('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%")
                        ->orWhere('company', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.quotes.index', [
            'quotes' => $quotes,
            'statuses' => QuoteStatus::cases(),
        ]);
    }

    public function show(BulkQuote $quote): View
    {
        $quote->load('product');

        return view('admin.quotes.show', [
            'quote' => $quote,
            'statuses' => QuoteStatus::cases(),
        ]);
    }

    public function update(Request $request, BulkQuote $quote): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(QuoteStatus::class)],
            'internal_note' => ['nullable', 'string', 'max:4000'],
        ]);

        $quote->update([
            'status' => $data['status'],
            'internal_note' => $data['internal_note'] ?? $quote->internal_note,
        ]);

        $this->logger->log('quote.updated', "Teklif güncellendi: {$quote->reference}", $quote);

        return back()->with('status', 'Teklif güncellendi.');
    }

    public function inquiries(Request $request): View
    {
        $inquiries = ContactInquiry::query()
            ->when($request->string('q')->value(), function (Builder $query, string $term): void {
                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%")
                        ->orWhere('subject', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.quotes.inquiries', [
            'inquiries' => $inquiries,
            'statuses' => InquiryStatus::cases(),
        ]);
    }

    public function showInquiry(ContactInquiry $inquiry): View
    {
        return view('admin.quotes.inquiry', [
            'inquiry' => $inquiry,
            'statuses' => InquiryStatus::cases(),
        ]);
    }

    public function updateInquiry(Request $request, ContactInquiry $inquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(InquiryStatus::class)],
            'internal_note' => ['nullable', 'string', 'max:4000'],
        ]);

        $inquiry->update($data);

        $this->logger->log('inquiry.updated', "İletişim mesajı güncellendi: {$inquiry->email}", $inquiry);

        return back()->with('status', 'Mesaj güncellendi.');
    }

    public function destroyInquiry(ContactInquiry $inquiry): RedirectResponse
    {
        $email = $inquiry->email;
        $inquiry->delete();
        $this->logger->log('inquiry.deleted', "İletişim mesajı silindi: {$email}");

        return redirect()
            ->route('admin.contact-messages.index')
            ->with('status', 'Mesaj silindi.');
    }
}
