@php
    $u = auth()->user();
    $actions = $actions ?? false;
    $isLeader = $u->id === $project->leader_id;
    $canReview = $u->hasPerm('submissions.review') && (in_array($u->id, [$project->instructor_id, $project->adviser_id], true) || $u->role === 'admin');
    $lastPhase = null;
@endphp
<ul class="timeline">
@foreach ($project->orderedMilestones() as $pm)
    @php
        $late = $pm->isDelayed();
        $cls = $pm->status === 'approved' ? 'done' : ($late ? 'late' : (in_array($pm->status, ['in_progress', 'submitted', 'revision'], true) ? 'live' : ''));
        $linkedSubmissions = $project->submissions->where('project_milestone_id', $pm->id)->sortByDesc('created_at');
        $reviewableSubmission = $linkedSubmissions->first(fn ($submission) => in_array($submission->status, ['submitted', 'under_review'], true) && $submission->hasFile());
        $hasAvailableSubmission = $linkedSubmissions->contains(fn ($submission) => $submission->hasFile());
    @endphp
    <li class="{{ $cls }}">
        <span class="dot">@if ($pm->status === 'approved')<x-icon name="tick"/>@endif</span>
        <div class="row between" style="align-items:flex-start">
            <div>
                <b>{{ $pm->milestone->title }}</b>
                <div class="small muted">{{ $pm->milestone->phase->name }} · Due {{ $pm->due_date ? $pm->due_date->format('M j, Y') : 'no date set' }}@if ($late) · <span style="color:#ffb1b1">{{ $pm->daysLate() }} days late</span>@endif</div>
                @if ($pm->status === 'revision' && $pm->remarks)<div class="small" style="color:#fcd980">Note: {{ $pm->remarks }}</div>@endif
            </div>
            <x-badge :status="$pm->status"/>
        </div>
        @if ($linkedSubmissions->isNotEmpty())
            <div class="small muted" style="margin:10px 0 4px">Linked submissions</div>
            @foreach ($linkedSubmissions as $submission)
                <div class="row between small" style="padding:5px 0">
                    <div class="row">
                        <a href="{{ route('submissions.show', $submission) }}">{{ $submission->title }} · v{{ $submission->version }}</a>
                        <x-badge :status="$submission->status"/>
                    </div>
                    @if ($submission->hasFile())
                        <a class="small" href="{{ route('submissions.download', $submission) }}">Download file</a>
                    @else
                        <span class="muted">No file attached</span>
                    @endif
                </div>
            @endforeach
        @endif
        @if ($actions && $pm->status !== 'approved')
            <div class="row no-print" style="margin-top:10px">
                @if ($isLeader && in_array($pm->status, ['pending', 'revision'], true))
                    <form method="POST" action="{{ route('milestones.update', $pm) }}" class="inline-form">@csrf @method('PATCH')<input type="hidden" name="action" value="start"><button class="btn sm ghost">Start working</button></form>
                @endif
                @if ($isLeader && (in_array($pm->status, ['pending', 'in_progress', 'revision'], true) || ($pm->status === 'submitted' && ! $hasAvailableSubmission)))
                    <a class="btn sm" href="{{ route('submissions.create', ['project_id' => $project->id, 'project_milestone_id' => $pm->id]) }}">Upload deliverable for review</a>
                @endif
                @if ($canReview && $pm->status === 'submitted' && $reviewableSubmission)
                    <a class="btn sm good" href="{{ route('submissions.show', $reviewableSubmission) }}">Review submission</a>
                @endif
                @if ($canReview && $pm->status === 'submitted' && ! $reviewableSubmission)
                    <span class="small muted">No uploaded file is available to review yet.</span>
                @endif
            </div>
        @endif
    </li>
@endforeach
</ul>
