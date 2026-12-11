@extends('layout')
@section('content')
<h1>Employees</h1>
<form method="post" action="{{ url('/employees') }}" class="row">@csrf
<input name="employee_no" placeholder="Employee no." required><input name="name" placeholder="Full name" required><input name="branch" placeholder="Branch" required><button>Save employee</button></form>
<form method="post" action="{{ url('/employees/import') }}" enctype="multipart/form-data" class="row">@csrf
<input type="file" name="csv" accept=".csv" required><button>Import CSV</button></form>
<div class="row"><form method="post" action="{{ url('/employees/generate-all') }}">@csrf<button>Generate all</button></form>
<a class="btn" href="{{ url('/tickets/pdf') }}">Download all tickets (PDF)</a></div>
<div class="scroll"><table><tr><th>No.</th><th>Name</th><th>Branch</th><th>Ticket</th><th>Present</th></tr>
@forelse($employees as $e)
<tr><td>{{ $e->employee_no }}</td><td>{{ $e->name }}</td><td>{{ $e->branch }}</td><td>
@if($e->ticket)<a href="{{ url('/tickets/pdf') }}?employee={{ $e->id }}">Print</a>
@else<form method="post" action="{{ url("/employees/$e->id/generate") }}">@csrf<button>Generate QR</button></form>@endif
</td><td>{{ $e->attendance ? 'Yes' : 'No' }}</td></tr>
@empty
<tr><td colspan="5">No employees yet. Add one or import a CSV.</td></tr>
@endforelse
</table></div>
@endsection
