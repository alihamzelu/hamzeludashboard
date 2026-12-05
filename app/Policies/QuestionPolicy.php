<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Question;
use App\Models\User;

class QuestionPolicy
{
    public function ask(User $user, Project $project): bool
    {
        return (int) $project->owner_id !== (int) $user->id
            && $project->members()
                ->where('users.id', $user->id)
                ->exists();
    }

    public function view(User $user, Question $question): bool
    {
        return (int) $question->user_id === (int) $user->id
            || Question::userIsStaff($user, $question->project);
    }

    public function reply(User $user, Question $question): bool
    {
        if ($question->isClosed()) {
            return false;
        }

        return (int) $question->user_id === (int) $user->id
            || Question::userIsStaff($user, $question->project);
    }

    public function close(User $user, Question $question): bool
    {
        return ! $question->isClosed()
            && (int) $question->user_id === (int) $user->id;
    }

    public function reopen(User $user, Question $question): bool
    {
        return $question->isClosed()
            && (int) $question->user_id === (int) $user->id;
    }
}
