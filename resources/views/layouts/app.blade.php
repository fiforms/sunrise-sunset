<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sabbath Offering & Sunset Schedule')</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; color: #1f2933; background: #f4f6f8; line-height: 1.45; }
        header.site { background: #2f4f7f; color: #fff; padding: .75rem 1.25rem; display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
        header.site a { color: #fff; text-decoration: none; }
        header.site .brand { font-weight: 600; font-size: 1.05rem; display: flex; align-items: center; gap: .6rem; }
        header.site .brand img { height: 44px; width: auto; background: #fff; border-radius: 4px; padding: 2px; }
        header.site nav { margin-left: auto; display: flex; gap: 1rem; align-items: center; }
        header.site nav a, header.site nav button { color: #fff; background: none; border: 0; font: inherit; cursor: pointer; opacity: .9; }
        header.site nav a:hover, header.site nav button:hover { opacity: 1; text-decoration: underline; }
        header.site nav .gear { opacity: 1; font-weight: 600; padding: .35rem .8rem; border: 1px solid rgba(255,255,255,.7); border-radius: 6px; }
        header.site nav .gear:hover, header.site nav .gear[aria-expanded=true] { background: rgba(255,255,255,.2); text-decoration: none; }
        main { max-width: 1100px; margin: 1.5rem auto; padding: 0 1rem; }
        .card { background: #fff; border: 1px solid #dde3ea; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem; }
        h1 { font-size: 1.5rem; margin: 0 0 .75rem; } h2 { font-size: 1.15rem; margin: 0 0 .75rem; }
        label { display: block; font-weight: 600; margin: .75rem 0 .25rem; font-size: .9rem; }
        input[type=text], input[type=email], input[type=password], input[type=number], input[type=date], select, textarea {
            width: 100%; padding: .45rem .55rem; border: 1px solid #b8c2cc; border-radius: 5px; font: inherit; background: #fff; }
        textarea { min-height: 9rem; font-family: ui-monospace, Menlo, Consolas, monospace; font-size: .85rem; }
        .btn { display: inline-block; padding: .5rem .95rem; border: 1px solid #2f4f7f; background: #2f4f7f; color: #fff; border-radius: 5px; font: inherit; cursor: pointer; text-decoration: none; }
        .btn.secondary { background: #fff; color: #2f4f7f; }
        .btn.danger { background: #fff; color: #b42318; border-color: #b42318; }
        .btn.small { padding: .25rem .6rem; font-size: .85rem; }
        .row { display: flex; gap: .75rem; flex-wrap: wrap; align-items: flex-end; }
        .row > * { flex: 1 1 140px; }
        .row > .shrink { flex: 0 0 auto; }
        .alert { padding: .65rem .9rem; border-radius: 6px; margin-bottom: 1rem; }
        .alert.ok { background: #e6f4ea; border: 1px solid #b7dfc2; }
        .alert.err { background: #fdecea; border: 1px solid #f5c2bd; }
        .alert ul { margin: 0; padding-left: 1.2rem; }
        .muted { color: #5f6c7b; font-size: .875rem; }
        table.admin { width: 100%; border-collapse: collapse; }
        table.admin th, table.admin td { padding: .35rem .4rem; border-bottom: 1px solid #e5eaf0; text-align: left; vertical-align: middle; }
        table.admin th { font-size: .8rem; color: #5f6c7b; }
        table.admin input { padding: .3rem .4rem; }
        .checks { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: .25rem .75rem; }
        .checks label { font-weight: 400; margin: 0; display: flex; gap: .4rem; align-items: center; }
        .zip-row { display: grid; grid-template-columns: 140px 1fr; gap: .5rem; margin-bottom: .4rem; }
        .scroll { overflow-x: auto; }
        footer.site { max-width: 1100px; margin: 2rem auto 1.5rem; padding: 0 1rem; text-align: center; }
        footer.site a { color: #2f4f7f; }
        @media print { header.site, footer.site, .noprint { display: none !important; } body { background: #fff; } .card { border: 0; padding: 0; } }
    </style>
    @stack('head')
</head>
<body>
<header class="site">
    <a class="brand" href="{{ route('home') }}">
        @if (\App\Support\Branding::logo())<img src="{{ route('branding.logo') }}" alt="">@endif
        <span>{{ \App\Models\Setting::get('org_name') }}</span>
    </a>
    <nav>
        @yield('header-tools')
        @auth
            <a href="{{ route('admin.offerings') }}">Offerings</a>
            <a href="{{ route('admin.cities') }}">Locations</a>
            <a href="{{ route('admin.settings') }}">Settings</a>
            <form method="post" action="{{ route('logout') }}" style="margin:0">@csrf<button>Log out</button></form>
        @else
            <a href="{{ route('login') }}">Admin</a>
        @endauth
    </nav>
</header>
<main>
    @if (session('status'))<div class="alert ok">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="alert err"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
<footer class="site muted noprint">
    Sunrise-Sunset is free software. View the source on <a href="https://github.com/fiforms/sunrise-sunset" target="_blank" rel="noopener">GitHub</a>.
</footer>
@stack('scripts')
</body>
</html>
