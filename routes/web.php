<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ClassroomController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExamReadinessController;
use App\Http\Controllers\Admin\ExamSessionController;
use App\Http\Controllers\Admin\ExportJobController;
use App\Http\Controllers\Admin\LessonController;
use App\Http\Controllers\Admin\LocalServerController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\QuestionBankController;
use App\Http\Controllers\Admin\RemedialSessionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Student\ExamController;
use App\Http\Controllers\Student\LoginController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// prefix "admin"
Route::prefix('admin')->group(function () {

    // middleware "auth"
    Route::group(['middleware' => ['auth']], function () {
        Route::get('/security/two-factor', SecurityController::class)->name('admin.security.two_factor');

        Route::middleware('admin.2fa')->group(function () {

            // route dashboard
            Route::get('/dashboard', DashboardController::class)->name('admin.dashboard');

        Route::middleware('admin.role:admin,super_admin')->group(function () {
            // route resource users
            Route::resource('/users', UserController::class, ['as' => 'admin'])->except('show');
        });

        Route::middleware('admin.role:admin,teacher,super_admin')->group(function () {

            // route audit logs
            Route::get('/audit-logs', AuditLogController::class)->name('admin.audit_logs.index');

            // route exam readiness
            Route::get('/exam-readiness', ExamReadinessController::class)->name('admin.exam_readiness.index');

            // route local server snapshots
            Route::get('/local-server', LocalServerController::class)->name('admin.local_server.index');
            Route::post('/local-server/snapshots', [LocalServerController::class, 'store'])->name('admin.local_server.snapshots.store');
            Route::post('/local-server/results/export', [LocalServerController::class, 'exportResults'])->name('admin.local_server.results.export');
            Route::post('/local-server/results/import', [LocalServerController::class, 'importResults'])->name('admin.local_server.results.import');
            Route::get('/local-server/snapshots/{snapshot}/download', [LocalServerController::class, 'download'])->name('admin.local_server.snapshots.download');

            // route resource lessons
            Route::resource('/lessons', LessonController::class, ['as' => 'admin']);

            // route resource classrooms
            Route::resource('/classrooms', ClassroomController::class, ['as' => 'admin']);

            // route student import
            Route::get('/students/import', [StudentController::class, 'import'])->name('admin.students.import');

            // route student store import
            Route::post('/students/import', [StudentController::class, 'storeImport'])->name('admin.students.storeImport');

            // route reset student password
            Route::put('/students/{student}/reset-password', [StudentController::class, 'resetPassword'])->name('admin.students.resetPassword');

            // route resource students
            Route::resource('/students', StudentController::class, ['as' => 'admin']);

            // route clone exam
            Route::post('/exams/{exam}/clone', [App\Http\Controllers\Admin\ExamController::class, 'clone'])->name('admin.exams.clone');

            // route resource exams
            Route::resource('/exams', App\Http\Controllers\Admin\ExamController::class, ['as' => 'admin']);

            // custom route for create question exam
            Route::get('/exams/{exam}/questions/create', [App\Http\Controllers\Admin\ExamController::class, 'createQuestion'])->name('admin.exams.createQuestion');

            // custom route for store question exam
            Route::post('/exams/{exam}/questions/store', [App\Http\Controllers\Admin\ExamController::class, 'storeQuestion'])->name('admin.exams.storeQuestion');

            // custom route for edit question exam
            Route::get('/exams/{exam}/questions/{question}/edit', [App\Http\Controllers\Admin\ExamController::class, 'editQuestion'])->name('admin.exams.editQuestion');

            // custom route for update question exam
            Route::put('/exams/{exam}/questions/{question}/update', [App\Http\Controllers\Admin\ExamController::class, 'updateQuestion'])->name('admin.exams.updateQuestion');

            // custom route for destroy question exam
            Route::delete('/exams/{exam}/questions/{question}/destroy', [App\Http\Controllers\Admin\ExamController::class, 'destroyQuestion'])->name('admin.exams.destroyQuestion');

            // route student import
            Route::get('/exams/{exam}/questions/import', [App\Http\Controllers\Admin\ExamController::class, 'import'])->name('admin.exam.questionImport');

            // route student import preview
            Route::post('/exams/{exam}/questions/import/preview', [App\Http\Controllers\Admin\ExamController::class, 'previewImport'])->name('admin.exam.questionImportPreview');

            // route student import
            Route::post('/exams/{exam}/questions/import', [App\Http\Controllers\Admin\ExamController::class, 'storeImport'])->name('admin.exam.questionStoreImport');

            // route resource exam_sessions
            Route::resource('/exam_sessions', ExamSessionController::class, ['as' => 'admin']);

            // route question bank
            Route::get('/question-bank', QuestionBankController::class)->name('admin.question_bank.index');

            // route remedial / makeup sessions
            Route::get('/remedial-sessions/create', [RemedialSessionController::class, 'create'])->name('admin.remedial_sessions.create');
            Route::post('/remedial-sessions', [RemedialSessionController::class, 'store'])->name('admin.remedial_sessions.store');

            // route copy question bank item to exam
            Route::post('/question-bank/{question}/copy', [QuestionBankController::class, 'copy'])->name('admin.question_bank.copy');

            // custom route for enrolle create
            Route::get('/exam_sessions/{exam_session}/enrolle/create', [ExamSessionController::class, 'createEnrolle'])->name('admin.exam_sessions.createEnrolle');

            // custom route for enrolle store
            Route::post('/exam_sessions/{exam_session}/enrolle/store', [ExamSessionController::class, 'storeEnrolle'])->name('admin.exam_sessions.storeEnrolle');

            // custom route for enrolle destroy
            Route::delete('/exam_sessions/{exam_session}/enrolle/{exam_group}/destroy', [ExamSessionController::class, 'destroyEnrolle'])->name('admin.exam_sessions.destroyEnrolle');

            // route grade essay answer
            Route::put('/reports/answers/{answer}/grade', [ReportController::class, 'gradeAnswer'])->name('admin.reports.answers.grade');

            // route publish grade result
            Route::put('/reports/grades/{grade}/publish', [ReportController::class, 'publishGrade'])->name('admin.reports.grades.publish');

            // route unpublish grade result
            Route::put('/reports/grades/{grade}/unpublish', [ReportController::class, 'unpublishGrade'])->name('admin.reports.grades.unpublish');

            // route reset grade attempt for remedial
            Route::put('/reports/grades/{grade}/reset', [ReportController::class, 'resetGrade'])->name('admin.reports.grades.reset');

            // route index reports
            Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports.index');

            // route index reports filter
            Route::get('/reports/filter', [ReportController::class, 'filter'])->name('admin.reports.filter');

            // route index reports export
            Route::get('/reports/export', [ReportController::class, 'export'])->name('admin.reports.export');
            Route::post('/reports/export', [ReportController::class, 'export'])->name('admin.reports.export.store');
            Route::get('/export-jobs/{exportJob}/download', [ExportJobController::class, 'download'])->name('admin.export_jobs.download');

            // route grade answer review
            Route::get('/reports/grades/{grade}', [ReportController::class, 'showGrade'])->name('admin.reports.grades.show');
        });

            Route::middleware('admin.role:admin,teacher,proctor,super_admin')->group(function () {
                // route monitoring
                Route::get('/monitoring', MonitoringController::class)->name('admin.monitoring.index');
            });
        });
    });
});

// route homepage
Route::get('/', function () {

    // cek session student
    if (auth()->guard('student')->check()) {
        return redirect()->route('student.dashboard');
    }

    // return view login
    return Inertia::render('Student/Login/Index');
});

// login students
Route::post('/students/login', LoginController::class)->middleware('throttle:student-login')->name('student.login');

// prefix "student"
Route::prefix('student')->group(function () {

    // middleware "student"
    Route::group(['middleware' => 'student'], function () {

        // route dashboard
        Route::get('/dashboard', App\Http\Controllers\Student\DashboardController::class)->name('student.dashboard');

        // route exam confirmation
        Route::get('/exam-confirmation/{id}', [ExamController::class, 'confirmation'])->name('student.exams.confirmation');

        // route exam start
        Route::match(['get', 'post'], '/exam-start/{id}', [ExamController::class, 'startExam'])->name('student.exams.startExam');

        // route exam show
        Route::get('/exam/{id}/{page}', [ExamController::class, 'show'])->name('student.exams.show');

        // route exam update duration
        Route::put('/exam-duration/update/{grade_id}', [ExamController::class, 'updateDuration'])->name('student.exams.update_duration');

        // route anti cheat event
        Route::post('/exams/{grade}/anti-cheat-events', [ExamController::class, 'storeAntiCheatEvent'])->name('student.exams.antiCheatEvents.store');

        // route answer question
        Route::post('/exam-answer', [ExamController::class, 'answerQuestion'])->name('student.exams.answerQuestion');

        // route flag question
        Route::post('/exam-answer/flag', [ExamController::class, 'toggleFlagQuestion'])->name('student.exams.toggleFlag');

        // route exam end
        Route::post('/exam-end', [ExamController::class, 'endExam'])->name('student.exams.endExam');

        // route exam result
        Route::get('/exam-result/{exam_group_id}', [ExamController::class, 'resultExam'])->name('student.exams.resultExam');
    });

});
