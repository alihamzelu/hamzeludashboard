<?php

namespace App\Notifications;

use App\Models\Question;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class NewQuestionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Question $question) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $asker = $this->question->user;
        $project = $this->question->project;

        return [
            'type' => 'question_new',
            'title' => 'پرسش جدید',
            'message' => ($asker?->name ?? 'یکی از اعضا')
                . " در پروژه «{$project->name}» پرسش جدیدی ثبت کرد: {$this->question->subject}",
            'url' => route('questions.show', ['question' => $this->question, 'from' => 'manage']),
            'question_id' => $this->question->id,
        ];
    }
}
