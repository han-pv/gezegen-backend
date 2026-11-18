@extends('admin.layouts.app')

@section('title', $role->exists ? 'Edit role' : 'New role')

@section('content')
    @php
        // After a failed submit show what the person ticked, otherwise what the role has now.
        $ticked = session()->hasOldInput() ? (array) old('permissions', []) : $granted;
    @endphp

    <div class="mb-3">
        <h1 class="h4 mb-1">{{ $role->exists ? 'Edit role' : 'New role' }}</h1>
        <div class="text-muted">Tick what this role may do. A "-" means that action does not exist in that section.</div>
    </div>

    <form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}">
        @csrf
        @if($role->exists)
            @method('PUT')
        @endif

        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="name">Name <span class="text-danger">*</span></label>
                        <input id="name" type="text" name="name" value="{{ old('name', $role->name) }}"
                               class="form-control @error('name') is-invalid @enderror" placeholder="Support">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="description">Description</label>
                        <input id="description" type="text" name="description" value="{{ old('description', $role->description) }}"
                               class="form-control @error('description') is-invalid @enderror" placeholder="Answers customers, can cancel bookings">
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0" id="matrix">
                    <thead class="table-light">
                        <tr>
                            <th>Section</th>
                            @foreach($actions as $label)
                                <th class="text-center">{{ $label }}</th>
                            @endforeach
                            <th class="text-center">All</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sections as $key => $section)
                            <tr>
                                <td>
                                    <strong>{{ $section['label'] }}</strong>
                                    @foreach(($section['hints'] ?? []) as $action => $hint)
                                        <div class="small text-muted">{{ $actions[$action] }}: {{ $hint }}</div>
                                    @endforeach
                                </td>
                                @foreach($actions as $action => $label)
                                    <td class="text-center">
                                        @if(in_array($action, $section['actions'], true))
                                            @php $allowed = $grantable[$key][$action] ?? false; @endphp
                                            <input type="checkbox" class="form-check-input cell" name="permissions[{{ $key }}][]" value="{{ $action }}"
                                                   @checked(in_array($action, $ticked[$key] ?? [], true))
                                                   @disabled(! $allowed)
                                                   @if(! $allowed) title="You do not have this permission yourself, so you cannot give it." @endif>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-center"><input type="checkbox" class="form-check-input row-all" aria-label="All in this row"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>

    <script>
        // "All" box of a row ticks or unticks every box in that row. It also shows the state of the row.
        document.querySelectorAll('#matrix tbody tr').forEach(function (row) {
            var all = row.querySelector('.row-all');
            var cells = row.querySelectorAll('.cell:not(:disabled)');
            function refresh() { all.checked = cells.length > 0 && Array.prototype.every.call(cells, function (c) { return c.checked; }); }
            all.addEventListener('change', function () { cells.forEach(function (c) { c.checked = all.checked; }); });
            cells.forEach(function (c) { c.addEventListener('change', refresh); });
            if (cells.length === 0) { all.disabled = true; }
            refresh();
        });
    </script>
@endsection
