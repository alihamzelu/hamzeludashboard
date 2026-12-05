<?php

namespace App\Providers;

use App\Models\Project;
use App\Models\Task;
use App\Models\ProjectInvitation;
use App\Models\Question;
use App\Policies\QuestionPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\TeamInvitationPolicy;
use App\Policies\TaskPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(ProjectInvitation::class, TeamInvitationPolicy::class);
        Gate::policy(Question::class, QuestionPolicy::class);
    }
}