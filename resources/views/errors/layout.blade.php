{{-- Plain on purpose: it must still open when the database or the build is down. --}}
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $kh }} · SPILMS</title>
    <link rel="icon" href="/favicon.png?v=2">
    <style>
        :root { color-scheme: light dark; --page: #f8fafc; --ink: #0f172a; --soft: #475569; --line: #cbd5e1; --go: #c9340f; }
        @media (prefers-color-scheme: dark) { :root { --page: #0f1013; --ink: #f8fafc; --soft: #b6bcc8; --line: #3a3f4a; --go: #d63a12; } }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: var(--page); color: var(--ink); font-family: 'Kantumruy Pro', 'Noto Sans Khmer', 'Khmer OS Siemreap', 'Leelawadee UI', system-ui, sans-serif; line-height: 1.8; }
        main { width: 100%; max-width: 560px; }
        img { width: 48px; height: 48px; }
        h1 { margin: 20px 0 4px; font-size: 28px; font-weight: 500; line-height: 1.6; }
        p { margin: 0; font-size: 16px; color: var(--soft); }
        nav { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 28px; }
        a { display: inline-flex; align-items: center; min-height: 48px; padding: 0 22px; border: 1px solid var(--line); border-radius: 10px; color: var(--ink); font-size: 16px; text-decoration: none; }
        a:first-child { background: var(--go); border-color: var(--go); color: #fff; }
        a:focus-visible { outline: 3px solid var(--ink); outline-offset: 3px; }
        small { display: block; margin-top: 28px; font-size: 14px; color: var(--soft); }
    </style>
</head>
<body>
    <main>
        <img src="/images/elms-logo.svg" alt="SPILMS">
        <h1>{{ $kh }}</h1>
        <p>{{ $khHint }}</p>
        <p lang="en">{{ $en }}</p>
        <nav>
            @if ($retry ?? false)
                <a href="">ព្យាយាមម្ដងទៀត · Try again</a>
            @endif
            <a href="/">ទៅទំព័រដើម · Go home</a>
        </nav>
        <small>{{ $code }}</small>
    </main>
</body>
</html>
