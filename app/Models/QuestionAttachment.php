<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Number;

class QuestionAttachment extends Model
{
    /** Image types that are safe to display inline in the browser. */
    public const INLINE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    ];

    protected $fillable = [
        'question_id',
        'question_reply_id',
        'path',
        'original_name',
        'mime_type',
        'size',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function reply(): BelongsTo
    {
        return $this->belongsTo(QuestionReply::class, 'question_reply_id');
    }

    public function isImage(): bool
    {
        return in_array($this->mime_type, self::INLINE_MIMES, true);
    }

    public function getFormattedSizeAttribute(): string
    {
        return Number::fileSize((int) $this->size, precision: 1);
    }
}
