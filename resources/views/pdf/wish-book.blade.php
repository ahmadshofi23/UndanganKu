{{--
    Buku ucapan untuk dicetak atau disimpan.

    Dompdf, bukan peramban tanpa kepala: ini berkas teks, dan menukar
    seluruh ketergantungan Node + Chrome di server demi tipografi yang
    sedikit lebih baik bukan pertukaran yang sepadan — apalagi untuk
    aplikasi yang penyebarannya belum ditentukan.

    Dompdf hanya mengerti sebagian kecil CSS: tanpa flexbox, tanpa grid,
    tanpa properti logis. Jadi tata letaknya sengaja sederhana.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Ucapan — {{ $title }}</title>
    <style>
        @page { margin: 28mm 20mm 22mm 20mm; }

        /* DejaVu ikut dibundel dompdf dan memuat seluruh glif yang
           dipakai bahasa Indonesia. Font merek butuh berkas TTF yang
           harus ikut ke repositori dan dimuat tiap render; untuk berkas
           yang sebagian besar isinya teks orang lain, itu tidak sepadan. */
        body {
            font-family: 'DejaVu Serif', serif;
            font-size: 10.5pt;
            line-height: 1.55;
            color: #26201a;
        }

        .sampul { text-align: center; padding-top: 48mm; }
        .sampul .jenis { font-size: 9pt; letter-spacing: 3pt; text-transform: uppercase; color: #7a6f62; }

        /* 20pt, bukan 26: A5 dikurangi margin hanya menyisakan 108mm, dan
           judul sepanjang "The Wedding of Ayu & Rizky" patah dengan "&"
           menggantung sendirian di ujung baris. line-height display juga
           harus rapat — 1.55 milik teks isi membuat dua barisnya renggang
           seperti dua judul terpisah. */
        .sampul h1 { font-size: 20pt; font-weight: normal; line-height: 1.25; margin: 9mm 0 0 0; }
        .sampul .tanggal { margin-top: 6mm; font-size: 11pt; color: #5d5349; }
        .sampul .jumlah { margin-top: 18mm; font-size: 10pt; color: #7a6f62; }

        .ucapan { padding-bottom: 7mm; }
        .ucapan .nama { font-size: 11pt; }
        .ucapan .pesan { margin: 2mm 0 0 0; }
        .ucapan .jejak { margin-top: 1.5mm; font-size: 8.5pt; color: #8a8073; }

        .garis { border-bottom: 0.4pt solid #ddd5c8; margin-bottom: 7mm; }
    </style>
</head>
<body>
    <div class="sampul">
        <p class="jenis">Buku Ucapan</p>
        <h1>{{ $title }}</h1>
        @if ($date)
            <p class="tanggal">{{ $date }}</p>
        @endif
        <p class="jumlah">{{ count($wishes) }} ucapan dari para tamu</p>
    </div>

    <div style="page-break-before: always;"></div>

    @foreach ($wishes as $wish)
        {{--
            page-break-inside dihormati dompdf untuk blok: satu ucapan
            tidak boleh terbelah dua halaman di tengah kalimat.
        --}}
        <div class="ucapan" style="page-break-inside: avoid;">
            <p class="nama"><strong>{{ $wish['name'] }}</strong></p>
            <p class="pesan">{{ $wish['message'] }}</p>
            <p class="jejak">{{ $wish['at'] }}{{ $wish['attendance'] ? ' · '.$wish['attendance'] : '' }}</p>
        </div>
        @if (! $loop->last)
            <div class="garis"></div>
        @endif
    @endforeach
</body>
</html>
