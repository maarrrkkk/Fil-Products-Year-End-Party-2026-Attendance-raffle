@extends('layout')
@section('title', 'Raffle Buttons | FIL Products')
@section('content')
<header class="page-heading">
    <div>
        <span class="eyebrow">Staff controls · Year-end celebration</span>
        <h1>Raffle Buttons</h1>
        <p>Run the Gift raffle first. The Grand raffle opens after the gift draw is complete.</p>
    </div>
    <div class="toolbar raffle-toolbar">
        <a class="button button-secondary" href="{{ route('employees.export') }}">Export employee status (.xlsx)</a>
        <button class="button button-danger" type="button" data-open-reset-dialog>Reset attendance &amp; raffles</button>
    </div>
</header>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true">✓</span>
        <div><span class="stat-value">{{ $present }}</span><span class="stat-label">Employees present</span></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon stat-icon-gold" aria-hidden="true">★</span>
        <div><span class="stat-value">{{ $raffles['gift']['completedCount'] }}</span><span class="stat-label">Gift raffle wins</span></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true">★</span>
        <div><span class="stat-value">{{ $raffles['grand']['completedCount'] }}</span><span class="stat-label">Grand raffle wins</span></div>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <div>
            <span class="eyebrow">Current round</span>
            <h2>{{ $activeRaffle['label'] }}</h2>
            @if($activeRaffleType === 'grand' && $raffles['gift']['availablePrizeCount'] > 0)
                <p>The Gift raffle is complete because all gift-eligible employees have been selected.</p>
            @elseif($activeRaffleType === 'grand' && $raffles['gift']['prizeCount'] > 0)
                <p>The Gift raffle is complete. The Grand raffle is now open.</p>
            @else
                <p>Each employee can win once in each raffle. Gift winners remain eligible for the Grand raffle.</p>
            @endif
        </div>
    </div>
    <div class="card-body">
        <div class="raffle-stage">
            @if($currentWinner)
                <span class="stage-label">{{ $currentWinner->raffle_type === 'gift' ? 'Gift raffle' : 'Grand raffle' }} · Employee selected</span>
                <h3 class="winner-name">{{ $currentWinner->employee->name }}</h3>
                <p class="winner-detail">{{ $currentWinner->employee->branch }}</p>
                <p class="winner-detail">Hand the wheel to this employee to spin for a {{ strtolower($currentWinner->raffle_type) }} raffle number.</p>
                <form method="post" action="{{ url('/raffle/prize') }}">
                    @csrf
                    <button class="button" type="submit">Spin raffle number</button>
                </form>
            @elseif($activeRaffle['availablePrizeCount'] > 0 && $activeRaffle['eligibleCount'] > 0)
                <span class="stage-label">Ready for the next {{ strtolower($activeRaffle['label']) }} draw</span>
                <h3>Choose an employee</h3>
                <p class="winner-detail">The wheel selects a checked-in employee who has not yet won in this raffle.</p>
                <form method="post" action="{{ url('/raffle/employee') }}">
                    @csrf
                    <button class="button" type="submit">Spin employee wheel</button>
                </form>
            @elseif($present === 0)
                <span class="stage-label">Waiting for check-in</span>
                <h3>No employees are checked in yet</h3>
                <p class="winner-detail">Check in employees before spinning the employee wheel.</p>
                <a class="button button-secondary" href="{{ url('/scan') }}">Go to check-in</a>
            @elseif($activeRaffle['eligibleCount'] === 0)
                <span class="stage-label">{{ $activeRaffle['label'] }} complete</span>
                <h3>All checked-in employees have been selected</h3>
                <p class="winner-detail">There are no eligible employees left for this round.</p>
            @elseif($activeRaffle['prizeCount'] === 0 || $activeRaffle['availablePrizeCount'] === 0)
                <span class="stage-label">Set up {{ strtolower($activeRaffle['label']) }}</span>
                <h3>No {{ strtolower($activeRaffle['label']) }} numbers are available</h3>
                <p class="winner-detail">Add number slots below before starting this round.</p>
                <a class="button button-secondary" href="#raffle-{{ $activeRaffleType }}">Add raffle numbers</a>
            @else
                <span class="stage-label">{{ $activeRaffle['label'] }} complete</span>
                <h3>All checked-in employees have been selected</h3>
                <p class="winner-detail">There are no eligible employees left for this round.</p>
            @endif
        </div>
    </div>
</section>

@foreach($raffles as $raffleType => $raffle)
    <section class="card content-section" id="raffle-{{ $raffleType }}">
        <div class="card-header">
            <div>
                <h2>{{ $raffle['label'] }} numbers</h2>
                <p>{{ $raffle['completedCount'] }} completed · {{ $raffle['availablePrizeCount'] }} available of {{ $raffle['prizeCount'] }} configured.</p>
            </div>
        </div>
        <div class="card-body">
            <form method="post" action="{{ url('/raffle/prizes') }}" class="form-grid form-grid-prize">
                @csrf
                <input type="hidden" name="raffle_type" value="{{ $raffleType }}">
                <div class="field">
                    <label for="{{ $raffleType }}_raffle_quantity">How many {{ strtolower($raffle['label']) }} numbers to add?</label>
                    <input id="{{ $raffleType }}_raffle_quantity" name="quantity" type="number" min="1" step="1" value="1" required>
                </div>
                <div class="form-actions">
                    <button class="button button-secondary" type="submit">Add {{ $raffle['label'] }} numbers</button>
                </div>
            </form>
        </div>
        <div class="table-wrap content-section">
            <table class="responsive-table">
                <thead><tr><th>Raffle number</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($raffle['prizes'] as $prize)
                    <tr>
                        <td data-label="Raffle number">#{{ $prize->number }}</td>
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
                                    <button class="button button-danger" type="button" disabled title="This raffle number is linked to a draw.">Delete</button>
                                    <span class="deletion-note">Cannot delete: linked to a raffle draw.</span>
                                @else
                                    <button class="button button-danger" type="button"
                                        data-delete-url="{{ route('raffle.prizes.destroy', $prize) }}"
                                        data-delete-label="{{ $raffle['label'] }} number #{{ $prize->number }}">Delete</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="3">No numbers added to this raffle yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endforeach

<section class="content-section">
    <div class="page-heading">
        <div>
            <span class="eyebrow">Results</span>
            <h2>Raffle winners</h2>
        </div>
    </div>
    <div class="table-wrap">
        <table class="responsive-table">
            <thead><tr><th>Raffle</th><th>Number</th><th>Winner</th><th>Branch</th></tr></thead>
            <tbody>
            @forelse($winners->where('prize', '!=', 'Pending') as $winner)
                <tr>
                    <td data-label="Raffle">{{ $winner->raffle_type === 'gift' ? 'Gift' : 'Grand' }}</td>
                    <td data-label="Number">
                        @if($winner->prizeRecord)
                            #{{ $winner->prizeRecord->number }}
                        @else
                            Previous draw
                        @endif
                    </td>
                    <td data-label="Winner">{{ $winner->employee->name }}</td>
                    <td data-label="Branch">{{ $winner->employee->branch }}</td>
                </tr>
            @empty
                <tr><td class="empty-state" colspan="4">Completed winners will appear here.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
