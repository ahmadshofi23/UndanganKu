<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    {{-- Halaman kondisi khusus memakai gaya etalase, bukan gaya tema, dan
         dijaga di bawah 100 KB (dokumen 10 §6). --}}
    <style>
        :root{--bg:#FAF7F2;--surface:#fff;--text:#2E2A26;--muted:#7A736B;
              --line:#E5DDD0;--primary:#8A9A5B;--primary-dark:#5F6C3C}
        *{box-sizing:border-box}
        body{margin:0;min-height:100dvh;display:grid;place-items:center;padding:24px;
             background:var(--bg);color:var(--text);
             font-family:Inter,system-ui,-apple-system,sans-serif;line-height:1.6}
        .card{max-width:420px;width:100%;background:var(--surface);border:1px solid var(--line);
              border-radius:16px;padding:32px 24px;text-align:center;
              box-shadow:0 4px 12px rgba(46,42,38,.08)}
        h1{margin:0 0 12px;font-family:"Cormorant Garamond",Georgia,serif;
           font-size:1.6rem;line-height:1.25;font-weight:600}
        p{margin:0 0 24px;color:var(--muted);font-size:.95rem}
        .actions{display:flex;flex-direction:column;gap:10px}
        .btn{display:inline-block;padding:12px 20px;border-radius:10px;text-decoration:none;
             border:1px solid var(--line);color:var(--text);font-size:.9rem;font-weight:500}
        .btn-primary{background:var(--primary);border-color:var(--primary);color:#fff}
        .btn-primary:hover{background:var(--primary-dark);border-color:var(--primary-dark)}
        .brand{margin-top:24px;font-size:.75rem;color:var(--muted);letter-spacing:.04em}
    </style>
</head>
<body>
<div class="card">
    @yield('body')
    <div class="brand">{{ config('app.name') }}</div>
</div>
</body>
</html>
