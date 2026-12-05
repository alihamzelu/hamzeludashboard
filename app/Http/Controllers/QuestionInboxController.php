<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Inbox for project owners and managers: only questions that belong to
 * projects the current user owns or manages are ever listed here.
 */
class QuestionInboxController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();

        $projects = Question::staffProjectsQuery($user)
            ->orderBy('name')
            ->get(['projects.id', 'projects.name']);

        abort_if($projects->isEmpty(), 403, 'شما مالک یا مدیر هیچ پروژه‌ای نیستید.');

        $status = $request->query('status');
        $projectId = (int) $request->query('project');
        $search = trim((string) $request->query('search', ''));

        $base = Question::query()->managedBy($user);

        $counts = (clone $base)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $questions = $base
            ->with(['user:id,name,username,avatar', 'project:id,name,slug'])
            ->withCount('replies')
            ->when(
                in_array($status, Question::STATUSES, true),
                fn ($query) => $query->where('status', $status)
            )
            ->when(
                $projectId > 0 && $projects->contains('id', $projectId),
                fn ($query) => $query->where('questions.project_id', $projectId)
            )
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . $search . '%';

                $query->where(function ($q) use ($like) {
                    $q->where('questions.subject', 'like', $like)
                        ->orWhere('questions.body', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)
                            ->orWhere('username', 'like', $like));
                });
            })
            // Unanswered first, then most recent activity.
            ->orderByRaw("case questions.status when 'open' then 0 when 'answered' then 1 else 2 end")
            ->orderByDesc('questions.last_activity_at')
            ->paginate(config('questions.per_page'))
            ->withQueryString();

        return view('questions.manage', [
            'questions' => $questions,
            'projects' => $projects,
            'counts' => $counts,
            'status' => in_array($status, Question::STATUSES, true) ? $status : null,
            'projectId' => $projectId,
            'search' => $search,
        ]);
    }
}
