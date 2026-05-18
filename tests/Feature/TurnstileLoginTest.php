<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use App\Services\Turnstile\TurnstileVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
            'services.turnstile.siteverify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            'services.turnstile.allowed_hostnames' => [],
        ]);
    }

    public function test_admin_login_requires_turnstile_token_when_enabled(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        Http::fake();

        $this
            ->from('/login')
            ->post('/login', [
                'email' => 'admin@example.com',
                'password' => 'password',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(TurnstileVerifier::RESPONSE_FIELD);

        Http::assertNothingSent();
    }

    public function test_admin_can_login_with_valid_turnstile_token(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'action' => 'admin_login',
                'hostname' => 'localhost',
            ]),
        ]);

        $this
            ->post('/login', [
                'email' => 'admin@example.com',
                'password' => 'password',
                TurnstileVerifier::RESPONSE_FIELD => 'valid-token',
            ])
            ->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($admin);

        Http::assertSent(fn ($request) => $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
            && $request['secret'] === '1x0000000000000000000000000000000AA'
            && $request['response'] === 'valid-token'
        );
    }

    public function test_student_login_requires_turnstile_token_when_enabled(): void
    {
        $student = $this->createStudent();

        Http::fake();

        $this
            ->from('/')
            ->post(route('student.login'), [
                'nisn' => $student->nisn,
                'password' => 'password',
            ])
            ->assertRedirect('/')
            ->assertSessionHasErrors(TurnstileVerifier::RESPONSE_FIELD);

        Http::assertNothingSent();
    }

    public function test_student_can_login_with_valid_turnstile_token(): void
    {
        $student = $this->createStudent();

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'action' => 'student_login',
                'hostname' => 'localhost',
            ]),
        ]);

        $this
            ->post(route('student.login'), [
                'nisn' => $student->nisn,
                'password' => 'password',
                TurnstileVerifier::RESPONSE_FIELD => 'valid-token',
            ])
            ->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($student, 'student');

        Http::assertSent(fn ($request) => $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
            && $request['secret'] === '1x0000000000000000000000000000000AA'
            && $request['response'] === 'valid-token'
        );
    }

    private function createStudent(): Student
    {
        return Student::create([
            'classroom_id' => Classroom::create(['title' => 'XII Turnstile'])->id,
            'nisn' => 123456,
            'name' => 'Siswa Turnstile',
            'password' => 'password',
            'gender' => 'L',
        ]);
    }
}
