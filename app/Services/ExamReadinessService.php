<?php

namespace App\Services;

use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class ExamReadinessService
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function sessionsFor(User $user): Collection
    {
        return ExamSession::with('exam.lesson', 'exam.classroom')
            ->withCount('exam_groups')
            ->whereHas('exam', fn ($query) => $query->visibleTo($user))
            ->where('end_time', '>=', now()->subDay())
            ->orderBy('start_time')
            ->limit(30)
            ->get()
            ->map(fn (ExamSession $session): array => $this->readinessFor($session));
    }

    /**
     * @return array<string, mixed>
     */
    public function systemStatus(): array
    {
        return [
            'queue_driver' => config('queue.default'),
            'async_imports' => (bool) config('operations.async_imports'),
            'async_exports' => (bool) config('operations.async_exports'),
            'local_server_mode' => config('local_server.mode'),
            'backup_enabled' => (bool) config('backup.database.enabled'),
            'storage_writable' => Storage::disk('local')->put('health/readiness.txt', now()->toISOString()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function readinessFor(ExamSession $session): array
    {
        $questionCount = $session->exam?->questions()->count() ?? 0;
        $enrolleeCount = $session->exam_groups_count;
        $checks = [
            'schedule' => [
                'label' => 'Jadwal',
                'status' => $session->start_time < $session->end_time ? 'ok' : 'danger',
                'message' => $session->start_time < $session->end_time ? 'Jadwal valid.' : 'Jam mulai harus sebelum jam selesai.',
            ],
            'questions' => [
                'label' => 'Soal',
                'status' => $questionCount > 0 ? 'ok' : 'danger',
                'message' => $questionCount > 0 ? "{$questionCount} soal tersedia." : 'Belum ada soal.',
            ],
            'enrollees' => [
                'label' => 'Peserta',
                'status' => $enrolleeCount > 0 ? 'ok' : 'danger',
                'message' => $enrolleeCount > 0 ? "{$enrolleeCount} peserta terdaftar." : 'Belum ada peserta sesi.',
            ],
            'token' => [
                'label' => 'Token',
                'status' => filled($session->token) ? 'ok' : 'warning',
                'message' => filled($session->token) ? 'Token sesi aktif.' : 'Token kosong, siswa bisa masuk tanpa token.',
            ],
        ];

        return [
            'id' => $session->id,
            'title' => $session->title,
            'exam_title' => $session->exam?->title,
            'classroom' => $session->exam?->classroom?->title,
            'lesson' => $session->exam?->lesson?->title,
            'start_time' => $session->start_time,
            'end_time' => $session->end_time,
            'ready' => collect($checks)->every(fn (array $check): bool => $check['status'] !== 'danger'),
            'checks' => $checks,
            'monitoring_url' => route('admin.monitoring.index', ['exam_session_id' => $session->id]),
        ];
    }
}
