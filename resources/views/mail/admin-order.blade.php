<x-mail-layout :heading="$heading" :code="$code" :action-url="$actionUrl" :action-label="$actionLabel"
               :tracking="false">
    @if ($body)
        {{--
            pre-line: $body kadang berisi beberapa baris — daftar catatan
            revisi, atau isian formulir pesanan baru. Tanpa ini semuanya
            menyatu jadi satu paragraf panjang di klien email.
        --}}
        <p style="margin:0 0 14px 0;white-space:pre-line;">{{ $body }}</p>
    @endif

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
           style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#3A3A35;">
        <tr>
            <td style="padding:4px 0;color:#7A7A70;width:130px;">Kode pesanan</td>
            <td style="padding:4px 0;">{{ $order->code }}</td>
        </tr>
        <tr>
            <td style="padding:4px 0;color:#7A7A70;">Customer</td>
            <td style="padding:4px 0;">{{ $order->client->name }}</td>
        </tr>
        @if ($order->client->phone)
            {{--
                Nomornya ikut di semua pemberitahuan: apa pun kabarnya,
                langkah berikutnya hampir selalu menghubungi orangnya.
            --}}
            <tr>
                <td style="padding:4px 0;color:#7A7A70;">WhatsApp</td>
                <td style="padding:4px 0;">{{ $order->client->phone }}</td>
            </tr>
        @endif
        <tr>
            <td style="padding:4px 0;color:#7A7A70;">Paket</td>
            <td style="padding:4px 0;">{{ $order->package->name }}</td>
        </tr>
        @if ($order->theme)
            <tr>
                <td style="padding:4px 0;color:#7A7A70;">Tema</td>
                <td style="padding:4px 0;">{{ $order->theme->name }}</td>
            </tr>
        @endif
        @if ($order->requested_slug)
            <tr>
                <td style="padding:4px 0;color:#7A7A70;">Alamat diminta</td>
                <td style="padding:4px 0;">{{ $order->requested_slug }}</td>
            </tr>
        @endif
        <tr>
            <td style="padding:4px 0;color:#7A7A70;">Status</td>
            <td style="padding:4px 0;">{{ $order->status->label() }}</td>
        </tr>
        @if ($order->event_date)
            <tr>
                <td style="padding:4px 0;color:#7A7A70;">Tanggal acara</td>
                <td style="padding:4px 0;">{{ $order->event_date->translatedFormat('j F Y') }}</td>
            </tr>
        @endif
    </table>
</x-mail-layout>
