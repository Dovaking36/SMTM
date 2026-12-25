<?php

use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CompanyDepartmentController;
use App\Http\Controllers\CompanyDictionaryController;
use App\Http\Controllers\CompanySlaController;
use App\Http\Controllers\CompanyUserController;
use App\Http\Controllers\KnowledgeBaseController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tickets');
Route::get('/kolya', fn () => 'коля лох')->name('kolya');
Route::post('/payments/yookassa/webhook', [PaymentController::class, 'webhook'])->name('payment.webhook');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::post('/payments/yookassa', [PaymentController::class, 'create'])->name('payment.create');
    Route::get('/payments/yookassa/return', [PaymentController::class, 'return'])->name('payment.return');
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::get('/account', function () {
    return view('account.no-company');
})->middleware(['auth', 'verified', 'tenant'])->name('account.no-company');

Route::middleware(['auth', 'verified', 'tenant'])->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/edit', [TicketController::class, 'edit'])->name('tickets.edit');
    Route::patch('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
    Route::patch('/tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');
    Route::patch('/tickets/{ticket}/status', [TicketController::class, 'updateStatus'])->name('tickets.status');
    Route::post('/tickets/{ticket}/comments', [TicketController::class, 'storeComment'])->name('tickets.comments');
    Route::post('/tickets/{ticket}/attachments', [TicketController::class, 'storeAttachment'])->name('tickets.attachments.store');
    Route::get('/attachments/{attachment}', [TicketController::class, 'downloadAttachment'])->name('attachments.show');

    Route::get('/kb', [KnowledgeBaseController::class, 'index'])->name('kb.index');
    Route::get('/kb/manage', [KnowledgeBaseController::class, 'manage'])->name('kb.manage');
    Route::get('/kb/manage/create', [KnowledgeBaseController::class, 'create'])->name('kb.create');
    Route::post('/kb/manage', [KnowledgeBaseController::class, 'store'])->name('kb.store');
    Route::get('/kb/{article}', [KnowledgeBaseController::class, 'show'])->name('kb.show');
    Route::get('/kb/{article}/edit', [KnowledgeBaseController::class, 'edit'])->name('kb.edit');
    Route::patch('/kb/{article}', [KnowledgeBaseController::class, 'update'])->name('kb.update');
    Route::patch('/kb/{article}/publish', [KnowledgeBaseController::class, 'publish'])->name('kb.publish');

    Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::get('/companies/create', [CompanyController::class, 'create'])->name('companies.create');
    Route::post('/companies', [CompanyController::class, 'store'])->name('companies.store');
    Route::get('/companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
    Route::get('/companies/{company}/edit', [CompanyController::class, 'edit'])->name('companies.edit');
    Route::patch('/companies/{company}', [CompanyController::class, 'update'])->name('companies.update');

    Route::get('/companies/{company}/users', [CompanyUserController::class, 'index'])->name('companies.users');
    Route::post('/companies/{company}/users', [CompanyUserController::class, 'store'])->name('companies.users.store');
    Route::patch('/companies/{company}/users/{userId}', [CompanyUserController::class, 'updateRole'])->name('companies.users.update');
    Route::patch('/companies/{company}/users/{userId}/active', [CompanyUserController::class, 'toggleActive'])->name('companies.users.active');
    Route::delete('/companies/{company}/users/{userId}', [CompanyUserController::class, 'destroy'])->name('companies.users.destroy');
    Route::post('/company/switch', [CompanyUserController::class, 'switchCompany'])->name('company.switch');

    Route::get('/companies/{company}/departments', [CompanyDepartmentController::class, 'index'])->name('companies.departments');
    Route::post('/companies/{company}/departments', [CompanyDepartmentController::class, 'store'])->name('companies.departments.store');
    Route::patch('/companies/{company}/departments/{department}', [CompanyDepartmentController::class, 'update'])->name('companies.departments.update');

    Route::get('/companies/{company}/statuses', [CompanyDictionaryController::class, 'statuses'])->name('companies.statuses');
    Route::post('/companies/{company}/statuses', [CompanyDictionaryController::class, 'storeStatus'])->name('companies.statuses.store');
    Route::patch('/companies/{company}/statuses/{status}', [CompanyDictionaryController::class, 'updateStatus'])->name('companies.statuses.update');

    Route::get('/companies/{company}/priorities', [CompanyDictionaryController::class, 'priorities'])->name('companies.priorities');
    Route::post('/companies/{company}/priorities', [CompanyDictionaryController::class, 'storePriority'])->name('companies.priorities.store');
    Route::patch('/companies/{company}/priorities/{priority}', [CompanyDictionaryController::class, 'updatePriority'])->name('companies.priorities.update');

    Route::get('/companies/{company}/categories', [CompanyDictionaryController::class, 'categories'])->name('companies.categories');
    Route::post('/companies/{company}/categories', [CompanyDictionaryController::class, 'storeCategory'])->name('companies.categories.store');
    Route::patch('/companies/{company}/categories/{category}', [CompanyDictionaryController::class, 'updateCategory'])->name('companies.categories.update');

    Route::get('/companies/{company}/sla-policies', [CompanySlaController::class, 'index'])->name('companies.sla');
    Route::post('/companies/{company}/sla-policies', [CompanySlaController::class, 'store'])->name('companies.sla.store');
    Route::patch('/companies/{company}/sla-policies/{slaPolicy}', [CompanySlaController::class, 'update'])->name('companies.sla.update');

    Route::redirect('/admin', '/admin/tickets');
    Route::get('/admin/tickets', [AdminTicketController::class, 'index'])->name('admin.tickets.index');
    Route::get('/admin/tickets/{ticket}', [AdminTicketController::class, 'show'])->name('admin.tickets.show');
    Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::patch('/admin/users/{user}', [AdminUserController::class, 'updateRole'])->name('admin.users.update');
    Route::patch('/admin/users/{user}/company', [AdminUserController::class, 'updateCompany'])->name('admin.users.company');
});
