@extends('layouts.app')
@section('title', 'Assignments')
@section('content')
<div class="page-head"><div><h1>Instructor and adviser assignments</h1><p>Assign staff to each project. The assigned adviser reviews and approves its proposal; staff are notified when you save.</p></div></div>
<div class="glass card">
    <div class="table-wrap"><table>
        <thead><tr><th>Project</th><th>Dept</th><th>Proposal</th><th>Instructor</th><th>Adviser</th><th></th></tr></thead>
        <tbody>
        @forelse ($projects as $p)
            @php
                $projectInstructors = $instructors->where('department_id', $p->department_id)->values();
                $projectAdvisers = $advisers->where('department_id', $p->department_id)->values();
                $hasProjectInstructors = $projectInstructors->isNotEmpty();
                $hasProjectAdvisers = $projectAdvisers->isNotEmpty();
                $showCurrentInstructor = $p->instructor && ! $projectInstructors->contains('id', $p->instructor->id);
                $showCurrentAdviser = $p->adviser && ! $projectAdvisers->contains('id', $p->adviser->id);
                if ($showCurrentInstructor) $projectInstructors->prepend($p->instructor);
                if ($showCurrentAdviser) $projectAdvisers->prepend($p->adviser);
            @endphp
            <tr>
                <td><form id="assign-{{ $p->id }}" method="POST" action="{{ route('coordinator.assign', $p) }}">@csrf @method('PUT')</form>
                    <a class="title" href="{{ route('projects.show', $p) }}">{{ \Illuminate\Support\Str::limit($p->title, 42) }}</a><span class="small muted">Leader: {{ $p->leader->name ?? '-' }}</span></td>
                <td><b>{{ $p->department->code ?? '-' }}</b><span class="small muted">{{ $p->department->name ?? 'No department' }}</span></td>
                <td><x-badge :status="$p->approval_status"/></td>
                <td>
                    <select name="instructor_id" form="assign-{{ $p->id }}" style="min-width:180px">
                        <option value="">Not assigned</option>
                        @foreach ($projectInstructors as $i)
                            <option value="{{ $i->id }}" @selected($p->instructor_id === $i->id)>{{ $i->name }} ({{ $i->department->code ?? 'No department' }})@if ($showCurrentInstructor && $p->instructor_id === $i->id) - replace assignment @endif</option>
                        @endforeach
                    </select>
                    @if (! $hasProjectInstructors)<span class="small muted">No active instructor in this department.</span>@endif
                </td>
                <td>
                    <select name="adviser_id" form="assign-{{ $p->id }}" style="min-width:180px">
                        <option value="">Not assigned</option>
                        @foreach ($projectAdvisers as $a)
                            <option value="{{ $a->id }}" @selected($p->adviser_id === $a->id)>{{ $a->name }} ({{ $a->department->code ?? 'No department' }})@if ($showCurrentAdviser && $p->adviser_id === $a->id) - replace assignment @endif</option>
                        @endforeach
                    </select>
                    @if (! $hasProjectAdvisers)<span class="small muted">No active adviser in this department.</span>@endif
                </td>
                <td><button class="btn sm" form="assign-{{ $p->id }}">Save</button></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No projects registered yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
