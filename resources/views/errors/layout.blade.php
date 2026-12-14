<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('code') — @yield('title') | myreservation.space</title>
    <style>
        :root { color-scheme: light dark; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f8f5f9;
            color: #231428;
        }
        @media (prefers-color-scheme: dark) {
            body { background: #140b18; color: #f6eef8; }
            .card { background: #1e1124; border-color: rgba(255, 255, 255, 0.12); }
            .desc { color: #c7b5ce; }
            .btn-secondary { background: rgba(255,255,255,0.08); color: #f6eef8; border-color: rgba(255,255,255,0.16); }
        }
        .card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border: 1px solid #e5d8ea;
            border-radius: 24px;
            padding: 36px 28px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(23, 12, 27, 0.08);
        }
        .brand {
            font-weight: 800;
            font-size: 13px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #7e3f7d;
        }
        .code {
            margin-top: 16px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 56px;
            font-weight: 800;
            line-height: 1;
            color: #7e3f7d;
        }
        h1 {
            margin-top: 12px;
            font-size: 22px;
            font-weight: 700;
            line-height: 1.25;
        }
        .desc {
            margin-top: 10px;
            font-size: 14px;
            line-height: 1.6;
            color: #5b4963;
        }
        .actions {
            margin-top: 26px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 20px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-primary {
            background: #7e3f7d;
            color: #ffffff;
        }
        .btn-primary:hover { background: #693268; }
        .btn-secondary {
            background: #f5eff7;
            color: #231428;
            border-color: #dfd0e5;
        }
    </style>
</head>
<body>
    <main class="card" role="main">
        <div class="brand">myreservation.space</div>
        <div class="code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p class="desc">@yield('message')</p>
        <div class="actions">
            <a href="/" class="btn btn-primary">Back to Home</a>
            @hasSection('secondary_action')
                @yield('secondary_action')
            @else
                <button type="button" onclick="window.location.reload()" class="btn btn-secondary">Try Again</button>
            @endif
        </div>
    </main>
</body>
</html>
