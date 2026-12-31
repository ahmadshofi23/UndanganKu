{{--
    Halaman tunggu buku ucapan.

    Blade biasa, bukan halaman Inertia: ini dikirim sebagai jawaban atas
    permintaan unduhan, yang bisa dibuka langsung dari tautan WhatsApp
    tanpa pernah menyentuh aplikasi Vue. Dan ia harus bisa berdiri
    sendiri — tidak ada JavaScript yang perlu dimuat untuk memuat ulang.

    Muat ulang mengarah ke URL yang sama, termasuk tanda tangannya.
    Begitu berkasnya jadi, permintaan berikutnya menjawab dengan
    Content-Disposition: attachment, dan unduhannya mulai tanpa halaman
    ini berganti.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- 15 detik: cukup longgar untuk tidak menabrak throttle:10,1 pada
         rute customer, cukup rapat untuk tidak terasa menggantung. --}}
    <meta http-equiv="refresh" content="15">
    <title>Menyiapkan buku ucapan — {{ config('app.name') }}</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #faf7f2;
            color: #26201a;
            font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
            padding: 24px;
        }
        .kartu {
            max-width: 26rem;
            text-align: center;
            background: #fff;
            border: 1px solid #e7dfd2;
            border-radius: 12px;
            padding: 32px 28px;
        }
        h1 { font-size: 1.125rem; margin: 0 0 12px; font-weight: 600; }
        p { margin: 0 0 10px; line-height: 1.6; color: #5d5349; font-size: 0.9375rem; }
        .kecil { font-size: 0.8125rem; color: #8a8073; margin-top: 18px; }
        a { color: #7a6f62; }
        /* Tanpa animasi untuk yang memintanya dimatikan. */
        @media (prefers-reduced-motion: no-preference) {
            .titik { animation: kedip 1.4s infinite; }
            @keyframes kedip { 0%, 80%, 100% { opacity: 0.25; } 40% { opacity: 1; } }
        }
    </style>
</head>
<body>
    <div class="kartu">
        <h1>Menyiapkan buku ucapan<span class="titik">…</span></h1>

        <p>
            {{ number_format($jumlah, 0, ',', '.') }} ucapan sedang disusun jadi PDF.
            Buku sebesar ini perlu waktu sebentar, jadi pengerjaannya dipindahkan
            ke latar belakang agar tidak terputus di tengah jalan.
        </p>

        <p>
            Halaman ini memeriksa sendiri setiap 15 detik. Begitu berkasnya jadi,
            unduhan mulai otomatis.
        </p>

        <p class="kecil">
            Tidak mulai juga setelah beberapa menit?
            <a href="{{ $url }}">Coba lagi</a>.
        </p>
    </div>
</body>
</html>
