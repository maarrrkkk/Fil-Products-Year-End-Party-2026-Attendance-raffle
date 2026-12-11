@extends('layout')
@section('title', 'Check-in | FIL Products')
@section('content')
<header class="page-heading">
    <div>
        <span class="eyebrow">Attendance desk</span>
        <h1>Employee check-in</h1>
        <p>Scan a ticket or search by PIN, employee number, or name to mark someone present.</p>
    </div>
</header>

<section class="card">
    <div class="card-header">
        <div>
            <h2>Find an employee</h2>
            <p>Use the camera scanner or enter their details below.</p>
        </div>
    </div>
    <div class="card-body">
        <form class="search-form" action="{{ url('/scan') }}">
            <label class="sr-only" for="employee-search">PIN, employee number, or name</label>
            <input class="search-input" id="employee-search" name="q" value="{{ $q }}" placeholder="PIN, employee number, or name" required>
            <button class="button" type="submit">Search</button>
        </form>
        <p class="search-help">Tip: scan the QR code on the employee's ticket for the fastest check-in.</p>
    </div>
</section>

@if($q === '')
    <section class="card content-section">
        <div class="card-header">
            <div>
                <h2>Scan a ticket</h2>
                <p>Allow camera access, then hold the ticket QR code in view.</p>
            </div>
        </div>
        <div class="card-body">
            <p class="scan-instructions">Having trouble with the camera? Search by PIN or employee number above.</p>
            <div class="scan-reader" id="reader" aria-label="QR ticket scanner"></div>
        </div>
    </section>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
    <script>
        const scanner = new Html5QrcodeScanner('reader', {fps: 10, qrbox: 220});
        scanner.render(text => {
            scanner.clear();
            location.href = @json(url('/scan')) + '?q=' + encodeURIComponent(text);
        });
    </script>
@else
    <section class="content-section">
        <div class="page-heading">
            <div>
                <span class="eyebrow">Search results</span>
                <h2>Matching employees</h2>
            </div>
            <a class="button button-secondary" href="{{ url('/scan') }}">New search</a>
        </div>
        <div class="card">
            @forelse($matches as $e)
                <article class="employee-result">
                    <div>
                        <h3>{{ $e->name }}</h3>
                        <p>{{ $e->branch }} · Employee no. {{ $e->employee_no }}</p>
                        @if($e->attendance)
                            <p class="status-pill">Present at {{ $e->attendance->created_at->timezone('Asia/Manila')->format('g:i A') }} · {{ $e->attendance->scanner->name }}</p>
                        @endif
                    </div>
                    <div class="employee-result-actions">
                        @if($e->attendance)
                            <span class="status-pill">Already checked in</span>
                        @else
                            <form method="post" action="{{ url('/check-in') }}">
                                @csrf
                                <input type="hidden" name="employee_id" value="{{ $e->id }}">
                                <input type="hidden" name="method" value="{{ $method }}">
                                <button class="button" type="submit">Confirm present</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="card-body card-body-padded">
                    <div class="notice notice-error" role="status">
                        <span class="notice-mark" aria-hidden="true">!</span>
                        <p>No employee matched that search. Check the PIN or employee number and try again.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </section>
@endif
@endsection
