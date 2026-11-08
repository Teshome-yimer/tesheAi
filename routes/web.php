<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\Student\CourseViewerController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\Student\FileController;
use App\Models\Order;

// Chatbot
Route::post('/chatbot', [ChatbotController::class, 'handleChat'])->name('chatbot');

// Sitemap
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Chapa callback (no CSRF)
Route::match(['get', 'post'], '/payment/chapa/callback', [PaymentController::class, 'chapaCallback'])
    ->name('payment.chapa.callback')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// Chapa Return (ከ auth ግሩፕ ውጭ መሆን አለበት - ክፍያ ፈጽሞ ሲመለስ ሰሽን እንዳይጠፋ)
Route::get('/payment/chapa/return/{order}', [PaymentController::class, 'chapaReturn'])->name('payment.chapa.return');

// Order Status API (ለ ዌይት ፔጅ ፖሊንግ የሚያገለግል)
Route::get('/order/{order}/status', function (Order $order) {
    return response()->json([
        'status' => $order->status
    ]);
});

// Public Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/course/{slug}', [CourseController::class, 'show'])->name('course.show');

Route::view('/privacy-policy', 'privacy')->name('privacy');
Route::view('/terms', 'terms')->name('terms');
Route::view('/contact', 'contact')->name('contact');

// Auth Routes (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');
    
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);

    // Social Auth
    Route::get('/auth/google', [\App\Http\Controllers\Auth\SocialAuthController::class, 'googleRedirect'])->name('auth.google');
    Route::get('/auth/google/callback', [\App\Http\Controllers\Auth\SocialAuthController::class, 'googleCallback'])->name('auth.google.callback');
    Route::get('/auth/github', [\App\Http\Controllers\Auth\SocialAuthController::class, 'githubRedirect'])->name('auth.github');
    Route::get('/auth/github/callback', [\App\Http\Controllers\Auth\SocialAuthController::class, 'githubCallback'])->name('auth.github.callback');

    // Password Reset
    Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');
});

// Logout Routes
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');
Route::middleware('auth')->get('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/login');
})->name('logout.get');

// Checkout (requires auth) - (Chapa return ከዚህ ውጭ ወጥቷል)
Route::middleware('auth')->group(function () {
    Route::get('/checkout/{slug}', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('/coupon/apply', [CheckoutController::class, 'applyCoupon'])->name('coupon.apply');
    Route::post('/payment/chapa/initiate', [PaymentController::class, 'chapaInitiate'])->name('payment.chapa.initiate');
    Route::post('/payment/stripe/intent', [PaymentController::class, 'stripeIntent'])->name('payment.stripe.intent');
    Route::get('/payment/stripe/success', [PaymentController::class, 'stripeSuccess'])->name('payment.stripe.success');
});

// Free PDF documents
Route::middleware('auth')->prefix('documents')->name('documents.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Student\DocumentController::class, 'index'])->name('index');
    Route::get('/{document}/read', [\App\Http\Controllers\Student\DocumentController::class, 'read'])->name('read');
    Route::get('/{document}/view', [\App\Http\Controllers\Student\DocumentController::class, 'view'])->name('view');
    Route::get('/{document}/download', [\App\Http\Controllers\Student\DocumentController::class, 'download'])->name('download');
});
// 👇 2. ይህንን አዲስ ራውት እዚህ ጋር ጨምረው
Route::middleware(['auth'])->group(function () {
    // የቀደመውም ሆነ አዲሱ Blade ቪው እንዳይበላሽ ሁለቱንም ስሞች መደገፍ ይቻላል
    Route::get('/student/files/{file}/download', [FileController::class, 'download'])
        ->name('files.download');
});
// Online quizzes
Route::middleware('auth')->prefix('quizzes')->name('quizzes.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Student\QuizController::class, 'index'])->name('index');
    Route::get('/{quiz}/take', [\App\Http\Controllers\Student\QuizController::class, 'take'])->name('take');
    Route::post('/{quiz}/question/{question}/check', [\App\Http\Controllers\Student\QuizController::class, 'check'])->name('question.check');
    Route::post('/{quiz}/submit', [\App\Http\Controllers\Student\QuizController::class, 'submit'])->name('submit');
    Route::get('/result/{attempt}', [\App\Http\Controllers\Student\QuizController::class, 'result'])->name('result');
});

// Student area
Route::middleware('auth')->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/course/{slug}', [CourseViewerController::class, 'show'])->name('course');
    Route::post('/progress/complete', [CourseViewerController::class, 'markComplete'])->name('progress.complete');
    Route::post('/progress/update', [CourseViewerController::class, 'updateProgress'])->name('progress.update');
    Route::get('/video/{lesson}', [\App\Http\Controllers\Admin\VideoController::class, 'stream'])->name('video.stream');
});

// Lesson viewer
Route::prefix('student')->name('student.')->group(function () {
    Route::get('/lesson/{courseSlug}/{lessonSlug}', [CourseViewerController::class, 'lesson'])->name('lesson');
});

// Admin auth
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => auth()->check() && auth()->user()->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('admin.login'));
    Route::get('/login', [Admin\AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [Admin\AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout')->middleware('auth');
});

Route::middleware('auth')->get('/admin/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect()->route('admin.login');
})->name('admin.logout.get');

// Admin area
Route::middleware([\App\Http\Middleware\AdminMiddleware::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // Courses
    Route::get('/courses', [Admin\CourseController::class, 'index'])->name('courses.index');
    Route::get('/courses/create', [Admin\CourseController::class, 'create'])->name('courses.create');
    Route::post('/courses', [Admin\CourseController::class, 'store'])->name('courses.store');
    Route::get('/courses/{course}/edit', [Admin\CourseController::class, 'edit'])->name('courses.edit');
    Route::put('/courses/{course}', [Admin\CourseController::class, 'update'])->name('courses.update');
    Route::delete('/courses/{course}', [Admin\CourseController::class, 'destroy'])->name('courses.destroy');
    Route::post('/courses/{course}/toggle-publish', [Admin\CourseController::class, 'togglePublish'])->name('courses.toggle-publish');

    // Course Content
    Route::get('/courses/{course}/content', [Admin\ContentController::class, 'manage'])->name('courses.content');
    Route::post('/courses/{course}/sections', [Admin\ContentController::class, 'storeSection'])->name('sections.store');
    Route::put('/sections/{section}', [Admin\ContentController::class, 'updateSection'])->name('sections.update');
    Route::delete('/sections/{section}', [Admin\ContentController::class, 'destroySection'])->name('sections.destroy');
    Route::post('/sections/{section}/lessons', [Admin\ContentController::class, 'storeLesson'])->name('lessons.store');
    Route::put('/lessons/{lesson}', [Admin\ContentController::class, 'updateLesson'])->name('lessons.update');
    Route::delete('/lessons/{lesson}', [Admin\ContentController::class, 'destroyLesson'])->name('lessons.destroy');

    // Orders & Students
    Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/students', [Admin\StudentController::class, 'index'])->name('students.index');
    Route::post('/users', [Admin\StudentController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [Admin\StudentController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [Admin\StudentController::class, 'destroy'])->name('users.destroy');
    Route::get('/students/enroll', [Admin\StudentController::class, 'enrollForm'])->name('students.enroll-form');
    Route::post('/students/enroll', [Admin\StudentController::class, 'enroll'])->name('students.enroll');

    // File Manager & Documents & Quizzes & Videos & Coupons
    Route::get('/courses/{course}/files', [Admin\FileController::class, 'index'])->name('courses.files');
    Route::post('/lessons/{lesson}/files', [Admin\FileController::class, 'upload'])->name('lessons.files.upload');
    Route::delete('/files/{file}', [Admin\FileController::class, 'destroy'])->name('files.destroy');
    Route::post('/files/{file}/toggle-free', [Admin\FileController::class, 'toggleFree'])->name('files.toggle-free');

    Route::get('/documents', [Admin\DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [Admin\DocumentController::class, 'store'])->name('documents.store');
    Route::put('/documents/{document}', [Admin\DocumentController::class, 'update'])->name('documents.update');
    Route::post('/documents/{document}/toggle-publish', [Admin\DocumentController::class, 'togglePublish'])->name('documents.toggle-publish');
    Route::delete('/documents/{document}', [Admin\DocumentController::class, 'destroy'])->name('documents.destroy');

    Route::get('/quizzes', [Admin\QuizController::class, 'index'])->name('quizzes.index');
    Route::post('/quizzes', [Admin\QuizController::class, 'store'])->name('quizzes.store');
    Route::put('/quizzes/{quiz}', [Admin\QuizController::class, 'update'])->name('quizzes.update');
    Route::post('/quizzes/{quiz}/toggle-publish', [Admin\QuizController::class, 'togglePublish'])->name('quizzes.toggle-publish');
    Route::delete('/quizzes/{quiz}', [Admin\QuizController::class, 'destroy'])->name('quizzes.destroy');
    Route::get('/quizzes/{quiz}/questions', [Admin\QuizController::class, 'questions'])->name('quizzes.questions');
    Route::post('/quizzes/{quiz}/questions', [Admin\QuizController::class, 'storeQuestion'])->name('quizzes.questions.store');
    Route::put('/quiz-questions/{question}', [Admin\QuizController::class, 'updateQuestion'])->name('quizzes.questions.update');
    Route::delete('/quiz-questions/{question}', [Admin\QuizController::class, 'destroyQuestion'])->name('quizzes.questions.destroy');

    Route::post('/lessons/{lesson}/video', [Admin\VideoController::class, 'upload'])->name('lessons.video.upload');
    Route::delete('/lessons/{lesson}/video', [Admin\VideoController::class, 'delete'])->name('lessons.video.delete');

    Route::get('/coupons', [Admin\CouponController::class, 'index'])->name('coupons.index');
    Route::get('/coupons/create', [Admin\CouponController::class, 'create'])->name('coupons.create');
    Route::post('/coupons', [Admin\CouponController::class, 'store'])->name('coupons.store');
    Route::get('/coupons/{coupon}/edit', [Admin\CouponController::class, 'edit'])->name('coupons.edit');
    Route::put('/coupons/{coupon}', [Admin\CouponController::class, 'update'])->name('coupons.update');
    Route::delete('/coupons/{coupon}', [Admin\CouponController::class, 'destroy'])->name('coupons.destroy');
});

// Storage Route
Route::get('/storage/{dir}/{filename}', function ($dir, $filename) {
    $safe_dir = basename($dir);
    $safe_filename = basename($filename);

    $path = storage_path('app/public/' . $safe_dir . '/' . $safe_filename);

    if (!file_exists($path)) {
        $path = storage_path('app/' . $safe_dir . '/' . $safe_filename);
    }

    if (!file_exists($path)) {
        abort(404, 'File not found.');
    }

    if (!is_readable($path)) {
        Log::error("File exists but is not readable: " . $path);
        abort(500, 'File permission error.');
    }

    return response()->file($path, [
        'Access-Control-Allow-Origin' => '*',
        'Access-Control-Allow-Methods' => 'GET, OPTIONS',
        'Access-Control-Allow-Headers' => 'Content-Type',
    ]);
});

// Manifest Route
Route::get('/images/site.webmanifest', function () {
    $manifestData = [
        "name" => "TesheAi Academy",
        "short_name" => "TesheAi",
        "icons" => [
            [
                "src" => "/android-chrome-192x192.png",
                "sizes" => "192x192",
                "type" => "image/png"
            ],
            [
                "src" => "/android-chrome-512x512.png",
                "sizes" => "512x512",
                "type" => "image/png"
            ]
        ],
        "theme_color" => "#ffffff",
        "background_color" => "#ffffff",
        "display" => "standalone"
    ];

    return response()->json($manifestData)
        ->header('Content-Type', 'application/manifest+json')
        ->header('Access-Control-Allow-Origin', '*');
});
