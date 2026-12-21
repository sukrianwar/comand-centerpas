<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Approval Pengecekan Mobil Tangki</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;background-color:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background-color:#1e3a5f;color:#ffffff;padding:20px 24px;">
                            <p style="margin:0;font-size:12px;letter-spacing:1px;text-transform:uppercase;opacity:0.75;">PT. Prakarsa Alam Segar — Command Center</p>
                            <h1 style="margin:6px 0 0;font-size:20px;line-height:1.3;">Permintaan Approval Pengecekan Mobil Tangki</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
                                Petugas <strong>{{ $inspection->user?->name ?? '-' }}</strong> telah mengirim hasil pengecekan mobil tangki
                                dengan nomor <strong>{{ $inspection->code() }}</strong>. Mohon tinjau dan berikan keputusan approval.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0;border-radius:8px;margin-bottom:20px;">
                                <tr>
                                    <td style="padding:10px 14px;background-color:#f8fafc;width:35%;font-size:13px;color:#64748b;">Plat Nomor</td>
                                    <td style="padding:10px 14px;font-size:13px;font-weight:bold;">{{ $inspection->plate_number }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 14px;background-color:#f8fafc;font-size:13px;color:#64748b;">Nama Sopir</td>
                                    <td style="padding:10px 14px;font-size:13px;">{{ $inspection->driver_name }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 14px;background-color:#f8fafc;font-size:13px;color:#64748b;">Perusahaan</td>
                                    <td style="padding:10px 14px;font-size:13px;">{{ $inspection->company ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 14px;background-color:#f8fafc;font-size:13px;color:#64748b;">Waktu Pengecekan</td>
                                    <td style="padding:10px 14px;font-size:13px;">{{ $inspection->inspected_at?->format('d M Y, H:i') }} WIB</td>
                                </tr>
                            </table>

                            <h2 style="margin:0 0 10px;font-size:15px;">Hasil Checklist</h2>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;border:1px solid #e2e8f0;margin-bottom:20px;">
                                <tr style="background-color:#2563eb;color:#ffffff;">
                                    <th align="left" style="padding:8px 12px;font-size:12px;">Item Pengecekan</th>
                                    <th align="left" style="padding:8px 12px;font-size:12px;width:110px;">Hasil</th>
                                    <th align="left" style="padding:8px 12px;font-size:12px;">Catatan</th>
                                    <th align="left" style="padding:8px 12px;font-size:12px;width:120px;">Dokumentasi</th>
                                </tr>
                                @foreach($inspection->answers as $answer)
                                    <tr style="border-top:1px solid #e2e8f0;">
                                        <td style="padding:8px 12px;font-size:13px;">{{ $answer->item_name }}</td>
                                        <td style="padding:8px 12px;font-size:13px;font-weight:bold;color:{{ $answer->result === 'ok' ? '#047857' : '#b91c1c' }};">
                                            {{ \App\Models\TankInspection::RESULTS[$answer->result] ?? $answer->result }}
                                        </td>
                                        <td style="padding:8px 12px;font-size:13px;color:#475569;">{{ $answer->notes ?: '-' }}</td>
                                        <td style="padding:8px 12px;font-size:13px;">
                                            @if(! empty($answerPhotoUrls[$answer->id]))
                                                @foreach($answerPhotoUrls[$answer->id] as $photoIndex => $photoUrl)
                                                    @if(! $loop->first)
                                                        <br>
                                                    @endif
                                                    <a href="{{ $photoUrl }}" style="color:#2563eb;font-weight:bold;text-decoration:underline;">Lihat Foto {{ $photoIndex + 1 }}</a>
                                                @endforeach
                                            @else
                                                -
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </table>

                            @if($inspection->notes)
                                <p style="margin:0 0 20px;font-size:13px;line-height:1.6;">
                                    <strong>Catatan Petugas:</strong><br>
                                    {{ $inspection->notes }}
                                </p>
                            @endif

                            <p style="margin:0 0 12px;font-size:13px;line-height:1.6;">
                                Klik tombol di bawah untuk membuka halaman konfirmasi (disarankan) dan melampirkan catatan approval.
                            </p>

                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin-bottom:20px;">
                                <tr>
                                    <td style="padding-right:10px;">
                                        <a href="{{ $approveUrl }}" style="display:inline-block;background-color:#047857;color:#ffffff;text-decoration:none;padding:12px 20px;border-radius:8px;font-size:14px;font-weight:bold;">
                                            Tinjau &amp; Setujui
                                        </a>
                                    </td>
                                    <td>
                                        <a href="{{ $rejectUrl }}" style="display:inline-block;background-color:#b91c1c;color:#ffffff;text-decoration:none;padding:12px 20px;border-radius:8px;font-size:14px;font-weight:bold;">
                                            Tinjau &amp; Tolak
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">
                                Link approval berlaku sampai {{ $expiresAt->format('d M Y, H:i') }} WIB dan hanya untuk email {{ $approverEmail }}.
                                Jika Anda tidak merasa diminta memberikan approval, abaikan email ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
