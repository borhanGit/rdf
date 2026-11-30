<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — {{ setting('site_name', config('app.name')) }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans Bengali", sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            color: #1e293b;
            padding: 1.5rem;
        }
        .card {
            max-width: 420px;
            width: 100%;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            padding: 2.5rem 2rem;
            text-align: center;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        }
        .logo { max-height: 48px; width: auto; margin-bottom: 1rem; }
        .brand { font-size: 0.9rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #f97316; margin-bottom: 1.25rem; }
        .code { font-size: 3rem; font-weight: 800; color: #cbd5e1; line-height: 1; }
        h1 { font-size: 1.25rem; font-weight: 700; margin: 0.75rem 0 0.5rem; }
        p { font-size: 0.9rem; color: #64748b; line-height: 1.6; }
        .actions { display: flex; gap: 0.75rem; justify-content: center; margin-top: 1.75rem; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            min-height: 44px; padding: 0 1.25rem; border-radius: 0.75rem;
            font-size: 0.875rem; font-weight: 600; text-decoration: none;
            transition: all 0.2s ease;
        }
        .btn-primary { background: #f97316; color: #fff; border: 1px solid #f97316; }
        .btn-primary:hover { background: #ea580c; }
        .btn-ghost { background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }
        .btn-ghost:hover { background: #f1f5f9; }
        @media (prefers-color-scheme: dark) {
            body { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #e2e8f0; }
            .card { background: #1c2434; border-color: #334155; box-shadow: none; }
            .code { color: #475569; }
            p { color: #94a3b8; }
            .btn-ghost { background: #0f172a; color: #cbd5e1; border-color: #334155; }
            .btn-ghost:hover { background: #1e293b; }
        }
    </style>
</head>
<body>
    <div class="card">
        @if (setting('site_logo'))
            <img src="{{ asset('storage/' . setting('site_logo')) }}" alt="{{ setting('site_name', config('app.name')) }}" class="logo">
        @endif
        <div class="brand">{{ setting('site_name', config('app.name')) }}</div>
        <div class="code">403</div>
        <h1>Access denied</h1>
        <p>You don't have permission to view this page. If you believe this is a mistake, contact the administrator.</p>
        <div class="actions">
            <button type="button" onclick="history.length > 1 ? history.back() : window.location.assign('{{ url('/') }}')" class="btn btn-ghost">Go back</button>
            <a href="{{ url('/') }}" class="btn btn-primary">Back to home</a>
        </div>
    </div>
</body>
</html>
