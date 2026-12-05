<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Question extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_ANSWERED = 'answered';
    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_ANSWERED,
        self::STATUS_CLOSED,
    ];

    protected $fillable = [
        'uid',
        'project_id',
        'user_id',
        'subject',
        'body',
        'status',
        'last_activity_at',
        'answered_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'last_activity_at' => 'datetime',
            'answered_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Question $question) {
            do {
                $uid = str()->random(32);
            } while (static::where('uid', $uid)->exists());

            $question->uid = $uid;
            $question->last_activity_at ??= now();
        });

        // Remove stored files when a question is deleted through Eloquent.
        static::deleting(function (Question $question) {
            Storage::disk(config('questions.disk'))->deleteDirectory('questions/' . $question->id);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uid';
    }

    /* ------------------------------------------------------------------ */
    /* Relations                                                          */
    /* ------------------------------------------------------------------ */

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** The member who asked the question. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(QuestionReply::class)->orderBy('created_at');
    }

    /** Attachments of the question itself (not of its replies). */
    public function attachments(): HasMany
    {
        return $this->hasMany(QuestionAttachment::class)->whereNull('question_reply_id');
    }

    /* ------------------------------------------------------------------ */
    /* Staff helpers (project owner + project managers)                   */
    /* ------------------------------------------------------------------ */

    /** Projects that the user owns or manages. */
    public static function staffProjectsQuery(User $user): Builder
    {
        return Project::query()->where(function ($query) use ($user) {
            $query->where('projects.owner_id', $user->id)
                ->orWhereHas('members', function ($members) use ($user) {
                    $members->where('users.id', $user->id)
                        ->where('project_members.role', 'manager');
                });
        });
    }

    /** Projects in which the user may ask questions (any membership, not the owner). */
    public static function askableProjectsQuery(User $user): Builder
    {
        return Project::query()
            ->where('projects.owner_id', '!=', $user->id)
            ->whereHas('members', fn ($members) => $members->where('users.id', $user->id));
    }

    public static function userIsStaff(User $user, Project $project): bool
    {
        if ((int) $project->owner_id === (int) $user->id) {
            return true;
        }

        return $project->members()
            ->where('users.id', $user->id)
            ->wherePivot('role', 'manager')
            ->exists();
    }

    /** Owner + managers of the project (the people who answer questions). */
    public static function staffUsers(Project $project)
    {
        $managers = $project->members()
            ->wherePivot('role', 'manager')
            ->get();

        return collect([$project->owner])
            ->merge($managers)
            ->filter()
            ->unique('id')
            ->values();
    }

    /** Questions that belong to projects the user owns or manages. */
    public function scopeManagedBy(Builder $query, User $user): Builder
    {
        return $query->whereIn(
            'questions.project_id',
            static::staffProjectsQuery($user)->select('projects.id')
        );
    }

    /* ------------------------------------------------------------------ */
    /* Presentation helpers                                               */
    /* ------------------------------------------------------------------ */

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_ANSWERED => 'پاسخ داده شده',
            self::STATUS_CLOSED => 'بسته شده',
            default => 'در انتظار پاسخ',
        };
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }
}
