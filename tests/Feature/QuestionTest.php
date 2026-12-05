<?php

use App\Models\Project;
use App\Models\Question;
use App\Models\User;
use App\Notifications\NewQuestionNotification;
use App\Notifications\QuestionRepliedNotification;
use Illuminate\Support\Facades\Notification;

function createQuestionProject(User $owner, User $member): Project
{
    $project = Project::create([
        'name' => 'پروژه پرسش‌ها',
        'owner_id' => $owner->id,
        'status' => 'active',
    ]);

    $project->members()->attach($member->id, ['role' => 'member']);

    return $project;
}

function createQuestion(Project $project, User $asker, array $attributes = []): Question
{
    return Question::create([
        'project_id' => $project->id,
        'user_id' => $asker->id,
        'subject' => 'نیاز به راهنمایی',
        'body' => 'لطفاً درباره این بخش راهنمایی کنید.',
        ...$attributes,
    ]);
}

test('a project member can ask a question and the project owner is notified', function () {
    Notification::fake();

    $owner = User::factory()->create();
    $member = User::factory()->create();
    $project = createQuestionProject($owner, $member);

    $response = $this->actingAs($member)->post(route('questions.store'), [
        'project_id' => $project->id,
        'subject' => 'چگونه دسترسی بگیرم؟',
        'body' => 'برای این کار چه دسترسی‌ای لازم دارم؟',
    ]);

    $question = Question::firstOrFail();

    $response->assertRedirect(route('questions.show', $question));
    $this->assertDatabaseHas('questions', [
        'id' => $question->id,
        'project_id' => $project->id,
        'user_id' => $member->id,
        'status' => Question::STATUS_OPEN,
    ]);
    Notification::assertSentTo($owner, NewQuestionNotification::class);
});

test('only the asker and project staff can view a question', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();
    $project = createQuestionProject($owner, $member);
    $question = createQuestion($project, $member);

    $this->actingAs($member)
        ->get(route('questions.show', $question))
        ->assertOk();

    $this->actingAs($owner)
        ->get(route('questions.show', $question))
        ->assertOk();

    $this->actingAs($outsider)
        ->get(route('questions.show', $question))
        ->assertForbidden();
});

test('a staff reply answers the question and an asker follow-up reopens it', function () {
    Notification::fake();

    $owner = User::factory()->create();
    $member = User::factory()->create();
    $project = createQuestionProject($owner, $member);
    $question = createQuestion($project, $member);

    $this->actingAs($owner)
        ->post(route('questions.replies.store', $question), ['body' => 'دسترسی شما فعال شد.'])
        ->assertSessionHasNoErrors();

    $question->refresh();

    expect($question->status)->toBe(Question::STATUS_ANSWERED);
    $this->assertDatabaseHas('question_replies', [
        'question_id' => $question->id,
        'user_id' => $owner->id,
        'body' => 'دسترسی شما فعال شد.',
    ]);
    Notification::assertSentTo($member, QuestionRepliedNotification::class);

    $this->actingAs($member)
        ->post(route('questions.replies.store', $question), ['body' => 'سپاس، یک مورد دیگر هم دارم.'])
        ->assertSessionHasNoErrors();

    expect($question->refresh()->status)->toBe(Question::STATUS_OPEN);
    Notification::assertSentTo($owner, QuestionRepliedNotification::class);
});

test('only the asker can close and reopen a question', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $project = createQuestionProject($owner, $member);
    $question = createQuestion($project, $member);

    $this->actingAs($owner)
        ->patch(route('questions.close', $question))
        ->assertForbidden();

    $this->actingAs($member)
        ->patch(route('questions.close', $question))
        ->assertSessionHasNoErrors();

    expect($question->refresh()->status)->toBe(Question::STATUS_CLOSED);

    $this->actingAs($member)
        ->post(route('questions.replies.store', $question), ['body' => 'نباید ثبت شود.'])
        ->assertForbidden();

    $this->actingAs($member)
        ->patch(route('questions.reopen', $question))
        ->assertSessionHasNoErrors();

    expect($question->refresh()->status)->toBe(Question::STATUS_OPEN);
});
