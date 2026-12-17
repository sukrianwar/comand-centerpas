<?php

namespace App\Support;

use App\Models\TankInspection;
use App\Models\TankInspectionSetting;

class TankInspectionNotifier
{
    /**
     * Kirim/antrekan notifikasi email dan WhatsApp sesuai pengaturan aktif.
     *
     * @return array{email: array, whatsapp: array}
     */
    public static function notify(TankInspection $inspection): array
    {
        $settings = TankInspectionSetting::current();

        $email = $settings->email_enabled
            ? TankInspectionApproval::send($inspection)
            : ['configured' => 0, 'queued' => 0, 'errors' => []];

        $whatsapp = $settings->wa_enabled
            ? TankInspectionWhatsApp::sendApproval($inspection)
            : ['configured' => 0, 'queued' => 0, 'errors' => []];

        $email['enabled'] = $settings->email_enabled;
        $whatsapp['enabled'] = $settings->wa_enabled;

        return [
            'email' => $email,
            'whatsapp' => $whatsapp,
        ];
    }
}
