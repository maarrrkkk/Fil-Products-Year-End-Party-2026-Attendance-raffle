@extends('layout')
@section('content')
<h1>Check-in</h1>
<form class="row" action="{{ url('/scan') }}"><input name="q" value="{{ $q }}" placeholder="PIN, name or employee no." required><button>Find</button></form>
@if($q === '')
<div id="reader"></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script>
const scanner = new Html5QrcodeScanner('reader', {fps: 10, qrbox: 220});
scanner.render(text => { scanner.clear(); location.href = @json(url('/scan')) + '?q=' + encodeURIComponent(text); });
</script>
@else
<p><a href="{{ url('/scan') }}">Scan another ticket</a></p>
@forelse($matches as $e)
<div class="stub"><h2>{{ $e->name }}</h2><p>{{ $e->branch }}, no. {{ $e->employee_no }}</p>
@if($e->attendance)
<p class="err">Already checked in {{ $e->attendance->created_at->timezone('Asia/Manila')->format('g:i A') }} by {{ $e->attendance->scanner->name }}.</p>
@else
<form method="post" action="{{ url('/check-in') }}">@csrf
<input type="hidden" name="employee_id" value="{{ $e->id }}"><input type="hidden" name="method" value="{{ $method }}">
<button>Confirm present</button></form>
@endif
</div>
@empty
<p class="err">Invalid ticket. No employee matches.</p>
@endforelse
@endif
@endsection
