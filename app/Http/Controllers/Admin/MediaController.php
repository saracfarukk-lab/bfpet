<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\Media\MediaLibrary;
use App\Support\Audit\ActivityLogger;
use App\Support\Auth\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function __construct(
        private readonly MediaLibrary $library,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $canBrowse = $user->hasAnyPermission([
            Permissions::CONTENT_MEDIA,
            Permissions::PRODUCTS_MANAGE,
            Permissions::TAXONOMY_MANAGE,
            Permissions::CONTENT_PAGES,
            Permissions::CONTENT_BLOG,
            Permissions::SETTINGS_MANAGE,
        ]);

        abort_unless($canBrowse, 403);

        if (! $request->boolean('picker')) {
            abort_unless($user->hasPermission(Permissions::CONTENT_MEDIA), 403);
        }

        $media = Media::query()
            ->search($request->string('q')->value())
            ->latest('id')
            ->paginate($request->boolean('picker') ? 24 : 48)
            ->withQueryString();

        // Urun ve icerik formlarindaki gorsel secici ayni listeyi JSON okur.
        if ($request->boolean('picker')) {
            return response()->json([
                'items' => $media->map(fn (Media $item): array => [
                    'id' => $item->id,
                    'url' => $item->url(),
                    'alt' => $item->alt,
                    'filename' => $item->filename,
                ])->all(),
                'has_more' => $media->hasMorePages(),
                'next_page' => $media->currentPage() + 1,
            ]);
        }

        return view('admin.media.index', ['media' => $media]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->hasAnyPermission([
            Permissions::CONTENT_MEDIA,
            Permissions::SETTINGS_MANAGE,
        ]), 403);

        $data = $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,gif,webp,svg,avif,ico,pdf'],
        ], [
            'files.*.max' => 'Her dosya en fazla 10 MB olabilir.',
            'files.*.mimes' => 'Yalnızca görsel (jpg, png, webp, svg, avif, ico) ve PDF dosyaları yüklenebilir.',
        ]);

        $uploaded = collect($data['files'])
            ->map(fn ($file): Media => $this->library->store($file, $request->user()->id));

        $this->logger->log('media.uploaded', "{$uploaded->count()} medya yüklendi");

        if ($request->wantsJson()) {
            return response()->json([
                'items' => $uploaded->map(fn (Media $item): array => [
                    'id' => $item->id,
                    'url' => $item->url(),
                    'alt' => $item->alt,
                    'filename' => $item->filename,
                ])->all(),
            ], 201);
        }

        return back()->with('status', "{$uploaded->count()} dosya yüklendi.");
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $data = $request->validate([
            'alt' => ['nullable', 'string', 'max:500'],
            'title' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:1000'],
        ]);

        $media->update($data);

        $this->logger->log('media.updated', "Medya güncellendi: {$media->filename}", $media);

        return back()->with('status', "{$media->filename} güncellendi.");
    }

    public function destroy(Media $media): RedirectResponse
    {
        $filename = $media->filename;

        if (! $this->library->delete($media)) {
            return back()->withErrors([
                'media' => 'WordPress’ten taşınan görseller silinemez; eski adresler dışarıdan hâlâ çağrılıyor olabilir.',
            ]);
        }

        $this->logger->log('media.deleted', "Medya silindi: {$filename}");

        return back()->with('status', "{$filename} silindi.");
    }
}
