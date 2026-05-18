<?php

namespace App\Services\LocalServer;

use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamGroup;
use App\Models\ExamSession;
use App\Models\Lesson;
use App\Models\LocalSyncSnapshot;
use App\Models\Question;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LocalExamSnapshotService
{
    /**
     * @return array{manifest: array<string, mixed>, data: array<string, mixed>}
     */
    public function buildPayload(?User $user = null): array
    {
        $exams = $this->visibleExams($user);
        $examIds = $exams->pluck('id')->all();
        $classroomIds = $exams->pluck('classroom_id')->unique()->values()->all();
        $lessonIds = $exams->pluck('lesson_id')->unique()->values()->all();

        $classrooms = Classroom::whereIn('id', $classroomIds)->orderBy('id')->get();
        $lessons = Lesson::whereIn('id', $lessonIds)->orderBy('id')->get();
        $students = Student::whereIn('classroom_id', $classroomIds)->orderBy('id')->get();
        $questions = Question::whereIn('exam_id', $examIds)->orderBy('exam_id')->orderBy('id')->get();
        $examSessions = ExamSession::whereIn('exam_id', $examIds)->orderBy('id')->get();
        $examGroups = ExamGroup::whereIn('exam_id', $examIds)->orderBy('id')->get();

        $data = [
            'classrooms' => $this->mapModels($classrooms, ['id', 'title', 'created_at', 'updated_at']),
            'lessons' => $this->mapModels($lessons, ['id', 'title', 'created_at', 'updated_at']),
            'students' => $this->mapStudents($students),
            'exams' => $this->mapModels($exams, [
                'id',
                'title',
                'lesson_id',
                'classroom_id',
                'duration',
                'passing_grade',
                'max_attempts',
                'late_entry_limit_minutes',
                'description',
                'random_question',
                'random_answer',
                'show_answer',
                'result_visibility',
                'anti_cheat_enabled',
                'anti_cheat_violation_limit',
                'audio_monitoring_enabled',
                'audio_noise_threshold',
                'audio_noise_duration_seconds',
                'audio_noise_cooldown_seconds',
                'created_at',
                'updated_at',
            ]),
            'questions' => $this->mapModels($questions, [
                'id',
                'exam_id',
                'type',
                'question',
                'option_1',
                'option_2',
                'option_3',
                'option_4',
                'option_5',
                'answer',
                'category',
                'difficulty',
                'explanation',
                'created_at',
                'updated_at',
            ]),
            'exam_sessions' => $this->mapModels($examSessions, ['id', 'exam_id', 'title', 'start_time', 'end_time', 'token', 'session_type', 'source_exam_session_id', 'score_policy', 'created_at', 'updated_at']),
            'exam_groups' => $this->mapModels($examGroups, ['id', 'exam_id', 'exam_session_id', 'student_id', 'created_at', 'updated_at']),
        ];

        return [
            'manifest' => $this->manifest($data, $user),
            'data' => $data,
        ];
    }

    public function createSnapshot(?User $user = null): LocalSyncSnapshot
    {
        $payload = $this->buildPayload($user);
        $disk = (string) config('local_server.snapshot_disk', 'local');
        $directory = trim((string) config('local_server.snapshot_path', 'local-snapshots'), '/');
        $filename = 'local-exam-package-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.json';
        $path = $directory.'/'.$filename;

        Storage::disk($disk)->put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return LocalSyncSnapshot::create([
            'user_id' => $user?->id,
            'type' => 'exam_package',
            'status' => 'ready',
            'disk' => $disk,
            'path' => $path,
            'filename' => $filename,
            'manifest' => $payload['manifest'],
            'generated_at' => now(),
        ]);
    }

    /**
     * @return Collection<int, Exam>
     */
    private function visibleExams(?User $user): Collection
    {
        return Exam::query()
            ->when($user !== null, fn ($query) => $query->visibleTo($user))
            ->orderBy('id')
            ->get();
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

    /**
     * @param  Collection<int, Student>  $students
     * @return list<array<string, mixed>>
     */
    private function mapStudents(Collection $students): array
    {
        $keys = ['id', 'classroom_id', 'nisn', 'name', 'gender', 'created_at', 'updated_at'];

        if ((bool) config('local_server.include_student_passwords', false)) {
            $keys[] = 'password';
        }

        return $this->mapModels($students, $keys);
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $data
     * @return array<string, mixed>
     */
    private function manifest(array $data, ?User $user): array
    {
        return [
            'site_code' => config('local_server.site_code'),
            'mode' => config('local_server.mode'),
            'generated_at' => now()->toISOString(),
            'generated_by' => $user?->only(['id', 'name', 'email', 'role']),
            'schema_version' => 1,
            'counts' => collect($data)
                ->map(fn (array $rows) => count($rows))
                ->all(),
        ];
    }
}
