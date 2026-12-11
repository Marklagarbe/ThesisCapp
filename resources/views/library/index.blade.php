@extends('layouts.app')
@section('title', ucfirst($kind))
@section('content')
<div class="page-head"><div><h1>{{ ucfirst($kind) }}</h1><p>{{ $canBrowseDepartments ? 'Pick a department to see its '.$kind.'.' : 'Showing '.$kind.' from projects you belong to or are assigned to.' }}</p></div></div>
@if ($canBrowseDepartments)
<div class="dept-grid">
    @foreach ($departments as $d)
        <a class="glass dept" href="{{ route('library.department', [$kind, $d->code]) }}">
            <div class="code"><span>{{ $d->code }}</span></div>
            <div class="muted small" style="margin-bottom:14px">{{ $d->name }}</div>
            <div class="row between"><b>{{ $d->item_count }} {{ $kind === 'chapters' ? 'chapter(s)' : 'manuscript(s)' }}</b><span class="small muted">{{ $d->project_count }} project(s)</span></div>
        </a>
    @endforeach
</div>
@else
@forelse ($projects as $project)
    @php($projectItems = $items->get($project->id, collect()))
    <div class="glass card">
        <div class="card-head">
            <div><h2>{{ $project->title }}</h2><span class="small muted">{{ $project->department->code ?? 'No department' }} · {{ $project->department->name ?? '' }}</span></div>
            <a href="{{ route('projects.show', $project) }}">Open project</a>
        </div>
        @if ($projectItems->isEmpty())
            <p class="small muted">No {{ $kind }} have been submitted for this project yet.</p>
        @else
        <div class="table-wrap"><table>
            <thead><tr><th>Title</th><th>Version</th><th>By</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            @foreach ($projectItems as $s)
                <tr>
                    <td><a class="title" href="{{ route('submissions.show', $s) }}">{{ $s->title }}</a>@if ($s->chapter_no)<span class="small muted">Chapter {{ $s->chapter_no }}</span>@endif</td>
                    <td>v{{ $s->version }}</td><td class="small">{{ $s->author->name ?? '-' }}</td><td><x-badge :status="$s->status"/></td><td class="small nowrap">{{ $s->created_at->format('M j, Y') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        @endif
    </div>
@empty
    <div class="glass card empty"><x-icon name="book"/><h3>No projects available</h3><p>No projects are associated with your account or assigned to you yet.</p></div>
@endforelse
@endif
@endsection
