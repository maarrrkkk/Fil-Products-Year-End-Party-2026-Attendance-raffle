@extends('layout')
@section('title', 'Raffle Buttons | FIL Products')
@section('content')
<header class="page-heading">
    <div>
        <span class="eyebrow">Staff controls · Year-end celebration</span>
        <h1>Raffle Buttons</h1>
        <p>Draw a checked-in employee, then let them spin for an available raffle number.</p>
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
        <div><span class="stat-value">{{ $prizes->count() }}</span><span class="stat-label">Raffle numbers</span></div>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <div>
            <h2>Draw sequence</h2>
            <p>Employee selection comes first. The number draw completes the round.</p>
        </div>
    </div>
    <div class="card-body">
        <div class="raffle-stage">
            @if($currentWinner)
                <span class="stage-label">Employee selected</span>
                <h3 class="winner-name">{{ $currentWinner->employee->name }}</h3>
                <p class="winner-detail">{{ $currentWinner->employee->branch }}</p>
                <p class="winner-detail">Hand the wheel to the selected employee to spin for a number.</p>
                <form method="post" action="{{ url('/raffle/prize') }}">
                    @csrf
                    <button class="button" type="submit">Spin raffle number</button>
                </form>
            @elseif($eligibleCount > 0 && $availablePrizeCount > 0)
                <span class="stage-label">Ready for the next draw</span>
                <h3>Choose an employee</h3>
                <p class="winner-detail">The wheel selects randomly from employees who have checked in.</p>
                <form method="post" action="{{ url('/raffle/employee') }}">
                    @csrf
                    <button class="button" type="submit">Spin employee wheel</button>
                </form>
            @elseif($eligibleCount > 0)
                <span class="stage-label">Set up raffle numbers</span>
                <h3>No raffle numbers have been added</h3>
                <p class="winner-detail">Add one or more numbers below before starting the employee draw.</p>
                <a class="button button-secondary" href="#raffle-numbers">Add raffle numbers</a>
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

<section class="card content-section">
    <div class="card-header">
        <div>
            <h2 id="raffle-numbers">Raffle numbers</h2>
            <p>Add as many numbers as needed. Numbers are assigned sequentially; claimed numbers stay in the list to preserve draw history.</p>
        </div>
    </div>
    <div class="card-body">
        <form method="post" action="{{ url('/raffle/prizes') }}" class="form-grid form-grid-prize">
            @csrf
            <div class="field">
                <label for="raffle_quantity">How many numbers to add?</label>
                <input id="raffle_quantity" name="quantity" type="number" min="1" step="1" value="1" required>
            </div>
            <div class="form-actions">
                <button class="button button-secondary" type="submit">Add raffle numbers</button>
            </div>
        </form>
    </div>
    <div class="table-wrap content-section">
        <table class="responsive-table">
            <thead><tr><th>Raffle number</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($prizes as $prize)
                <tr>
                    <td data-label="Raffle number">#{{ $prize->id }}</td>
                    <td data-label="Status">
                        @if($prize->winners_count > 0)
                            <span class="status-pill status-pill-muted">Drawn</span>
                        @else
                            <span class="status-pill">Available</span>
                        @endif
                    </td>
                    <td data-label="Actions">
                        <div class="prize-actions">
                            @if($prize->winners_count > 0)
                                <button class="button button-danger" type="button" disabled title="This prize is linked to a raffle draw.">Delete</button>
                                <span class="deletion-note">Cannot delete: linked to a raffle draw.</span>
                            @else
                                <button class="button button-danger" type="button"
                                    data-delete-url="{{ route('raffle.prizes.destroy', $prize) }}"
                                    data-delete-label="prize number {{ $prize->id }}">Delete</button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td class="empty-state" colspan="3">No raffle numbers yet. Enter a quantity above to create the first numbers.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="content-section">
    <div class="page-heading">
        <div>
            <span class="eyebrow">Results</span>
            <h2>Completed winners</h2>
        </div>
    </div>
    <div class="table-wrap">
        <table class="responsive-table">
            <thead><tr><th>Raffle number</th><th>Winner</th><th>Branch</th></tr></thead>
            <tbody>
            @forelse($winners->where('prize', '!=', 'Pending') as $w)
                <tr>
                    <td data-label="Raffle number">
                        @if($w->prize_id)
                            #{{ $w->prize_id }}
                        @elseif(is_numeric($w->prize))
                            #{{ $w->prize }}
                        @else
                            Previous draw
                        @endif
                    </td>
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
