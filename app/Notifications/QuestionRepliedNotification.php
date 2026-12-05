<?php

namespace App\Notifications;

use App\Models\Question;
use App\Models\QuestionReply;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class QuestionRepliedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Question $question,
        public QuestionReply $reply,
        public bool $forStaff = false
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $sender = $this->reply->user;

        return [
            'type' => 'question_reply',
            'title' => 'پاسخ جدید',
            'message' => ($sender?->name ?? 'یکی از اعضا')
                . " به پرسش «{$this->question->subject}» پاسخ داد.",
            'url' => route('questions.show', array_filter([
                'question' => $this->question,
                'from' => $this->forStaff ? 'manage' : null,
            ])),
            'question_id' => $this->question->id,
        ];
    }
}
