@php
    $displayRecipient = filled($recipientName ?? null) ? $recipientName : 'Teknisi';
    $displayNamaBarang = filled($namaBarang ?? null) ? $namaBarang : 'Barang Tidak Diketahui';
    $displayKodeBarang = filled($kodeBarang ?? null) ? $kodeBarang : '-';
    $displaySatuan = filled($satuan ?? null) ? $satuan : 'unit';
    $sisaValue = max(0, (int) ($sisaStok ?? 0));
    $minimumValue = max(0, (int) ($stokMinimum ?? 0));
    $kekuranganValue = max(0, $minimumValue - $sisaValue);
    $sisaFormatted = number_format($sisaValue, 0, ',', '.');
    $minimumFormatted = number_format($minimumValue, 0, ',', '.');
    $kekuranganFormatted = number_format($kekuranganValue, 0, ',', '.');
    $actionUrl = filled($rekapUrl ?? null)
        ? $rekapUrl
        : (\Illuminate\Support\Facades\Route::has('rekap.index') ? route('rekap.index') : url('/'));
    $appName = filled(config('app.name')) ? config('app.name') : 'Rekam Aset dan Material';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peringatan Stok Menipis - {{ $appName }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f4f6; font-family: Arial, Helvetica, sans-serif; color: #1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f3f4f6; padding: 24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="max-width: 600px; width: 100%; background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 6px; overflow: hidden;">
                    <tr>
                        <td style="background-color: #b91c1c; padding: 18px 24px; color: #ffffff;">
                            <h1 style="margin: 0; font-size: 18px; line-height: 1.4; font-weight: bold;">
                                Peringatan Stok Menipis
                            </h1>
                            <p style="margin: 4px 0 0 0; font-size: 13px; color: #fee2e2;">
                                {{ $appName }}
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 24px; font-size: 14px; line-height: 1.6; color: #374151;">
                            <p style="margin: 0 0 12px 0;">
                                Halo, <strong>{{ $displayRecipient }}</strong>!
                            </p>
                            <p style="margin: 0 0 18px 0;">
                                Stok <strong>{{ $displayNamaBarang }}</strong> ({{ $displayKodeBarang }}) turun di bawah batas minimum yang telah ditetapkan.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse: collapse; margin-bottom: 20px; border: 1px solid #e5e7eb;">
                                <tr>
                                    <td style="padding: 10px 12px; background-color: #f9fafb; border-bottom: 1px solid #e5e7eb; font-weight: bold; width: 42%;">Nama Barang</td>
                                    <td style="padding: 10px 12px; border-bottom: 1px solid #e5e7eb;">{{ $displayNamaBarang }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 12px; background-color: #f9fafb; border-bottom: 1px solid #e5e7eb; font-weight: bold;">Kode Barang</td>
                                    <td style="padding: 10px 12px; border-bottom: 1px solid #e5e7eb;">{{ $displayKodeBarang }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 12px; background-color: #f9fafb; border-bottom: 1px solid #e5e7eb; font-weight: bold;">Sisa Stok</td>
                                    <td style="padding: 10px 12px; border-bottom: 1px solid #e5e7eb; color: #b91c1c; font-weight: bold;">{{ $sisaFormatted }} {{ $displaySatuan }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 12px; background-color: #f9fafb; border-bottom: 1px solid #e5e7eb; font-weight: bold;">Stok Minimum</td>
                                    <td style="padding: 10px 12px; border-bottom: 1px solid #e5e7eb;">{{ $minimumFormatted }} {{ $displaySatuan }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 12px; background-color: #f9fafb; font-weight: bold;">Kekurangan</td>
                                    <td style="padding: 10px 12px;">{{ $kekuranganFormatted }} {{ $displaySatuan }}</td>
                                </tr>
                            </table>

                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 20px 0;">
                                <tr>
                                    <td align="center" style="background-color: #1d4ed8; border-radius: 4px;">
                                        <a href="{{ $actionUrl }}" style="display: inline-block; padding: 11px 20px; font-size: 14px; font-weight: bold; color: #ffffff; text-decoration: none;">
                                            Lihat Rekapitulasi
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 8px 0; font-size: 13px; color: #6b7280;">
                                Email ini dikirim otomatis kepada akun berperan Teknisi.
                            </p>
                            <p style="margin: 0; font-size: 13px; color: #374151;">
                                Salam,<br>
                                <strong>{{ $appName }}</strong>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
