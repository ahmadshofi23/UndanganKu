{{-- Dirender di dalam iframe pratinjau builder, jadi halaman utuh, bukan potongan. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Pratinjau belum tersedia</title>
    <style>
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center;
            padding: 24px; text-align: center; background: #faf7f2; color: #403a33;
            font-family: system-ui, -apple-system, sans-serif; line-height: 1.6;
        }
        p { margin: 0 0 12px; }
        strong { color: #2e2a26; }
        small { color: #7a736b; }
    </style>
</head>
<body>
    <div>
        <p><strong>Belum ada data contoh untuk {{ $theme->name }}.</strong></p>
        <p><small>
            Pratinjau meminjam data undangan demo yang jenis acaranya didukung tema ini.
            Jalankan <code>DemoInvitationSeeder</code>, atau tambahkan jenis acara yang
            sudah punya undangan demo.
        </small></p>
    </div>
</body>
</html>
