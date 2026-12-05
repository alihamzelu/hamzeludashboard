<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectInvitationController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\QuestionInboxController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskMessageController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'home'])->name('home');

/*
|--------------------------------------------------------------------------
| Profile (auth only — users can manage their account before verifying email)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Authenticated + verified routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    Route::patch('/settings/notifications', [ProfileController::class, 'updateNotifications'])
        ->name('profile.notifications');

    // Messages
    Route::controller(MessageController::class)->prefix('messages')->name('messages.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'storeConversation')->name('storeConversation');
        Route::get('/{conversation}', 'show')->name('show');
        Route::post('/{conversation}', 'store')->name('store');
    });

    // Questions & answers
    // (fixed paths such as /manage and /attachments must stay above /{question})
    Route::prefix('questions')->name('questions.')->group(function () {
        Route::get('/manage', [QuestionInboxController::class, 'index'])->name('manage');

        Route::controller(QuestionController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
            Route::get('/attachments/{attachment}', 'attachment')->name('attachments.show');
            Route::get('/{question}', 'show')->name('show');
            Route::post('/{question}/replies', 'reply')->middleware('throttle:30,1')->name('replies.store');
            Route::patch('/{question}/close', 'close')->name('close');
            Route::patch('/{question}/reopen', 'reopen')->name('reopen');
        });
    });

    // Team
    Route::controller(TeamController::class)->prefix('team')->name('team.')->group(function () {
        Route::get('/', 'index')->name('index');
    });

    Route::controller(TeamController::class)->prefix('team')->name('teams.')->group(function () {
        Route::post('/{user}/add-to-project', 'addToProject')->name('addToProject');
        Route::get('/{user}/edit', 'edit')->name('edit');
        Route::patch('/{user}', 'update')->name('update');
        Route::put('/{user}/password', 'updatePassword')->name('password.update');
    });

    // Calendar
    Route::controller(CalendarController::class)->prefix('calendar')->name('calendar.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/events', 'store')->name('events.store');
        Route::put('/events/{event}', 'update')->name('events.update');
        Route::delete('/events/{event}', 'destroy')->name('events.destroy');
    });

    // Tasks (cross-project views)
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
    Route::post('/tasks', [TaskController::class, 'storeMultiple'])->name('tasks.store');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.update-status');
    Route::post('/tasks/{task}/messages', [TaskMessageController::class, 'store'])->name('tasks.messages.store');

    // Projects
    Route::resource('projects', ProjectController::class);
    Route::resource('projects.tasks', TaskController::class)
        ->except(['show'])
        ->scoped();

    // Project members
    Route::post('/projects/{project}/members/create-user', [ProjectMemberController::class, 'createUser'])
        ->name('projects.members.create-user');
    Route::patch('/projects/{project}/members/{user}/role', [ProjectInvitationController::class, 'changeMemberRole'])
        ->name('projects.members.change-role');
    Route::delete('/projects/{project}/members/{user}', [ProjectInvitationController::class, 'destroy'])
        ->name('projects.members.destroy');

    // Invitations
    Route::post('/projects/{project}/invitations', [ProjectInvitationController::class, 'store'])
        ->name('projects.invitations.store');
    Route::get('/invitations', [ProjectInvitationController::class, 'index'])->name('invitations.index');
    Route::patch('/invitations/{invitation}/accept', [ProjectInvitationController::class, 'accept'])
        ->name('invitations.accept');
    Route::patch('/invitations/{invitation}/reject', [ProjectInvitationController::class, 'reject'])
        ->name('invitations.reject');

    // Notifications (read-all must come before the {notification} routes)
    Route::controller(NotificationController::class)->prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::patch('/read-all', 'readAll')->name('readAll');
        Route::patch('/{notification}/read', 'markAsRead')->name('markAsRead');
        Route::get('/{notification}/open', 'open')->name('open');
    });
});

require __DIR__.'/auth.php';
