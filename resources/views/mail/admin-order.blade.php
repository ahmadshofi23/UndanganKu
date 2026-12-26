<x-mail-layout :heading="$heading" :code="$code" :action-url="$actionUrl" :action-label="$actionLabel">
    @if ($body)
        <p style="margin:0 0 14px 0;">{{ $body }}</p>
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
        <tr>
            <td style="padding:4px 0;color:#7A7A70;">Paket</td>
            <td style="padding:4px 0;">{{ $order->package->name }}</td>
        </tr>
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
