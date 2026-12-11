@extends('layout')
@section('title', 'Employees | FIL Products')
@section('content')
<header class="page-heading">
    <div>
        <span class="eyebrow">People directory</span>
        <h1>Employees</h1>
        <p>Manage your attendee list, prepare QR tickets, and check attendance status.</p>
    </div>
    <div class="toolbar">
        <form method="post" action="{{ url('/employees/generate-all') }}">
            @csrf
            <button class="button button-secondary" type="submit">Generate missing QR tickets</button>
        </form>
        <a class="button" href="{{ url('/tickets/pdf') }}">Download all tickets</a>
    </div>
</header>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true">#</span>
        <div><span class="stat-value">{{ $employees->count() }}</span><span class="stat-label">Employees</span></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon stat-icon-gold" aria-hidden="true">✓</span>
        <div><span class="stat-value">{{ $employees->whereNotNull('attendance')->count() }}</span><span class="stat-label">Checked in</span></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true">QR</span>
        <div><span class="stat-value">{{ $employees->whereNotNull('ticket')->count() }}</span><span class="stat-label">Tickets ready</span></div>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <div>
            <h2>Add an employee</h2>
            <p>Enter the employee details to add or update a person.</p>
        </div>
    </div>
    <div class="card-body">
        <form method="post" action="{{ url('/employees') }}" class="form-grid">
            @csrf
            <div class="field">
                <label for="employee_no">Employee number</label>
                <input id="employee_no" name="employee_no" placeholder="e.g. 10482" required>
            </div>
            <div class="field">
                <label for="employee_name">Full name</label>
                <input id="employee_name" name="name" placeholder="Employee name" required>
            </div>
            <div class="field">
                <label for="branch">Branch</label>
                <input id="branch" name="branch" placeholder="Branch or office" required>
            </div>
            <div class="form-actions">
                <button class="button" type="submit">Save employee</button>
            </div>
        </form>
    </div>
</section>

<section class="card content-section">
    <div class="card-header">
        <div>
            <h2>Import from CSV</h2>
            <p>Upload a CSV with the header: employee_no, name, branch.</p>
        </div>
    </div>
    <div class="card-body">
        <form method="post" action="{{ url('/employees/import') }}" enctype="multipart/form-data" class="form-grid">
            @csrf
            <div class="field">
                <label for="employee_csv">CSV file</label>
                <input class="file-input" id="employee_csv" type="file" name="csv" accept=".csv,text/csv" required>
            </div>
            <div class="form-actions">
                <button class="button button-secondary" type="submit">Import employees</button>
            </div>
        </form>
    </div>
</section>

<section class="content-section">
    <div class="page-heading">
        <div>
            <span class="eyebrow">Attendee roster</span>
            <h2>Employee list</h2>
        </div>
    </div>
    <div class="table-wrap">
        <table class="responsive-table">
            <thead><tr><th>No.</th><th>Name</th><th>Branch</th><th>Ticket</th><th>Attendance</th></tr></thead>
            <tbody>
            @forelse($employees as $e)
                <tr>
                    <td data-label="No.">{{ $e->employee_no }}</td>
                    <td data-label="Name">{{ $e->name }}</td>
                    <td data-label="Branch">{{ $e->branch }}</td>
                    <td data-label="Ticket">
                        @if($e->ticket)
                            <a class="button button-secondary" href="{{ url('/tickets/pdf') }}?employee={{ $e->id }}">Print ticket</a>
                        @else
                            <form method="post" action="{{ url("/employees/$e->id/generate") }}">
                                @csrf
                                <button class="button" type="submit">Generate QR</button>
                            </form>
                        @endif
                    </td>
                    <td data-label="Attendance">
                        @if($e->attendance)
                            <span class="status-pill">Present</span>
                        @else
                            <span class="status-pill status-pill-muted">Not checked in</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td class="empty-state" colspan="5">No employees yet. Add an employee or import a CSV above.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
