{{--
    Tabel-based dan tanpa gambar latar: klien email lama (Outlook desktop,
    beberapa webmail lokal) mengabaikan flexbox dan grid sepenuhnya.
    Tidak ada pixel pelacak dan tidak ada tautan pelacak (dokumen 13 §4).
--}}
@props([
    'heading',
    'code',
    'actionUrl' => null,
    'actionLabel' => 'Buka',
    // Baris pelacakan hanya masuk akal untuk surat ke pelanggan; admin
    // punya dashboard, dan menyuruhnya "lacak pesanan Anda" salah alamat.
    'tracking' => true,
])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $heading }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F7F5F0;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="background-color:#F7F5F0;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"
                       style="width:600px;max-width:100%;background-color:#FFFFFF;border-radius:12px;
                              border:1px solid #E6E1D7;">

                    <tr>
                        <td style="padding:24px 28px 0 28px;font-family:Georgia,'Times New Roman',serif;
                                   font-size:20px;color:#3F4A33;">
                            Undangan<span style="color:#A08A4B;">Ku</span>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:16px 28px 0 28px;font-family:Georgia,'Times New Roman',serif;
                                   font-size:24px;line-height:1.3;color:#2F3728;">
                            {{ $heading }}
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:12px 28px 0 28px;font-family:Arial,Helvetica,sans-serif;
                                   font-size:15px;line-height:1.65;color:#3A3A35;">
                            {{ $slot }}
                        </td>
                    </tr>

                    @isset($actionUrl)
                        <tr>
                            <td style="padding:24px 28px 0 28px;">
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                    <tr>
                                        <td style="background-color:#8A9A5B;border-radius:8px;">
                                            <a href="{{ $actionUrl }}"
                                               style="display:inline-block;padding:12px 22px;
                                                      font-family:Arial,Helvetica,sans-serif;font-size:15px;
                                                      color:#FFFFFF;text-decoration:none;">
                                                {{ $actionLabel }}
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    @endisset

                    <tr>
                        <td style="padding:28px 28px 24px 28px;font-family:Arial,Helvetica,sans-serif;
                                   font-size:12px;line-height:1.6;color:#7A7A70;border-top:1px solid #EFEBE3;
                                   margin-top:24px;">
                            {{ __('notifications.footer', ['code' => $code]) }}
                            @if ($tracking)
                                <br>
                                Lacak pesanan Anda di
                                <a href="{{ route('order.track') }}" style="color:#6E7F4A;">{{ route('order.track') }}</a>
                            @endif
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
