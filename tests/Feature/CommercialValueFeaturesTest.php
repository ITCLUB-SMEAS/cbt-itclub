<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CommercialValueFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_review_exam_readiness_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $exam = Exam::factory()->create();
        $session = ExamSession::factory()->for($exam)->create([
            'token' => null,
        ]);

        $this
            ->actingAs($admin)
            ->get(route('admin.exam_readiness.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/ExamReadiness/Index')
                ->has('sessions', 1)
                ->where('sessions.0.id', $session->id)
                ->where('sessions.0.ready', false)
                ->where('sessions.0.checks.questions.status', 'danger')
                ->where('sessions.0.checks.enrollees.status', 'danger')
                ->where('sessions.0.checks.token.status', 'warning')
            );
    }
}
