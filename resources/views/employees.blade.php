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
        <a class="button button-secondary" href="{{ route('employees.export') }}">Export Excel (.xlsx)</a>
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
        <div><span class="stat-value" data-checked-in-count>{{ $employees->whereNotNull('attendance')->count() }}</span><span class="stat-label">Checked in</span></div>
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
            <p>Enter the employee ID, department, name, position, and branch.</p>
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
                <label for="department">Department</label>
                <input id="department" name="department" placeholder="e.g. Accounting" required>
            </div>
            <div class="field">
                <label for="employee_name">Full name</label>
                <input id="employee_name" name="name" placeholder="Employee name" required>
            </div>
            <div class="field">
                <label for="position">Position</label>
                <input id="position" name="position" placeholder="e.g. Accounting Staff" required>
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
            <p>Import a CSV with employee ID, department, name, position, and branch columns. The supplied “EmoloyeeID” header is supported.</p>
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
            <p class="attendance-live-status" id="attendance-live-status" role="status" aria-live="polite">Attendance updates automatically while this page is open.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="responsive-table">
            <thead><tr><th>ID</th><th>Department</th><th>Name</th><th>Position</th><th>Branch</th><th>Ticket</th><th>Attendance</th><th>Gift raffle</th><th>Grand raffle</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($employees as $e)
                @php($giftWinner = $e->winners->firstWhere('raffle_type', 'gift'))
                @php($grandWinner = $e->winners->firstWhere('raffle_type', 'grand'))
                <tr data-employee-id="{{ $e->id }}">
                    <td data-label="No.">{{ $e->employee_no }}</td>
                    <td data-label="Department">{{ $e->department ?: '—' }}</td>
                    <td data-label="Name">{{ $e->name }}</td>
                    <td data-label="Position">{{ $e->position ?: '—' }}</td>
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
                        <span data-attendance-status class="status-pill {{ $e->attendance ? '' : 'status-pill-muted' }}">
                            {{ $e->attendance ? 'Present' : 'Not checked in' }}
                        </span>
                    </td>
                    <td data-label="Gift raffle">
                        @if($giftWinner && $giftWinner->prize !== 'Pending')
                            <span class="status-pill status-pill-gold">Won #{{ $giftWinner->prizeRecord?->number }}</span>
                        @elseif($giftWinner)
                            <span class="status-pill status-pill-muted">Draw in progress</span>
                        @else
                            <span class="status-pill status-pill-muted">Not drawn</span>
                        @endif
                    </td>
                    <td data-label="Grand raffle">
                        @if($grandWinner && $grandWinner->prize !== 'Pending')
                            <span class="status-pill status-pill-gold">Won #{{ $grandWinner->prizeRecord?->number }}</span>
                        @elseif($grandWinner)
                            <span class="status-pill status-pill-muted">Draw in progress</span>
                        @else
                            <span class="status-pill status-pill-muted">Not drawn</span>
                        @endif
                    </td>
                    <td data-label="Actions">
                        @php($blockers = array_filter([
                            $e->ticket ? 'QR ticket issued' : null,
                            $e->attendance ? 'check-in recorded' : null,
                            $e->winners->isNotEmpty() ? 'raffle draw linked' : null,
                        ]))
                        <div class="employee-actions">
                            <button class="button button-secondary" type="button"
                                data-edit-employee
                                data-edit-url="{{ route('employees.update', $e) }}"
                                data-employee-no="{{ $e->employee_no }}"
                                data-department="{{ $e->department }}"
                                data-name="{{ $e->name }}"
                                data-position="{{ $e->position }}"
                                data-branch="{{ $e->branch }}">Edit</button>
                            @if($blockers)
                                <button class="button button-danger" type="button"
                                    data-force-delete-url="{{ route('employees.destroy', $e) }}"
                                    data-force-delete-label="employee {{ $e->name }}">Delete</button>
                                <span class="deletion-note">Cannot delete: {{ implode(', ', $blockers) }}.</span>
                            @else
                                <button class="button button-danger" type="button"
                                    data-delete-url="{{ route('employees.destroy', $e) }}"
                                    data-delete-label="employee {{ $e->name }}">Delete</button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td class="empty-state" colspan="10">No employees yet. Add an employee or import a CSV above.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<dialog class="action-dialog" id="employee-edit-dialog" aria-labelledby="employee-edit-title">
    <div class="action-dialog-content">
        <span class="eyebrow">Employee record</span>
        <h2 id="employee-edit-title">Edit employee</h2>
        <form id="employee-edit-form" method="post" action="" class="form-grid form-grid-edit">
            @csrf
            @method('PUT')
            <div class="field">
                <label for="edit-employee-no">Employee ID</label>
                <input id="edit-employee-no" name="employee_no" required maxlength="50">
            </div>
            <div class="field">
                <label for="edit-department">Department</label>
                <input id="edit-department" name="department" maxlength="100">
            </div>
            <div class="field">
                <label for="edit-employee-name">Name</label>
                <input id="edit-employee-name" name="name" required maxlength="100">
            </div>
            <div class="field">
                <label for="edit-position">Position</label>
                <input id="edit-position" name="position" maxlength="100">
            </div>
            <div class="field">
                <label for="edit-branch">Branch</label>
                <input id="edit-branch" name="branch" required maxlength="100">
            </div>
            <div class="dialog-actions">
                <button class="button button-secondary" type="button" id="employee-edit-cancel">Cancel</button>
                <button class="button" type="submit">Save changes</button>
            </div>
        </form>
    </div>
</dialog>
<script>
    const employeeEditDialog = document.getElementById('employee-edit-dialog');
    const employeeEditForm = document.getElementById('employee-edit-form');
    const employeeEditFields = {
        employeeNo: document.getElementById('edit-employee-no'),
        department: document.getElementById('edit-department'),
        name: document.getElementById('edit-employee-name'),
        position: document.getElementById('edit-position'),
        branch: document.getElementById('edit-branch'),
    };

    document.querySelectorAll('[data-edit-employee]').forEach(button => {
        button.addEventListener('click', () => {
            employeeEditForm.action = button.dataset.editUrl;
            Object.entries(employeeEditFields).forEach(([field, input]) => {
                input.value = button.dataset[field] || '';
            });
            employeeEditDialog.showModal();
            employeeEditFields.employeeNo.focus();
        });
    });

    employeeEditDialog.addEventListener('cancel', event => event.preventDefault());
    document.getElementById('employee-edit-cancel').addEventListener('click', () => employeeEditDialog.close());

    const attendanceStateUrl = @json(route('employees.attendance-state'));
    const attendanceCount = document.querySelector('[data-checked-in-count]');
    const attendanceLiveStatus = document.getElementById('attendance-live-status');

    async function refreshAttendanceState() {
        try {
            if (!document.hidden) {
                const response = await fetch(attendanceStateUrl, {
                    headers: {Accept: 'application/json'},
                    cache: 'no-store',
                });
                if (!response.ok) {
                    throw new Error(`Attendance update failed (${response.status}).`);
                }

                const state = await response.json();
                const presentEmployeeIds = new Set(state.presentEmployeeIds.map(Number));
                attendanceCount.textContent = state.checkedInCount;

                document.querySelectorAll('[data-employee-id]').forEach(row => {
                    const status = row.querySelector('[data-attendance-status]');
                    const isPresent = presentEmployeeIds.has(Number(row.dataset.employeeId));
                    status.textContent = isPresent ? 'Present' : 'Not checked in';
                    status.classList.toggle('status-pill-muted', !isPresent);
                });

                const updatedAt = new Date().toLocaleTimeString([], {hour: 'numeric', minute: '2-digit'});
                attendanceLiveStatus.textContent = `Live attendance · Updated ${updatedAt}`;
            }
        } catch (error) {
            attendanceLiveStatus.textContent = 'Live attendance update unavailable. The page will retry automatically.';
            console.error(error);
        } finally {
            setTimeout(refreshAttendanceState, 5000);
        }
    }

    setTimeout(refreshAttendanceState, 5000);
</script>
@endsection
