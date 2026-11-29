<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Zoniq API</title>

        <style>
            :root { color-scheme: light dark; }
            * { box-sizing: border-box; }
            body {
                margin: 0;
                min-height: 100vh;
                display: grid;
                place-items: center;
                padding: 2rem;
                background: #f6f7f9;
                color: #1b1b18;
                font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
                line-height: 1.6;
            }
            main { max-width: 42rem; }
            h1 { margin: 0 0 0.75rem; font-size: 2rem; letter-spacing: -0.02em; }
            p { margin: 0 0 1rem; color: #46464a; }
            ul { margin: 0 0 1.5rem; padding-left: 1.25rem; }
            a { color: #2563eb; }
            code { background: #e8eaee; border-radius: 4px; padding: 0.1rem 0.35rem; }
            @media (prefers-color-scheme: dark) {
                body { background: #121317; color: #ededec; }
                p { color: #b1b1b5; }
                code { background: #2a2c33; }
                a { color: #8ab4ff; }
            }
        </style>
    </head>
    <body>
        <main>
            <h1>Zoniq API</h1>
            <p>
                Property management API backend. This service exposes the JSON
                API v1 for staff, renters, platform admins and payment webhooks.
            </p>
            @if (class_exists(\Dedoc\Scramble\Scramble::class))
                <p>Interactive API documentation is available at:</p>
                <ul>
                    <li><a href="{{ url('/docs/api') }}"><code>/docs/api</code></a> — staff</li>
                    <li><a href="{{ url('/docs/renter') }}"><code>/docs/renter</code></a> — renter</li>
                    <li><a href="{{ url('/docs/platform') }}"><code>/docs/platform</code></a> — platform</li>
                    <li><a href="{{ url('/docs/webhooks') }}"><code>/docs/webhooks</code></a> — webhooks</li>
                </ul>
            @else
                <p>API documentation is not included in this build.</p>
            @endif
            <p>
                The web application is a separate Vue SPA. Source, specifications
                and release status live in the <code>pms-be</code> repository.
            </p>
        </main>
    </body>
</html>
