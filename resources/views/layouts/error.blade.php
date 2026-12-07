{{--
    Standalone shell for error pages (403/404/500).

    Must not touch Auth, the session or the admin sidebar: a 404 for an
    unmatched URL is rendered before any route middleware runs, so there is
    no session and no logged-in user here.
--}}
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>@yield('title') — {{ config('app.name') }}</title>
    <meta content="width=device-width, initial-scale=1" name="viewport">
    <meta name="robots" content="noindex">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/plugins/fontawesome-free/css/all.min.css">
    <link href="{{ mix('css/app.css') }}" rel="stylesheet">
</head>
<body class="ta-admin-shell">
<main class="container d-flex align-items-center justify-content-center min-vh-100 py-4">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5 px-0">
        <section class="card ta-state-card">
            <div class="card-body">
                <div class="ta-empty-state">
                    <div class="ta-empty-state__icon"><i class="fas @yield('icon')" aria-hidden="true"></i></div>
                    <h1 class="ta-page-title">@yield('code')</h1>
                    <p class="ta-page-subtitle">@yield('message')</p>
                    {{-- "/" sends admins/staff to /admin, drivers to their portal, guests to the landing page --}}
                    <a href="{{ url('/') }}" class="btn btn-default mt-3"><i class="fas fa-arrow-left" aria-hidden="true"></i> กลับหน้าหลัก</a>
                </div>
            </div>
        </section>
    </div>
</main>
</body>
</html>
