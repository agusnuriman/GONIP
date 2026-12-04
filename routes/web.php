<?php

use App\Http\Controllers\Admin\ExamGroupController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\PassingGradeController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\ReleaseGradeController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\Exam\ConnectionController;
use App\Http\Controllers\Exam\EndController;
use App\Http\Controllers\Exam\SectionController;
use App\Http\Controllers\Exam\ShowController as ExamShowController;
use App\Http\Controllers\Exam\StartController;
use App\Http\Controllers\Exam\ToleranceController;
use App\Http\Controllers\Exam\UnblockedController;
use App\Http\Controllers\Grade\PdfController;
use App\Http\Controllers\Grade\RankController;
use App\Http\Controllers\Grade\ReviewController;
use App\Http\Controllers\User\DashboardController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Home', ['greeting' => 'GONIP']);

// Heartbeat koneksi client — publik, throttle 30/menit.
Route::get('/check-connection', ConnectionController::class)
    ->middleware('throttle:30,1')->name('check-connection');

// Halaman auth (GET) — form POST-nya ditangani invokable controller yang sama.
Route::get('/login', [LoginController::class, 'page'])->middleware('guest')->name('login.page');
Route::post('/login', LoginController::class)->middleware('throttle:auth-slow')->name('login');
Route::get('/register', [RegisterController::class, 'page'])->middleware('guest')->name('register.page');
Route::post('/register', RegisterController::class)->middleware('throttle:auth-slow')->name('register');
Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

Route::get('/email/verify', [VerificationController::class, 'notice'])
    ->middleware('auth')->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
    ->middleware(['auth', 'signed'])->name('verification.verify');
Route::post('/email/verification-notification', [VerificationController::class, 'resend'])
    ->middleware(['auth', 'throttle:6,1'])->name('verification.send');

Route::get('/user/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('user.dashboard');

// Sesi ujian
Route::middleware(['auth'])->group(function () {
    Route::get('/user/exam-groups/{examGroup}', ExamShowController::class)
        ->middleware('verified')
        ->name('exam.show');
    Route::post('/user/exam-groups/{examGroup}/start', StartController::class)->name('exam.start');
    Route::get('/user/exams/{exam}/grades/{grade}/sections/{n}', [SectionController::class, 'show'])
        ->whereNumber('n')->name('exam.section');
    Route::post('/user/exams/{exam}/grades/{grade}/decrement-tolerance', ToleranceController::class)
        // jendela 60 detik di controller menolak jawaban ganda; ember ini yang menahan
        // script pemukul terus-menerus, dan hanya aktif kalau ip() alamat pengunjung
        // sungguhan — karena itu TRUSTED_PROXIES harus diset saat deploy.
        ->middleware('throttle:tolerance-guard')
        ->name('exam.tolerance');
    Route::get('/user/exam-groups/{examGroup}/grades/{grade}/unblocked', UnblockedController::class)
        ->name('exam.unblocked');
    Route::post('/user/exams/{exam}/grades/{grade}/exam-end', [EndController::class, 'store'])
        ->name('exam.end');
    Route::get('/user/grades/{grade}', [ReviewController::class, 'show'])
        ->name('grade.show');
    Route::get('/user/grades/{grade}/questions', [ReviewController::class, 'questions'])
        ->name('grade.questions');
    Route::get('/user/grades/{grade}/download-pdf', PdfController::class)
        ->name('grade.pdf');
    Route::get('/user/exam-groups/{examGroup}/ranking', RankController::class)
        ->name('exam-groups.ranking');
});

// Admin: halaman TOTP hanya gate role (mode 'role') supaya tidak loop redirect.
// Enable dibatasi 5/menit: tanpa ini kode 6 angka bisa ditebak tanpa batas.
Route::middleware(['auth', 'admin:role'])->prefix('/admin/two-factor')->group(function () {
    Route::get('/setup', [TwoFactorController::class, 'setup'])->name('admin.two-factor.setup');
    Route::post('/enable', [TwoFactorController::class, 'enable'])->middleware('throttle:5,1')->name('admin.two-factor.enable');
});

Route::middleware(['auth', 'admin'])->prefix('/admin')->group(function () {
    Route::redirect('/', '/admin/questions');
    Route::get('/questions', [QuestionController::class, 'index'])->name('admin.questions.index');
    Route::post('/questions', [QuestionController::class, 'store'])->name('admin.questions.store');
    Route::get('/questions/{question}/edit', [QuestionController::class, 'edit'])->name('admin.questions.edit');
    Route::put('/questions/{question}', [QuestionController::class, 'update'])->name('admin.questions.update');
    Route::put('/questions/{question}/status', [QuestionController::class, 'status'])->name('admin.questions.status');
    Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])->name('admin.questions.destroy');
    Route::get('/import', [ImportController::class, 'form'])->name('admin.import.form');
    Route::post('/import', [ImportController::class, 'store'])->name('admin.import.store');
    Route::get('/exam-groups', [ExamGroupController::class, 'index'])->name('admin.exam-groups.index');
    Route::put('/exam-groups/{examGroup}', [ExamGroupController::class, 'update'])->name('admin.exam-groups.update');
    Route::get('/passing-grades', [PassingGradeController::class, 'index'])->name('admin.passing-grades.index');
    Route::put('/passing-grades/{passingGrade}', [PassingGradeController::class, 'update'])->name('admin.passing-grades.update');
    Route::post('/grades/{grade}/release', ReleaseGradeController::class)
        ->name('admin.grades.release');
});
