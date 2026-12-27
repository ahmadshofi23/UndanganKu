<x-mail-layout :heading="$heading" :code="$code" :action-url="$actionUrl" :action-label="$actionLabel">
    <p style="margin:0 0 18px 0;">{{ $intro }}</p>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
           style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#3A3A35;">
        <tr>
            <td style="padding:4px 0;color:#7A7A70;width:200px;">Tamu diundang</td>
            <td style="padding:4px 0;">{{ $recap['invited'] }}</td>
        </tr>
        <tr>
            <td style="padding:4px 0;color:#7A7A70;">Membuka undangan</td>
            <td style="padding:4px 0;">{{ $recap['opened'] }}</td>
        </tr>
        <tr>
            <td style="padding:4px 0;color:#7A7A70;">Menyatakan hadir</td>
            <td style="padding:4px 0;">
                {{ $recap['attending'] }} balasan · {{ $recap['headcount'] }} orang
            </td>
        </tr>
        <tr>
            <td style="padding:4px 0;color:#7A7A70;">Menyatakan tidak hadir</td>
            <td style="padding:4px 0;">{{ $recap['declined'] }}</td>
        </tr>
        @if ($recap['unsure'] > 0)
            <tr>
                <td style="padding:4px 0;color:#7A7A70;">Masih ragu</td>
                <td style="padding:4px 0;">{{ $recap['unsure'] }}</td>
            </tr>
        @endif

        {{--
            Angka check-in hanya muncul kalau memang ada datanya. Tanpa
            scanner, baris bernilai nol akan terbaca sebagai "tidak ada
            yang datang".
        --}}
        @if ($recap['checked_in'] > 0)
            <tr>
                <td style="padding:4px 0;color:#7A7A70;">Tercatat hadir di lokasi</td>
                <td style="padding:4px 0;">
                    {{ $recap['checked_in'] }} tamu · {{ $recap['checked_in_headcount'] }} orang
                </td>
            </tr>
        @endif

        <tr>
            <td style="padding:4px 0;color:#7A7A70;">Ucapan masuk</td>
            <td style="padding:4px 0;">{{ $recap['wishes'] }}</td>
        </tr>
    </table>

    @if ($recap['checked_in'] === 0)
        <p style="margin:16px 0 0 0;font-size:13px;color:#7A7A70;">
            Angka di atas berasal dari balasan RSVP tamu, yaitu siapa yang menyatakan
            akan datang — bukan catatan kehadiran di lokasi.
        </p>
    @endif

    @if ($recap['latest_wishes'])
        <p style="margin:24px 0 10px 0;font-weight:bold;">Beberapa ucapan yang masuk</p>

        @foreach ($recap['latest_wishes'] as $wish)
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
                   style="margin:0 0 10px 0;background-color:#FAF8F4;border-radius:8px;">
                <tr>
                    <td style="padding:12px 14px;font-family:Arial,Helvetica,sans-serif;
                               font-size:14px;line-height:1.6;color:#3A3A35;">
                        <span style="color:#6E7F4A;font-weight:bold;">{{ $wish['name'] }}</span><br>
                        {{ $wish['message'] }}
                    </td>
                </tr>
            </table>
        @endforeach

        @if ($recap['wishes'] > count($recap['latest_wishes']))
            <p style="margin:0;font-size:13px;color:#7A7A70;">
                Dan {{ $recap['wishes'] - count($recap['latest_wishes']) }} ucapan lainnya,
                bisa dibaca semua di halaman undangan.
            </p>
        @endif
    @endif
</x-mail-layout>
