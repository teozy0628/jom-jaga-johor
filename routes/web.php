<?php

use App\Http\Controllers\Admin\AttractionManagementController;
use App\Http\Controllers\Admin\AuthorityManagementController;
use App\Http\Controllers\Admin\CategoryManagementController;
use App\Http\Controllers\Admin\ComplaintManagementController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\AttractionDirectoryController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');
Route::post('/chatbot/message', [ChatbotController::class, 'message'])->name('chatbot.message');
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/track', [ComplaintController::class, 'track'])->name('complaints.track');
Route::get('/attractions', [AttractionDirectoryController::class, 'index'])->name('attractions.index');
Route::get('/attractions/{attraction}', [AttractionDirectoryController::class, 'show'])->name('attractions.show');

/*
|--------------------------------------------------------------------------
| Authentication (Guest)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

/*
|--------------------------------------------------------------------------
| Authenticated User Portal (Tourists / Residents / Officers)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [AuthController::class, 'showProfile'])->name('profile');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');

    // Complaint Management (Citizen / Tourist)
    Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/complaints/ai-analyze', [ComplaintController::class, 'analyzeWithAi'])->name('complaints.ai_analyze');
    Route::post('/complaints/check-duplicates', [ComplaintController::class, 'checkDuplicates'])->name('complaints.check_duplicates');
    Route::post('/complaints', [ComplaintController::class, 'store'])->name('complaints.store');
    Route::post('/chatbot/report', [ChatbotController::class, 'submitComplaint'])->name('chatbot.report');
    Route::get('/complaints/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');

    // In-App Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read_all');
});

/*
|--------------------------------------------------------------------------
| Administrative Routes (Tourism Officer / Authority Officer)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Complaint Review & Management
    Route::get('/complaints', [ComplaintManagementController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/export/csv', [ComplaintManagementController::class, 'exportCsv'])->name('complaints.export.csv');
    Route::post('/complaints/batch-triage', [ComplaintManagementController::class, 'batchAiTriage'])->name('complaints.batch_triage');
    Route::get('/complaints/{complaint}', [ComplaintManagementController::class, 'show'])->name('complaints.show');
    Route::post('/complaints/{complaint}/assign', [ComplaintManagementController::class, 'assignAuthority'])->name('complaints.assign');
    Route::post('/complaints/{complaint}/status', [ComplaintManagementController::class, 'updateStatus'])->name('complaints.status');
    Route::post('/complaints/{complaint}/ai-triage', [ComplaintManagementController::class, 'runAiTriage'])->name('complaints.ai_triage');

    // Resource Management
    Route::resource('attractions', AttractionManagementController::class)->except(['show', 'create', 'edit']);
    Route::resource('authorities', AuthorityManagementController::class)->except(['show', 'create', 'edit']);
    Route::resource('categories', CategoryManagementController::class)->except(['show', 'create', 'edit']);
});
