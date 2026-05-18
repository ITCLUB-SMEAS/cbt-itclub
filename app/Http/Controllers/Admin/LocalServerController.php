<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LocalSyncSnapshot;
use App\Services\LocalServer\LocalExamSnapshotService;
use App\Services\LocalServer\LocalResultSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Inertia\Response as InertiaResponse;
use InvalidArgumentException;
use JsonException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LocalServerController extends Controller
{
    public function __invoke(Request $request): InertiaResponse
    {
        $snapshots = LocalSyncSnapshot::with('user')
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (LocalSyncSnapshot $snapshot) => [
                'id' => $snapshot->id,
                'type' => $snapshot->type,
                'status' => $snapshot->status,
                'filename' => $snapshot->filename,
                'generated_at' => $snapshot->generated_at,
                'generated_by' => $snapshot->user?->name,
                'manifest' => $snapshot->manifest,
                'download_url' => $snapshot->isReady() ? route('admin.local_server.snapshots.download', $snapshot) : null,
            ]);

        return inertia('Admin/LocalServer/Index', [
            'status' => [
                'mode' => config('local_server.mode'),
                'site_code' => config('local_server.site_code'),
                'snapshot_disk' => config('local_server.snapshot_disk'),
                'snapshot_path' => config('local_server.snapshot_path'),
                'ready_for_lan' => config('local_server.mode') === 'local',
                'student_passwords_included' => (bool) config('local_server.include_student_passwords'),
            ],
            'snapshots' => $snapshots,
        ]);
    }

    public function store(Request $request, LocalExamSnapshotService $snapshots): RedirectResponse
    {
        $snapshot = $snapshots->createSnapshot($request->user());

        AuditLog::record('local_server.snapshot_created', $snapshot, 'Snapshot server lokal dibuat.', [
            'filename' => $snapshot->filename,
            'counts' => $snapshot->manifest['counts'] ?? [],
        ]);

        return redirect()
            ->route('admin.local_server.index')
            ->with('success', 'Paket server lokal berhasil dibuat.');
    }

    public function exportResults(Request $request, LocalResultSyncService $results): RedirectResponse
    {
        $snapshot = $results->createSnapshot($request->user());

        AuditLog::record('local_server.results_exported', $snapshot, 'Paket hasil server lokal dibuat.', [
            'filename' => $snapshot->filename,
            'counts' => $snapshot->manifest['counts'] ?? [],
        ]);

        return redirect()
            ->route('admin.local_server.index')
            ->with('success', 'Paket hasil lokal berhasil dibuat.');
    }

    public function importResults(Request $request, LocalResultSyncService $results): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['admin', 'super_admin'], true), 403);

        $validated = $request->validate([
            'file' => ['required', File::types(['json'])->max(10 * 1024)],
        ]);

        try {
            $summary = $results->importUploadedFile($validated['file']);
        } catch (InvalidArgumentException|JsonException $exception) {
            return back()->withErrors([
                'file' => $exception->getMessage(),
            ]);
        }

        AuditLog::record('local_server.results_imported', null, 'Hasil server lokal diimport.', $summary);

        return redirect()
            ->route('admin.local_server.index')
            ->with('success', "Import hasil lokal selesai: {$summary['grades']} nilai, {$summary['answers']} jawaban, {$summary['exam_cheat_events']} event.");
    }

    public function download(Request $request, LocalSyncSnapshot $snapshot): StreamedResponse
    {
        $user = $request->user();

        abort_unless(
            in_array($user->role, ['admin', 'super_admin'], true) || $snapshot->user_id === $user->id,
            403,
        );

        abort_unless($snapshot->isReady(), 404);
        abort_unless(Storage::disk($snapshot->disk)->exists($snapshot->path), 404);

        return Storage::disk($snapshot->disk)->download($snapshot->path, $snapshot->filename);
    }
}
