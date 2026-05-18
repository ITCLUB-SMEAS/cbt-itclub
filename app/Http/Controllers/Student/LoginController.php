<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\Turnstile\TurnstileVerifier;
use Illuminate\Auth\Events\Failed;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function __construct(
        private readonly TurnstileVerifier $turnstileVerifier
    ) {}

    /**
     * Handle the incoming request.
     *
     * @return Response
     */
    public function __invoke(Request $request)
    {
        // validate the form data
        $request->validate([
            'nisn' => 'required',
            'password' => 'required',
        ]);

        $this->turnstileVerifier->validate($request, 'student_login');

        $student = Student::where('nisn', $request->nisn)->first();

        if (! $student) {
            Event::dispatch(new Failed('student', null, [
                'nisn' => $request->nisn,
            ]));

            return redirect()->back()->with('error', 'NISN atau Password salah');
        }

        if ($student->locked_until && $student->locked_until->isFuture()) {
            return redirect()->back()->withErrors([
                'nisn' => 'Akun terkunci sementara. Hubungi admin atau coba lagi nanti.',
            ]);
        }

        // cek nisn dan password
        if (! $this->passwordMatches($student, (string) $request->password)) {
            Event::dispatch(new Failed('student', $student, [
                'nisn' => $request->nisn,
            ]));

            $failedAttempts = $student->failed_login_attempts + 1;

            $student->update([
                'failed_login_attempts' => $failedAttempts,
                'locked_until' => $failedAttempts >= 5 ? now()->addMinutes(15) : null,
            ]);

            return redirect()->back()->with('error', 'NISN atau Password salah');
        }

        $student->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);

        // login the user
        auth()->guard('student')->login($student);

        // redirect to dashboard
        return redirect()->route('student.dashboard');
    }

    private function passwordMatches(Student $student, string $password): bool
    {
        if (Hash::check($password, $student->password)) {
            return true;
        }

        if (password_get_info($student->password)['algoName'] !== 'unknown') {
            return false;
        }

        if (! hash_equals($student->password, $password)) {
            return false;
        }

        $student->forceFill([
            'password' => $password,
        ])->save();

        return true;
    }
}
