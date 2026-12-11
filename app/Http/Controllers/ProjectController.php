<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Milestone;
use App\Models\Notice;
use App\Models\Feedback;
use App\Models\Project;
use App\Models\ProgressUpdate;
use App\Models\ProjectMilestone;
use App\Models\ProjectReview;
use App\Models\TaskActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $u = $this->user();
        $q = Project::visibleTo($u)->with(['department', 'leader', 'instructor', 'adviser', 'members', 'milestones.milestone.phase']);

        if ($request->filled('department')) {
            $q->where('department_id', $request->department);
        }
        if ($request->filled('q')) {
            $q->where('title', 'like', '%'.$request->q.'%');
        }

        $projects = $q->latest()->get();

        if ($request->filled('status')) {
            $projects = $projects->filter(fn ($p) => $p->statusLabel() === $request->status)->values();
        }

        return view('projects.index', [
            'projects' => $projects,
            'departments' => Department::orderBy('code')->get(),
        ]);
    }

    public function create()
    {
        return view('projects.create', ['department' => $this->user()->department]);
    }

    public function store(Request $request)
    {
        $u = $this->user();
        if (! $u->department_id) {
            return redirect()->route('projects.create')->withErrors([
                'department' => 'Your account is not assigned to a department. Contact an administrator before registering a project.',
            ]);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255', Rule::unique('projects', 'title')],
            'type' => ['required', 'in:thesis,capstone'],
            'abstract' => ['nullable', 'string', 'max:3000'],
            'due_date' => ['nullable', 'date'],
        ], [
            'title.unique' => 'This title is already taken. Please choose another proposal title.',
        ]);

        $project = Project::create($data + [
            'department_id' => $u->department_id,
            'leader_id' => $u->id,
            'status' => 'ongoing',
            'approval_status' => 'pending_review',
        ]);
        $project->members()->attach($u->id);

        $milestones = Phase::workflowForDepartment($project->department_id)
            ->flatMap(fn ($phase) => $phase->milestones)
            ->values();

        foreach ($milestones as $m) {
            ProjectMilestone::create([
                'project_id' => $project->id,
                'milestone_id' => $m->id,
                'due_date' => $m->due_date,
                'status' => 'pending',
            ]);
        }

        $coordinators = User::where('role', 'coordinator')->pluck('id');
        Notice::notify($coordinators, 'New project registered', $project->title, route('projects.show', $project));
        ActivityLog::record('project.create', 'Registered project: '.$project->title);

        return redirect()->route('projects.show', $project)->with('success', 'Project registered. Add members while the coordinator assigns an instructor and adviser; work starts after adviser approval.');
    }

    public function show(Project $project)
    {
        $this->guard($project);
        $project->load(['department', 'leader', 'instructor', 'adviser', 'members', 'tasks.assignee', 'submissions.author', 'milestones.milestone.phase', 'milestones.approver', 'reviews.user']);

        $updates = $project->progressUpdates()->with(['user', 'task'])->take(30)->get();

        // Project timeline: everything that happened, newest first.
        $events = collect([[
            'at' => $project->created_at, 'icon' => 'flag', 'text' => 'Project registered', 'by' => optional($project->leader)->name,
        ]]);
        foreach ($project->milestones as $pm) {
            if ($pm->approved_at) {
                $events->push(['at' => $pm->approved_at, 'icon' => 'tick', 'text' => 'Milestone approved: '.$pm->milestone->title, 'by' => optional($pm->approver)->name]);
            }
        }
        foreach ($project->submissions as $s) {
            $events->push(['at' => $s->created_at, 'icon' => 'upload', 'text' => 'Submitted '.$s->title.' (version '.$s->version.')', 'by' => optional($s->author)->name]);
        }
        Feedback::whereIn('submission_id', $project->submissions->pluck('id'))->with(['user', 'submission'])->get()->each(function ($f) use ($events) {
            $events->push(['at' => $f->created_at, 'icon' => $f->kind === 'approval' ? 'tick' : 'edit', 'text' => $f->kindLabel().' on '.$f->submission->title, 'by' => optional($f->user)->name]);
        });
        foreach ($updates as $u) {
            $events->push(['at' => $u->created_at, 'icon' => 'activity', 'text' => 'Progress update: '.Str::limit($u->body, 90), 'by' => optional($u->user)->name]);
        }
        foreach ($project->reviews as $review) {
            $label = match ($review->kind) {
                'approval' => 'Project proposal approved',
                'revision_request' => 'Project revision requested',
                'resubmitted' => 'Project proposal resubmitted',
                'recommendation' => 'Project recommendation',
                default => 'Project review comment',
            };
            $events->push(['at' => $review->created_at, 'icon' => $review->kind === 'approval' ? 'tick' : 'edit', 'text' => $label, 'by' => optional($review->user)->name]);
        }
        TaskActivity::whereIn('task_id', $project->tasks->pluck('id'))->whereIn('action', ['created', 'status'])->with(['user', 'task'])->get()->each(function ($a) use ($events) {
            $events->push(['at' => $a->created_at, 'icon' => 'check', 'text' => 'Task "'.$a->task->title.'": '.($a->action === 'created' ? $a->detail : $a->detail), 'by' => optional($a->user)->name]);
        });
        $events = $events->sortByDesc('at')->take(60)->values();

        return view('projects.show', [
            'project' => $project, 'milestones' => $project->orderedMilestones(), 'updates' => $updates, 'events' => $events,
        ]);
    }

    public function storeUpdate(Request $request, Project $project)
    {
        $u = $this->user();
        abort_unless($project->members()->where('users.id', $u->id)->exists(), 403, 'Only group members can post progress updates.');
        abort_unless($project->approval_status === 'approved', 409, 'Project work starts after the adviser approves the proposal.');

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'task_id' => ['nullable', 'exists:tasks,id'],
        ]);

        $task = null;
        if (! empty($data['task_id'])) {
            $task = $project->tasks()->find($data['task_id']);
            abort_unless($task, 422, 'That task is not part of this project.');
        }

        ProgressUpdate::create(['project_id' => $project->id, 'user_id' => $u->id, 'task_id' => $task?->id, 'body' => $data['body']]);
        if ($task) {
            TaskActivity::log($task, 'update', $data['body']);
        }

        Notice::notify([$project->leader_id, $project->instructor_id, $project->adviser_id], 'New progress update', $u->name.': '.Str::limit($data['body'], 80), route('projects.show', $project).'#updates');
        ActivityLog::record('progress.update', 'Posted a progress update on '.$project->title);

        return back()->with('success', 'Progress update posted.');
    }

    public function update(Request $request, Project $project)
    {
        $u = $this->user();
        abort_unless($u->id === $project->leader_id || $u->hasPerm('assignments.manage') || $u->role === 'admin', 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255', Rule::unique('projects', 'title')->ignore($project->id)],
            'abstract' => ['nullable', 'string', 'max:3000'],
            'due_date' => ['nullable', 'date'],
        ], [
            'title.unique' => 'This title is already taken. Please choose another proposal title.',
        ]);
        $project->update($data);
        ActivityLog::record('project.update', 'Updated project: '.$project->title);

        return back()->with('success', 'Project details saved.');
    }

    public function review(Request $request, Project $project)
    {
        $u = $this->user();
        $this->guard($project);

        $isInstructor = $u->role === 'instructor' && $project->instructor_id === $u->id;
        $isAdviser = $u->role === 'adviser' && $project->adviser_id === $u->id;
        abort_unless(($isInstructor || $isAdviser) && $u->hasPerm('projects.review'), 403, 'Only assigned staff can review this proposal.');
        abort_unless(in_array($project->approval_status, ['pending_review', 'revision_requested'], true), 409, 'This proposal is not awaiting review.');

        $data = $request->validate([
            'kind' => ['required', 'in:comment,recommendation,revision_request,approval'],
            'body' => ['nullable', 'string', 'max:4000'],
        ]);
        $kind = $data['kind'];

        if (in_array($kind, ['comment', 'recommendation', 'revision_request'], true) && blank($data['body'] ?? null)) {
            return back()->withErrors(['body' => 'Write your feedback first.'])->withInput();
        }
        if (in_array($kind, ['approval', 'revision_request'], true)) {
            abort_unless($isAdviser, 403, 'Only the assigned adviser can approve or request revisions.');
        }
        if ($kind === 'approval') {
            abort_unless($u->hasPerm('projects.approve'), 403, 'You do not have permission to approve project proposals.');
            abort_unless($project->instructor_id && $project->adviser_id, 409, 'The coordinator must assign both an instructor and adviser before approval.');
            $project->update(['approval_status' => 'approved', 'start_date' => now()]);
        } elseif ($kind === 'revision_request') {
            $project->update(['approval_status' => 'revision_requested']);
        }

        ProjectReview::create([
            'project_id' => $project->id,
            'user_id' => $u->id,
            'kind' => $kind,
            'body' => $data['body'] ?? null,
        ]);

        $title = match ($kind) {
            'approval' => 'Project proposal approved',
            'revision_request' => 'Project revision requested',
            'recommendation' => 'Project recommendation',
            default => 'Project review comment',
        };
        Notice::notify(
            array_merge([$project->leader_id, $project->instructor_id, $project->adviser_id], $project->members()->pluck('users.id')->all()),
            $title,
            filled($data['body'] ?? null) ? $data['body'] : $project->title,
            route('projects.show', $project)
        );
        ActivityLog::record('project.review.'.$kind, $title.': '.$project->title);

        return back()->with('success', 'Project review saved.');
    }

    public function resubmit(Project $project)
    {
        $u = $this->user();
        abort_unless($u->id === $project->leader_id, 403, 'Only the project manager can resubmit the proposal.');
        abort_unless($project->approval_status === 'revision_requested', 409, 'This proposal is not waiting for revisions.');

        $project->update(['approval_status' => 'pending_review']);
        ProjectReview::create([
            'project_id' => $project->id,
            'user_id' => $u->id,
            'kind' => 'resubmitted',
            'body' => null,
        ]);
        Notice::notify(
            [$project->instructor_id, $project->adviser_id],
            'Project proposal resubmitted',
            $project->title,
            route('projects.show', $project)
        );
        ActivityLog::record('project.review.resubmitted', 'Resubmitted project proposal: '.$project->title);

        return back()->with('success', 'Proposal resubmitted for review.');
    }

    public function addMember(Request $request, Project $project)
    {
        abort_unless($this->user()->id === $project->leader_id, 403, 'Only the project manager can add members.');

        $request->validate(['email' => ['required', 'email']]);
        $member = User::where('email', $request->email)->whereIn('role', ['student', 'leader'])->first();

        if (! $member) {
            return back()->withErrors(['email' => 'No student account found with that email.']);
        }
        if ($project->members()->where('users.id', $member->id)->exists()) {
            return back()->withErrors(['email' => 'That student is already in the group.']);
        }

        $project->members()->attach($member->id);
        Notice::notify([$member->id], 'You were added to a project', $project->title, route('projects.show', $project));
        ActivityLog::record('project.member_add', $member->name.' added to '.$project->title);

        return back()->with('success', $member->name.' joined the group.');
    }

    public function removeMember(Project $project, User $user)
    {
        abort_unless($this->user()->id === $project->leader_id, 403);
        abort_if($user->id === $project->leader_id, 422, 'The project manager cannot be removed.');

        $project->members()->detach($user->id);
        $project->tasks()->where('assigned_to', $user->id)->update(['assigned_to' => $project->leader_id]);
        ActivityLog::record('project.member_remove', $user->name.' removed from '.$project->title);

        return back()->with('success', 'Member removed. Their tasks moved to you.');
    }
}
