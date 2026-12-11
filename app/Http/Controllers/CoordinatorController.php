<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Milestone;
use App\Models\Notice;
use App\Models\Phase;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CoordinatorController extends Controller
{
    /* ---------- Phases & milestones ---------- */

    public function phases()
    {
        return view('coordinator.phases', [
            'phases' => Phase::with(['department', 'milestones'])
                ->orderByRaw('CASE WHEN department_id IS NULL THEN 0 ELSE 1 END')
                ->orderBy('position')
                ->get(),
            'departments' => Department::orderBy('code')->get(),
        ]);
    }

    public function storePhase(Request $request)
    {
        $data = $request->validate([
            'department_id' => ['nullable', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $position = Phase::where('department_id', $data['department_id'] ?? null)->max('position') ?? 0;
        Phase::create($data + ['position' => $position + 1]);
        $scope = isset($data['department_id'])
            ? Department::findOrFail($data['department_id'])->code
            : 'all departments';
        ActivityLog::record('phase.create', 'Added phase: '.$data['name'].' ('.$scope.')');

        return back()->with('success', 'Phase added.');
    }

    public function destroyPhase(Phase $phase)
    {
        ActivityLog::record('phase.delete', 'Deleted phase: '.$phase->name);
        $phase->delete();

        return back()->with('success', 'Phase deleted along with its milestones.');
    }

    public function storeMilestone(Request $request)
    {
        $data = $request->validate([
            'phase_id' => ['required', 'exists:phases,id'],
            'title' => ['required', 'string', 'max:200'],
            'due_date' => ['nullable', 'date'],
        ]);

        $phase = Phase::findOrFail($data['phase_id']);
        $position = Milestone::where('phase_id', $phase->id)->max('position') ?? 0;
        $milestone = Milestone::create($data + ['position' => $position + 1]);

        $projects = Project::where('status', '!=', 'completed');
        if ($phase->department_id !== null) {
            $projects->where('department_id', $phase->department_id)
                ->whereHas('milestones.milestone.phase', fn ($query) => $query->where('department_id', $phase->department_id));
        } else {
            $projects->whereDoesntHave('milestones.milestone.phase', fn ($query) => $query->whereNotNull('department_id'));
        }

        foreach ($projects->get() as $project) {
            ProjectMilestone::firstOrCreate(
                ['project_id' => $project->id, 'milestone_id' => $milestone->id],
                ['due_date' => $milestone->due_date, 'status' => 'pending']
            );
        }
        ActivityLog::record('milestone.create', 'Added milestone: '.$milestone->title);

        return back()->with('success', 'Milestone added to matching active projects.');
    }

    public function updateMilestone(Request $request, Milestone $milestone)
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'due_date' => ['nullable', 'date']]);
        $milestone->update($data);
        ProjectMilestone::where('milestone_id', $milestone->id)->where('status', '!=', 'approved')->update(['due_date' => $data['due_date'] ?? null]);
        ActivityLog::record('milestone.update', 'Updated milestone: '.$milestone->title);

        return back()->with('success', 'Milestone updated.');
    }

    public function destroyMilestone(Milestone $milestone)
    {
        ActivityLog::record('milestone.delete', 'Deleted milestone: '.$milestone->title);
        $milestone->delete();

        return back()->with('success', 'Milestone deleted.');
    }

    /* ---------- Assignments ---------- */

    public function assignments()
    {
        return view('coordinator.assignments', [
            'projects' => Project::with(['department', 'leader', 'instructor.department', 'adviser.department'])->orderBy('department_id')->get(),
            'instructors' => User::where('role', 'instructor')->where('is_active', true)->with('department')->orderBy('name')->get(),
            'advisers' => User::where('role', 'adviser')->where('is_active', true)->with('department')->orderBy('name')->get(),
        ]);
    }

    public function assign(Request $request, Project $project)
    {
        $data = $request->validate([
            'instructor_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'instructor')->where('is_active', true)->where('department_id', $project->department_id))],
            'adviser_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'adviser')->where('is_active', true)->where('department_id', $project->department_id))],
        ], [
            'instructor_id.exists' => 'Choose an active instructor from the project department.',
            'adviser_id.exists' => 'Choose an active adviser from the project department.',
        ]);

        $project->update(['instructor_id' => $data['instructor_id'] ?? null, 'adviser_id' => $data['adviser_id'] ?? null]);
        Notice::notify([$project->leader_id, $project->instructor_id, $project->adviser_id], 'Project assignment updated', $project->title, route('projects.show', $project));
        ActivityLog::record('project.assign', 'Updated instructor/adviser for: '.$project->title);

        return back()->with('success', 'Assignment saved.');
    }

    /* ---------- Delayed projects ---------- */

    public function delayed()
    {
        $projects = Project::with(['department', 'leader', 'instructor', 'adviser', 'milestones.milestone.phase'])->get()
            ->filter->isDelayed()->values();

        return view('coordinator.delayed', compact('projects'));
    }

    /* ---------- Reports ---------- */

    private function reportRows(Request $request)
    {
        $q = Project::with(['department', 'leader', 'instructor', 'adviser', 'members', 'milestones.milestone.phase']);

        if ($request->filled('department')) {
            $q->where('department_id', $request->department);
        }

        return $q->orderBy('department_id')->get();
    }

    public function reports(Request $request)
    {
        $rows = $this->reportRows($request);

        return view('coordinator.reports', [
            'rows' => $rows,
            'departments' => Department::orderBy('code')->get(),
            'summary' => [
                'total' => $rows->count(),
                'completed' => $rows->where('status', 'completed')->count(),
                'delayed' => $rows->filter->isDelayed()->count(),
                'avg' => $rows->count() ? (int) round($rows->avg(fn ($p) => $p->progress())) : 0,
            ],
        ]);
    }

    public function export(Request $request)
    {
        $rows = $this->reportRows($request);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Title', 'Type', 'Department', 'Leader', 'Instructor', 'Adviser', 'Members', 'Approved milestones', 'Total milestones', 'Progress %', 'Status']);
            foreach ($rows as $p) {
                fputcsv($out, [
                    $p->title, $p->type, $p->department?->code, $p->leader?->name, $p->instructor?->name, $p->adviser?->name,
                    $p->members->count(), $p->milestones->where('status', 'approved')->count(), $p->milestones->count(),
                    $p->progress(), $p->statusLabel(),
                ]);
            }
            fclose($out);
        }, 'thesiscap-accomplishment-report-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }
}
