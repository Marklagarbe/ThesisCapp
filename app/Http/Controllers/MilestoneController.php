<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Notice;
use App\Models\ProjectMilestone;
use App\Models\Submission;
use Illuminate\Http\Request;

class MilestoneController extends Controller
{
    private function reviewableSubmission(ProjectMilestone $pm): ?Submission
    {
        return Submission::where('project_milestone_id', $pm->id)
            ->whereIn('status', ['submitted', 'under_review'])
            ->latest()
            ->get()
            ->first(fn ($submission) => $submission->hasFile());
    }

    public function update(Request $request, ProjectMilestone $pm)
    {
        $u = $this->user();
        $project = $this->guard($pm->project);
        abort_unless($project->approval_status === 'approved', 409, 'Project milestones become active after the adviser approves the proposal.');
        $request->validate(['action' => ['required', 'in:start,submit,approve,revise'], 'remarks' => ['nullable', 'string', 'max:1000']]);
        $action = $request->action;

        $isLeader = $u->id === $project->leader_id;
        $isStaff = in_array($u->id, [$project->instructor_id, $project->adviser_id], true) || $u->hasPerm('projects.view_all');

        if (in_array($action, ['start', 'submit'], true)) {
            abort_unless($isLeader || $u->role === 'admin', 403, 'Only the project manager can move a milestone forward.');
            if ($action === 'start') {
                $pm->update(['status' => 'in_progress']);
            } else {
                $submission = $this->reviewableSubmission($pm);
                abort_unless($submission, 409, 'Upload a file linked to this milestone before submitting it for approval.');

                $pm->update(['status' => 'submitted']);
                Notice::notify([$project->instructor_id, $project->adviser_id], 'Milestone ready for approval', $pm->milestone->title.' - '.$project->title, route('projects.show', $project));
            }
        } elseif ($action === 'approve') {
            abort_unless($u->hasPerm('milestones.approve') && $isStaff, 403, 'Only the adviser can approve milestones.');
            $submission = $this->reviewableSubmission($pm);
            abort_unless($submission, 409, 'There is no uploaded milestone submission to review.');

            return redirect()->route('submissions.show', $submission)->with('success', 'Review the attached submission to approve the milestone.');
        } else {
            abort_unless($u->hasPerm('submissions.review') && $isStaff, 403, 'Only the instructor or adviser can request revisions.');
            $submission = $this->reviewableSubmission($pm);
            abort_unless($submission, 409, 'There is no uploaded milestone submission to review.');

            return redirect()->route('submissions.show', $submission)->with('success', 'Review the attached submission to request revisions.');
        }

        $project->refreshStatus();
        ActivityLog::record('milestone.'.$action, $pm->milestone->title.' ('.$project->title.')');

        return back()->with('success', 'Milestone updated.');
    }
}
