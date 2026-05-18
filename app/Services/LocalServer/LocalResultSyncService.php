<?php

namespace App\Services\LocalServer;

use App\Models\Answer;
use App\Models\ExamCheatEvent;
use App\Models\Grade;
use App\Models\LocalSyncSnapshot;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class LocalResultSyncService
{
    /**
     * @return array{manifest: array<string, mixed>, data: array<string, mixed>}
     */
    public function buildPayload(?User $user = null): array
    {
        $grades = Grade::with('exam')
            ->whereHas('exam', fn ($query) => $user ? $query->visibleTo($user) : $query)
            ->orderBy('id')
            ->get();

        $gradeIds = $grades->pluck('id')->all();
        $answers = Answer::whereIn('grade_id', $gradeIds)->orderBy('id')->get();
        $events = ExamCheatEvent::whereIn('grade_id', $gradeIds)->orderBy('id')->get();

        $data = [
            'grades' => $this->mapModels($grades, [
                'id',
                'exam_id',
                'exam_session_id',
                'student_id',
                'attempt_number',
                'previous_grade_id',
                'archived_at',
                'duration',
                'start_time',
                'end_time',
                'total_correct',
                'grade',
                'anti_cheat_violation_count',
                'ended_reason',
                'result_published_at',
                'locked_session_id',
                'locked_ip_address',
                'locked_user_agent',
                'locked_at',
                'created_at',
                'updated_at',
            ]),
            'answers' => $this->mapModels($answers, [
                'id',
                'grade_id',
                'exam_id',
                'exam_session_id',
                'question_id',
                'student_id',
                'question_order',
                'answer_order',
                'answer',
                'essay_answer',
                'is_correct',
                'is_flagged',
                'score',
                'graded_at',
                'graded_by',
                'created_at',
                'updated_at',
            ]),
            'exam_cheat_events' => $this->mapModels($events, [
                'id',
                'grade_id',
                'exam_id',
                'exam_session_id',
                'student_id',
                'event_type',
                'severity',
                'metadata',
                'created_at',
                'updated_at',
            ]),
        ];

        return [
            'manifest' => [
                'site_code' => config('local_server.site_code'),
                'mode' => config('local_server.mode'),
                'package_type' => 'local_results',
                'generated_at' => now()->toISOString(),
                'generated_by' => $user?->only(['id', 'name', 'email', 'role']),
                'schema_version' => 1,
                'counts' => collect($data)
                    ->map(fn (array $rows) => count($rows))
                    ->all(),
            ],
            'data' => $data,
        ];
    }

    public function createSnapshot(?User $user = null): LocalSyncSnapshot
    {
        $payload = $this->buildPayload($user);
        $disk = (string) config('local_server.snapshot_disk', 'local');
        $directory = trim((string) config('local_server.snapshot_path', 'local-snapshots'), '/');
        $filename = 'local-results-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.json';
        $path = $directory.'/'.$filename;

        Storage::disk($disk)->put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return LocalSyncSnapshot::create([
            'user_id' => $user?->id,
            'type' => 'result_package',
            'status' => 'ready',
            'disk' => $disk,
            'path' => $path,
            'filename' => $filename,
            'manifest' => $payload['manifest'],
            'generated_at' => now(),
        ]);
    }

    /**
     * @return array{grades: int, answers: int, exam_cheat_events: int}
     */
    public function importUploadedFile(UploadedFile $file): array
    {
        $payload = json_decode($file->get(), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($payload)) {
            throw new InvalidArgumentException('File hasil lokal tidak valid.');
        }

        return $this->importPayload($payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{grades: int, answers: int, exam_cheat_events: int}
     */
    public function importPayload(array $payload): array
    {
        $manifest = $payload['manifest'] ?? [];
        $data = $payload['data'] ?? [];

        if (($manifest['package_type'] ?? null) !== 'local_results' || ! is_array($data)) {
            throw new InvalidArgumentException('File harus berupa paket hasil server lokal.');
        }

        return DB::transaction(function () use ($data): array {
            $gradeIdMap = [];

            foreach (($data['grades'] ?? []) as $row) {
                $grade = $this->syncGrade($row);
                $gradeIdMap[(int) $row['id']] = $grade->id;
            }

            foreach (($data['answers'] ?? []) as $row) {
                $this->syncAnswer($row, $gradeIdMap);
            }

            foreach (($data['exam_cheat_events'] ?? []) as $row) {
                $this->syncCheatEvent($row, $gradeIdMap);
            }

            return [
                'grades' => count($data['grades'] ?? []),
                'answers' => count($data['answers'] ?? []),
                'exam_cheat_events' => count($data['exam_cheat_events'] ?? []),
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function syncGrade(array $row): Grade
    {
        $attributes = Arr::only($row, [
            'exam_id',
            'exam_session_id',
            'student_id',
            'attempt_number',
        ]);

        $values = Arr::only($row, [
            'previous_grade_id',
            'archived_at',
            'duration',
            'start_time',
            'end_time',
            'total_correct',
            'grade',
            'anti_cheat_violation_count',
            'ended_reason',
            'result_published_at',
            'locked_session_id',
            'locked_ip_address',
            'locked_user_agent',
            'locked_at',
        ]);

        return Grade::updateOrCreate($attributes, $values);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, int>  $gradeIdMap
     */
    private function syncAnswer(array $row, array $gradeIdMap): Answer
    {
        $gradeId = $gradeIdMap[(int) $row['grade_id']] ?? null;

        $attributes = Arr::only($row, [
            'exam_id',
            'exam_session_id',
            'question_id',
            'student_id',
        ]);

        $values = Arr::only($row, [
            'question_order',
            'answer_order',
            'answer',
            'essay_answer',
            'is_correct',
            'is_flagged',
            'score',
            'graded_at',
            'graded_by',
        ]);
        $values['grade_id'] = $gradeId;

        return Answer::updateOrCreate($attributes, $values);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, int>  $gradeIdMap
     */
    private function syncCheatEvent(array $row, array $gradeIdMap): ExamCheatEvent
    {
        $gradeId = $gradeIdMap[(int) $row['grade_id']] ?? null;

        $attributes = [
            'grade_id' => $gradeId,
            'exam_id' => $row['exam_id'],
            'exam_session_id' => $row['exam_session_id'],
            'student_id' => $row['student_id'],
            'event_type' => $row['event_type'],
        ];

        $event = ExamCheatEvent::query()
            ->where($attributes)
            ->when($row['created_at'] ?? null, fn ($query, string $createdAt) => $query->where('created_at', $createdAt))
            ->first();

        if ($event) {
            return $event;
        }

        $event = new ExamCheatEvent;
        $event->timestamps = false;
        $event->forceFill($attributes + [
            'severity' => $row['severity'] ?? 'medium',
            'metadata' => $row['metadata'] ?? [],
            'created_at' => $row['created_at'] ?? now(),
            'updated_at' => $row['updated_at'] ?? now(),
        ])->save();

        return $event;
    }

    /**
     * @param  Collection<int, mixed>  $models
     * @param  list<string>  $keys
     * @return list<array<string, mixed>>
     */
    private function mapModels(Collection $models, array $keys): array
    {
        return $models
            ->map(fn ($model) => Arr::only($model->getAttributes(), $keys))
            ->values()
            ->all();
    }
}
