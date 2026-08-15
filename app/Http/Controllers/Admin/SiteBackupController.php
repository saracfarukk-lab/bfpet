<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit\ActivityLogger;
use App\Support\SiteBackupManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SiteBackupController extends Controller
{
    public function __construct(
        private readonly SiteBackupManager $backups,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(): View
    {
        $this->ensureSuperAdmin();

        return view('admin.site-backups.index', [
            'backups' => $this->backups->backups(),
            'backupDirectory' => $this->backups->backupDirectory(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $data = $request->validate([
            'backup_name' => ['nullable', 'string', 'max:80'],
            'include_media' => ['sometimes', 'boolean'],
            'confirm_create' => ['accepted'],
        ]);

        try {
            $path = $this->backups->create(
                $data['backup_name'] ?? null,
                'manual',
                $request->boolean('include_media'),
            );
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $this->logger->log('site_backup.created', 'Site yedeği oluşturuldu: '.basename($path));

        return back()->with('status', basename($path).' oluşturuldu.');
    }

    public function upload(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $data = $request->validate([
            'backup_file' => ['required', 'file', 'mimes:zip', 'max:512000'],
        ]);

        try {
            $path = $this->backups->import($data['backup_file']);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $this->logger->log('site_backup.imported', 'Site yedeği yüklendi: '.basename($path));

        return back()->with('status', basename($path).' yüklendi. Geri yüklemeden önce doğru yedeği seçtiğinizden emin olun.');
    }

    public function download(Request $request): BinaryFileResponse|RedirectResponse
    {
        $this->ensureSuperAdmin();

        $data = $request->validate([
            'file' => ['required', 'string'],
        ]);

        try {
            $path = $this->backups->pathFor($data['file']);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return response()->download($path, basename($path), [
            'Content-Type' => 'application/zip',
        ]);
    }

    public function restore(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $data = $request->validate([
            'file' => ['required', 'string'],
            'confirm_restore' => ['accepted'],
            'confirm_phrase' => ['required', 'in:GERI YUKLE'],
        ]);

        try {
            $this->backups->restore($data['file']);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $this->logger->log('site_backup.restored', 'Site yedeği geri yüklendi: '.$data['file']);

        return back()->with('status', 'Site yedeği geri yüklendi. Geri yükleme öncesi mevcut site otomatik yedeklendi.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $data = $request->validate([
            'file' => ['required', 'string'],
            'confirm_delete' => ['accepted'],
        ]);

        try {
            $deleted = $this->backups->delete($data['file']);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($deleted) {
            $this->logger->log('site_backup.deleted', 'Site yedeği silindi: '.$data['file']);
        }

        return back()->with($deleted ? 'status' : 'error', $deleted ? 'Yedek silindi.' : 'Yedek silinemedi.');
    }

    private function ensureSuperAdmin(): void
    {
        abort_unless(request()->user()?->isSuperAdmin(), 403, 'Site yedekleri yalnızca süper yönetici içindir.');
    }
}
