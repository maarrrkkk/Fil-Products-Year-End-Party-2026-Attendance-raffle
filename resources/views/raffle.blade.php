@extends('layout')
@section('content')
<h1>Raffle</h1>
<p>{{ $present }} present, {{ $winners->where('prize', '!=', 'Pending')->count() }} completed draws.</p>

@if($currentWinner)
    <div class="stub">
        <h2>Selected employee</h2>
        <div class="winner">{{ $currentWinner->employee->name }}</div>
        <p>{{ $currentWinner->employee->branch }}</p>
        @if($currentWinner->prize_id)
            <p class="winner">Prize number: {{ $currentWinner->prize_id }}</p>
            <form method="post" action="{{ url('/raffle/reveal') }}">@csrf<button>Show prize name</button></form>
        @else
            <p>The employee can now spin for the prize number.</p>
            <form method="post" action="{{ url('/raffle/prize') }}">@csrf<button>Spin prize wheel</button></form>
        @endif
    </div>
@else
    @if($eligibleCount > 0)
        <form method="post" action="{{ url('/raffle/employee') }}" class="row">@csrf<button>Spin employee wheel</button></form>
    @elseif($present === 0)
        <p class="err">No employees are checked in yet. <a href="{{ url('/scan') }}">Check in employees</a> before spinning the employee wheel.</p>
    @else
        <p class="err">All checked-in employees have already been selected.</p>
    @endif
@endif

@if(auth()->user()->role === 'admin')
    <h2>Prize list</h2>
    <form method="post" action="{{ url('/raffle/prizes') }}" class="row">@csrf
        <input name="name" placeholder="Prize name" maxlength="100" required>
        <button>Add prize</button>
    </form>
    <div class="scroll"><table><tr><th>Number</th><th>Prize</th></tr>
    @foreach($prizes as $prize)
        <tr><td>{{ $prize->id }}</td><td>{{ $prize->name }}</td></tr>
    @endforeach
    </table></div>
@else
    <h2>Prize numbers</h2>
    <p>There are {{ $prizes->count() }} prizes in the list.</p>
@endif

<h2>Completed winners</h2>
<div class="scroll"><table><tr><th>Prize</th><th>Winner</th><th>Branch</th></tr>
@foreach($winners->where('prize', '!=', 'Pending') as $w)<tr><td>{{ $w->prize }}</td><td>{{ $w->employee->name }}</td><td>{{ $w->employee->branch }}</td></tr>@endforeach
</table></div>
@endsection
