@extends('layout')
@section('title', 'Raffle | FIL Products')
@section('content')
<header class="page-heading">
    <div>
        <span class="eyebrow">Year-end celebration</span>
        <h1>Prize raffle</h1>
        <p>Draw a checked-in employee, let them spin for a prize number, then reveal the prize.</p>
    </div>
</header>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true">✓</span>
        <div><span class="stat-value">{{ $present }}</span><span class="stat-label">Employees present</span></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon stat-icon-gold" aria-hidden="true">★</span>
        <div><span class="stat-value">{{ $winners->where('prize', '!=', 'Pending')->count() }}</span><span class="stat-label">Completed draws</span></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true">#</span>
        <div><span class="stat-value">{{ $prizes->count() }}</span><span class="stat-label">Prizes in the list</span></div>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <div>
            <h2>Draw sequence</h2>
            <p>Employee selection comes first, followed by a prize number and reveal.</p>
        </div>
    </div>
    <div class="card-body">
        <div class="raffle-stage">
            @if($currentWinner)
                <span class="stage-label">Employee selected</span>
                <h3 class="winner-name">{{ $currentWinner->employee->name }}</h3>
                <p class="winner-detail">{{ $currentWinner->employee->branch }}</p>
                @if($currentWinner->prize_id)
                    <div class="prize-number"><span>Prize number</span><strong>{{ $currentWinner->prize_id }}</strong></div>
                    <form method="post" action="{{ url('/raffle/reveal') }}">
                        @csrf
                        <button class="button button-gold" type="submit">Show prize name</button>
                    </form>
                @else
                    <p class="winner-detail">Hand the wheel to the selected employee to spin for their prize number.</p>
                    <form method="post" action="{{ url('/raffle/prize') }}">
                        @csrf
                        <button class="button" type="submit">Spin prize wheel</button>
                    </form>
                @endif
            @elseif($eligibleCount > 0)
                <span class="stage-label">Ready for the next draw</span>
                <h3>Choose an employee</h3>
                <p class="winner-detail">The wheel selects randomly from employees who have checked in.</p>
                <form method="post" action="{{ url('/raffle/employee') }}">
                    @csrf
                    <button class="button" type="submit">Spin employee wheel</button>
                </form>
            @elseif($present === 0)
                <span class="stage-label">Waiting for check-in</span>
                <h3>No employees are checked in yet</h3>
                <p class="winner-detail">Check in employees before spinning the employee wheel.</p>
                <a class="button button-secondary" href="{{ url('/scan') }}">Go to check-in</a>
            @else
                <span class="stage-label">Draw complete</span>
                <h3>All checked-in employees have been selected</h3>
                <p class="winner-detail">The employee draw is complete for everyone currently present.</p>
            @endif
        </div>
    </div>
</section>

@if(auth()->user()->role === 'admin')
    <section class="card content-section">
        <div class="card-header">
            <div>
                <h2>Prize list</h2>
                <p>Prizes are assigned a number automatically when added.</p>
            </div>
        </div>
        <div class="card-body">
            <form method="post" action="{{ url('/raffle/prizes') }}" class="form-grid form-grid-prize">
                @csrf
                <div class="field">
                    <label for="prize_name">Prize name</label>
                    <input id="prize_name" name="name" placeholder="Enter a prize" maxlength="100" required>
                </div>
                <div class="form-actions">
                    <button class="button button-secondary" type="submit">Add prize</button>
                </div>
            </form>
        </div>
        <div class="table-wrap content-section">
            <table class="responsive-table">
                <thead><tr><th>Number</th><th>Prize</th></tr></thead>
                <tbody>
                @forelse($prizes as $prize)
                    <tr><td data-label="Number">{{ $prize->id }}</td><td data-label="Prize">{{ $prize->name }}</td></tr>
                @empty
                    <tr><td class="empty-state" colspan="2">No prizes have been added yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@else
    <section class="card content-section">
        <div class="card-header">
            <div>
                <h2>Prize numbers</h2>
                <p>Prize names stay hidden until the selected number is revealed.</p>
            </div>
        </div>
        <div class="card-body">
            <div class="stat-card">
                <span class="stat-icon stat-icon-gold" aria-hidden="true">#</span>
                <div><span class="stat-value">{{ $prizes->count() }}</span><span class="stat-label">Prizes available in the list</span></div>
            </div>
        </div>
    </section>
@endif

<section class="content-section">
    <div class="page-heading">
        <div>
            <span class="eyebrow">Results</span>
            <h2>Completed winners</h2>
        </div>
    </div>
    <div class="table-wrap">
        <table class="responsive-table">
            <thead><tr><th>Prize</th><th>Winner</th><th>Branch</th></tr></thead>
            <tbody>
            @forelse($winners->where('prize', '!=', 'Pending') as $w)
                <tr>
                    <td data-label="Prize">{{ $w->prize }}</td>
                    <td data-label="Winner">{{ $w->employee->name }}</td>
                    <td data-label="Branch">{{ $w->employee->branch }}</td>
                </tr>
            @empty
                <tr><td class="empty-state" colspan="3">Completed winners will appear here.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
