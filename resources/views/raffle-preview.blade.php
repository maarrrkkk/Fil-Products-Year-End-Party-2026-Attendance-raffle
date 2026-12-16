<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2d1010">
    <title>Raffle Stage | FIL Products</title>
    <link rel="icon" type="image/png" href="{{ asset('images/image 2.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/raffle-preview.css') }}?v={{ filemtime(public_path('css/raffle-preview.css')) }}">
</head>
<body data-state-url="{{ route('raffle.preview.state') }}">
    <header class="stage-header">
        <div class="stage-brand">
            <img src="{{ asset('images/image 2.png') }}" alt="">
            <span>FIL PRODUCTS <small>YEAR-END CELEBRATION 2026</small></span>
        </div>
        <span class="live-indicator"><i></i> LIVE RAFFLE</span>
    </header>

    <main class="stage-main">
        <div class="stage-heading">
            <span class="stage-kicker" id="raffle-type-label">{{ $initialState['raffleLabel'] }}</span>
            <h1>Raffle Draw</h1>
        </div>

        <div class="draw-columns">
            <section class="draw-panel" aria-labelledby="employee-title">
                <h2 id="employee-title">Employee</h2>
                <div class="carousel-window" data-carousel="employee" aria-label="Selected employee">
                    <div class="carousel-card" data-offset="-2"></div>
                    <div class="carousel-card" data-offset="-1"></div>
                    <div class="carousel-card carousel-card-center" data-offset="0" aria-live="off"></div>
                    <div class="carousel-card" data-offset="1"></div>
                    <div class="carousel-card" data-offset="2"></div>
                </div>
            </section>

            <div class="draw-divider" aria-hidden="true"><span>•</span></div>

            <section class="draw-panel" data-type="number" aria-labelledby="number-title">
                <h2 id="number-title">Raffle Number</h2>
                <div class="carousel-window" data-carousel="number" aria-label="Selected raffle number">
                    <div class="carousel-card" data-offset="-2"></div>
                    <div class="carousel-card" data-offset="-1"></div>
                    <div class="carousel-card carousel-card-center" data-offset="0" aria-live="off"></div>
                    <div class="carousel-card" data-offset="1"></div>
                    <div class="carousel-card" data-offset="2"></div>
                </div>
            </section>
        </div>

        <p class="stage-status" id="stage-status" role="status">Connecting to the raffle controls…</p>
    </main>

    <footer class="stage-credit">
        @include('partials.developer-credit')
    </footer>

    <button class="fullscreen-toggle" id="fullscreen-toggle" type="button" aria-label="Enter fullscreen">
        <span aria-hidden="true">⛶</span>
        <span id="fullscreen-label">Enter fullscreen</span>
    </button>

    <script id="initial-raffle-state" type="application/json">@json($initialState)</script>
    <script src="{{ asset('js/raffle-preview.js') }}?v={{ filemtime(public_path('js/raffle-preview.js')) }}" defer></script>
</body>
</html>
