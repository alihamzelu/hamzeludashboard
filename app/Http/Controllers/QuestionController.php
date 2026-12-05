<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuestionReplyRequest;
use App\Http\Requests\StoreQuestionRequest;
use App\Models\Project;
use App\Models\Question;
use App\Models\QuestionAttachment;
use App\Models\QuestionReply;
use App\Notifications\NewQuestionNotification;
use App\Notifications\QuestionRepliedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * "My questions" area: every user only ever sees the questions they asked
 * themselves. Project owners / managers reach the questions addressed to
 * them through QuestionInboxController and the shared show() page.
 */
class QuestionController extends Controller
{
    public function index(Request $request): View
    {
        $userId = auth()->id();
        $status = $request->query('status');

        $questions = Question::query()
            ->where('user_id', $userId)
            ->with('project:id,name,slug')
            ->withCount('replies')
            ->when(
                in_array($status, Question::STATUSES, true),
                fn ($query) => $query->where('status', $status)
            )
            ->orderByDesc('last_activity_at')
            ->paginate(config('questions.per_page'))
            ->withQueryString();

        $counts = Question::query()
            ->where('user_id', $userId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('questions.index', [
            'questions' => $questions,
            'counts' => $counts,
            'status' => in_array($status, Question::STATUSES, true) ? $status : null,
            'canAsk' => Question::askableProjectsQuery(auth()->user())->exists(),
        ]);
    }

    public function create(Request $request): View
    {
        $projects = Question::askableProjectsQuery(auth()->user())
            ->with('owner:id,name')
            ->orderBy('name')
            ->get(['projects.id', 'projects.name', 'projects.slug', 'projects.owner_id']);

        $selected = $projects->firstWhere('slug', $request->query('project'));

        return view('questions.create', [
            'projects' => $projects,
            'selectedProjectId' => old('project_id', $selected?->id),
        ]);
    }

    public function store(StoreQuestionRequest $request): RedirectResponse
    {
        $project = Project::findOrFail($request->validated('project_id'));

        $this->authorize('ask', [Question::class, $project]);

        $files = $request->file('attachments', []);
        $storedPaths = [];

        try {
            $question = DB::transaction(function () use ($request, $project, $files, &$storedPaths) {
                $question = Question::create([
                    'project_id' => $project->id,
                    'user_id' => auth()->id(),
                    'subject' => trim($request->validated('subject')),
                    'body' => trim($request->validated('body')),
                    'status' => Question::STATUS_OPEN,
                    'last_activity_at' => now(),
                ]);

                $this->storeAttachments($question, null, $files, $storedPaths);

                return $question;
            });
        } catch (\Throwable $exception) {
            $this->deleteFiles($storedPaths);

            throw $exception;
        }

        $question->load(['user', 'project']);

        Question::staffUsers($project)
            ->reject(fn ($user) => (int) $user->id === (int) auth()->id())
            ->each(fn ($user) => $user->notify(new NewQuestionNotification($question)));

        return redirect()
            ->route('questions.show', $question)
            ->with('success', 'پرسش شما ثبت شد. مالک یا مدیران پروژه به آن پاسخ می‌دهند.');
    }

    /**
     * Shared by the asker and by the project's owner / managers.
     */
    public function show(Question $question): View
    {
        $this->authorize('view', $question);

        $question->load([
            'project.owner',
            'user',
            'attachments',
            'replies.user',
            'replies.attachments',
        ]);

        auth()->user()
            ->unreadNotifications
            ->where('data.question_id', $question->id)
            ->each
            ->markAsRead();

        return view('questions.show', [
            'question' => $question,
            'isStaff' => Question::userIsStaff(auth()->user(), $question->project),
            'fromManage' => request('from') === 'manage',
        ]);
    }

    public function reply(StoreQuestionReplyRequest $request, Question $question): RedirectResponse
    {
        $this->authorize('reply', $question);

        $files = $request->file('attachments', []);
        $storedPaths = [];
        $isAsker = (int) $question->user_id === (int) auth()->id();

        try {
            $reply = DB::transaction(function () use ($request, $question, $files, $isAsker, &$storedPaths) {
                $reply = $question->replies()->create([
                    'user_id' => auth()->id(),
                    'body' => trim((string) $request->validated('body')),
                ]);

                $this->storeAttachments($question, $reply, $files, $storedPaths);

                $changes = ['last_activity_at' => now()];

                if (! $isAsker) {
                    // An owner / manager answered.
                    $changes['status'] = Question::STATUS_ANSWERED;
                    $changes['answered_at'] = now();
                } elseif ($question->status === Question::STATUS_ANSWERED) {
                    // The asker followed up, so it needs an answer again.
                    $changes['status'] = Question::STATUS_OPEN;
                }

                $question->update($changes);

                return $reply;
            });
        } catch (\Throwable $exception) {
            $this->deleteFiles($storedPaths);

            throw $exception;
        }

        $question->loadMissing(['project.owner', 'user']);
        $reply->setRelation('user', auth()->user());

        if ($isAsker) {
            Question::staffUsers($question->project)
                ->reject(fn ($user) => (int) $user->id === (int) auth()->id())
                ->each(fn ($user) => $user->notify(new QuestionRepliedNotification($question, $reply, true)));
        } else {
            $question->user->notify(new QuestionRepliedNotification($question, $reply));
        }

        return back()->with('success', 'پاسخ شما ثبت شد.');
    }

    public function close(Question $question): RedirectResponse
    {
        $this->authorize('close', $question);

        $question->update([
            'status' => Question::STATUS_CLOSED,
            'closed_at' => now(),
            'last_activity_at' => now(),
        ]);

        return back()->with('success', 'پرسش بسته شد.');
    }

    public function reopen(Question $question): RedirectResponse
    {
        $this->authorize('reopen', $question);

        $question->update([
            'status' => Question::STATUS_OPEN,
            'closed_at' => null,
            'last_activity_at' => now(),
        ]);

        return back()->with('success', 'پرسش دوباره باز شد.');
    }

    /**
     * Authorized file access. Files live on a private disk, so they can only
     * be reached through this route.
     */
    public function attachment(Request $request, QuestionAttachment $attachment): Response
    {
        $this->authorize('view', $attachment->question);

        $disk = Storage::disk(config('questions.disk'));

        abort_unless($disk->exists($attachment->path), 404);

        if ($attachment->isImage() && ! $request->boolean('download')) {
            return $disk->response($attachment->path, $attachment->original_name, [
                'Content-Type' => $attachment->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $disk->download($attachment->path, $attachment->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /* ------------------------------------------------------------------ */

    /**
     * @param  array<int, \Illuminate\Http\UploadedFile>  $files
     * @param  array<int, string>  $storedPaths  collected so they can be cleaned up on failure
     */
    private function storeAttachments(Question $question, ?QuestionReply $reply, array $files, array &$storedPaths): void
    {
        $disk = config('questions.disk');

        foreach ($files as $file) {
            $mime = $file->getMimeType() ?? 'application/octet-stream';
            $size = $file->getSize();

            $path = $file->store('questions/' . $question->id, $disk);

            if ($path === false) {
                throw new \RuntimeException('ذخیره فایل با خطا مواجه شد.');
            }

            $storedPaths[] = $path;

            QuestionAttachment::create([
                'question_id' => $question->id,
                'question_reply_id' => $reply?->id,
                'path' => $path,
                'original_name' => Str::limit(basename($file->getClientOriginalName()), 150, ''),
                'mime_type' => $mime,
                'size' => $size,
            ]);
        }
    }

    private function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk(config('questions.disk'))->delete($path);
        }
    }
}
