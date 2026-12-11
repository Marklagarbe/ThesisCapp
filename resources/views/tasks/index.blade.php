@extends('layouts.app')
@section('title', 'Tasks')
@section('content')
@php($u = auth()->user())
<div class="page-head"><div><h1>{{ $u->role === 'leader' ? 'Group tasks' : ($u->role === 'student' ? 'My tasks' : 'Tasks') }}</h1><p>{{ in_array($u->role, ['leader', 'instructor'], true) ? 'Assign work to project members and follow it to done.' : 'Update the status as you work.' }}</p></div></div>

@if ($assignableProjects->isNotEmpty())
<div class="glass card">
    <div class="card-head"><h2>Assign a task</h2><span class="small muted">Available after proposal approval</span></div>
    @foreach ($assignableProjects as $p)
        <details class="fold" @if ($assignableProjects->count() === 1) open @endif>
            <summary>{{ $p->title }} <span class="small muted">· {{ $p->department->code ?? 'No department' }}</span></summary>
            <form method="POST" action="{{ route('tasks.store') }}" data-loading class="body">
                @csrf
                <input type="hidden" name="project_id" value="{{ $p->id }}">
                <div class="form-grid">
                    <div class="field"><label for="assigned_to_{{ $p->id }}">Assign to</label>
                        <select id="assigned_to_{{ $p->id }}" name="assigned_to" required>@foreach ($p->members as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select>
                    </div>
                    <div class="field"><label for="due_date_{{ $p->id }}">Due date</label><input id="due_date_{{ $p->id }}" type="date" name="due_date"></div>
                    <div class="field full"><label for="title_{{ $p->id }}">Task</label><input id="title_{{ $p->id }}" type="text" name="title" value="{{ old('title') }}" required></div>
                    <div class="field"><label for="milestone_{{ $p->id }}">Linked milestone (optional)</label>
                        <select id="milestone_{{ $p->id }}" name="project_milestone_id"><option value="">None</option>
                            @foreach ($p->orderedMilestones() as $pm)<option value="{{ $pm->id }}">{{ $pm->milestone->title }}</option>@endforeach
                        </select>
                    </div>
                    <div class="field full"><label for="description_{{ $p->id }}">Details (optional)</label><textarea id="description_{{ $p->id }}" name="description" style="min-height:80px">{{ old('description') }}</textarea></div>
                </div>
                <button class="btn" type="submit">Assign task</button>
            </form>
        </details>
    @endforeach
</div>
@endif

<div class="glass card">
    <div class="card-head">
        <h2>{{ $tasks->count() }} task(s)</h2>
        <form method="GET" class="row no-print"><select name="status" onchange="this.form.submit()" style="width:auto;min-height:40px"><option value="">All statuses</option>@foreach (['todo' => 'To do', 'in_progress' => 'In progress', 'done' => 'Done'] as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach</select></form>
    </div>
    @include('partials.task-list', ['tasks' => $tasks, 'emptyText' => 'Nothing here.'])
    @if ($u->role === 'leader' && $tasks->isNotEmpty())
        <hr class="divider">
        <details class="fold"><summary>Delete a task</summary><div class="body">
            @foreach ($tasks as $t)
                <form method="POST" action="{{ route('tasks.destroy', $t) }}" data-confirm="Delete this task?" class="row between" style="padding:8px 0">@csrf @method('DELETE')<span class="small">{{ $t->title }}</span><button class="btn sm danger">Delete</button></form>
            @endforeach
        </div></details>
    @endif
</div>
@endsection
