<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Notice;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\TaskFeedback;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $u = $this->user();
        $projectIds = Project::visibleTo($u)->where('approval_status', 'approved')->pluck('id');

        $q = Task::whereIn('project_id', $projectIds)->with(['project', 'assignee', 'milestone.milestone']);

        if ($u->role === 'student') {
            $q->where('assigned_to', $u->id);
        }
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }

        $tasks = $q->orderByRaw("status = 'done'")->orderBy('due_date')->get();
        $assignableProjects = collect();
        if ($u->role === 'leader') {
            $assignableProjects = Project::where('leader_id', $u->id)->where('approval_status', 'approved')
                ->with(['members', 'milestones.milestone.phase'])->get();
        } elseif ($u->role === 'instructor') {
            $assignableProjects = Project::where('instructor_id', $u->id)->where('approval_status', 'approved')
                ->with(['members', 'milestones.milestone.phase'])->get();
        }

        return view('tasks.index', compact('tasks', 'assignableProjects'));
    }

    public function store(Request $request)
    {
        $u = $this->user();
        $data = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'assigned_to' => ['required', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
            'project_milestone_id' => ['nullable', 'exists:project_milestones,id'],
        ]);

        $project = Project::findOrFail($data['project_id']);
        $canAssign = $project->leader_id === $u->id
            || ($u->role === 'instructor' && $project->instructor_id === $u->id);
        abort_unless($canAssign, 403, 'Only the project manager or assigned instructor can assign tasks.');
        abort_unless($project->approval_status === 'approved', 409, 'Tasks can be assigned after the proposal is approved.');

        if (! $project->members()->where('users.id', $data['assigned_to'])->exists()) {
            return back()->withErrors(['assigned_to' => 'Pick someone from your group.'])->withInput();
        }
        if (! empty($data['project_milestone_id']) && ! $project->milestones()->whereKey($data['project_milestone_id'])->exists()) {
            return back()->withErrors(['project_milestone_id' => 'That milestone is not part of this project.'])->withInput();
        }

        $task = Task::create($data + ['created_by' => $u->id, 'status' => 'todo']);
        TaskActivity::log($task, 'created', 'Assigned to '.$task->load('assignee')->assignee->name);
        Notice::notify([$task->assigned_to], 'New task assigned', $task->title, route('tasks.index'));
        ActivityLog::record('task.create', 'Assigned task: '.$task->title);

        return back()->with('success', 'Task assigned.');
    }

    public function show(Task $task)
    {
        $this->guard($task->project);
        $task->load(['project.members', 'project.instructor', 'project.adviser', 'assignee', 'creator', 'milestone.milestone', 'activities.user', 'feedback.user']);

        return view('tasks.show', compact('task'));
    }

    public function update(Request $request, Task $task)
    {
        $u = $this->user();
        $project = $task->project;
        abort_unless($project->approval_status === 'approved', 409, 'Task work starts after the project proposal is approved.');
        $allowed = $u->hasPerm('tasks.update') && ($u->id === $task->assigned_to || $u->id === $project->leader_id);
        abort_unless($allowed, 403, 'You can only update your own tasks.');

        $data = $request->validate(['status' => ['required', 'in:todo,in_progress,done']]);
        $old = $task->status;
        $task->update($data);

        if ($old !== $task->status) {
            $label = fn ($v) => ['todo' => 'To do', 'in_progress' => 'In progress', 'done' => 'Done'][$v] ?? $v;
            TaskActivity::log($task, 'status', $label($old).' to '.$label($task->status));
        }

        if ($task->created_by && $task->created_by !== $u->id) {
            Notice::notify([$task->created_by], 'Task updated', $u->name.' marked "'.$task->title.'" as '.str_replace('_', ' ', $task->status), route('tasks.index'));
        }

        return back()->with('success', 'Task updated.');
    }

    public function score(Request $request, Task $task)
    {
        $u = $this->user();
        $project = $task->project;
        abort_unless($u->role === 'instructor' && $project->instructor_id === $u->id, 403, 'Only the assigned instructor can score this task.');
        abort_unless($project->approval_status === 'approved', 409, 'This project is not approved yet.');
        abort_unless($task->status === 'done', 409, 'A task can be scored after it is marked done.');

        $data = $request->validate([
            'score' => ['required', 'integer', 'between:0,100'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]);
        TaskFeedback::create([
            'task_id' => $task->id,
            'user_id' => $u->id,
            'kind' => 'score',
            'score' => $data['score'],
            'body' => $data['body'] ?? null,
        ]);
        TaskActivity::log($task, 'score', 'Instructor score: '.$data['score'].'/100');
        Notice::notify(
            [$task->assigned_to, $project->leader_id],
            'Task scored',
            $task->title.' received '.$data['score'].'/100.',
            route('tasks.show', $task)
        );
        ActivityLog::record('task.score', 'Scored task: '.$task->title.' ('.$data['score'].'/100)');

        return back()->with('success', 'Task score saved.');
    }

    public function comment(Request $request, Task $task)
    {
        $u = $this->user();
        $project = $task->project;
        abort_unless($u->role === 'adviser' && $project->adviser_id === $u->id, 403, 'Only the assigned adviser can comment on this task.');
        abort_unless($project->approval_status === 'approved', 409, 'This project is not approved yet.');

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        TaskFeedback::create([
            'task_id' => $task->id,
            'user_id' => $u->id,
            'kind' => 'comment',
            'body' => $data['body'],
        ]);
        TaskActivity::log($task, 'comment', $data['body']);
        Notice::notify(
            [$task->assigned_to, $project->leader_id],
            'Adviser commented on a task',
            $task->title,
            route('tasks.show', $task)
        );
        ActivityLog::record('task.comment', 'Adviser commented on task: '.$task->title);

        return back()->with('success', 'Task guidance posted.');
    }

    public function destroy(Task $task)
    {
        abort_unless($task->project->leader_id === $this->user()->id, 403);
        $task->delete();
        ActivityLog::record('task.delete', 'Deleted task: '.$task->title);

        return back()->with('success', 'Task deleted.');
    }
}
