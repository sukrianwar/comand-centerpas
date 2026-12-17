<?php

namespace App\Http\Controllers;

use App\Models\TankInspection;
use App\Models\TankInspectionSetting;
use Illuminate\Http\RedirectResponse;

class TankInspectionSettingsController extends Controller
{
    public function toggle(string $channel): RedirectResponse
    {
        $this->authorize('manageSettings', TankInspection::class);

        $settings = TankInspectionSetting::current();

        if ($channel === 'email') {
            $settings->update(['email_enabled' => ! $settings->email_enabled]);
            $label = 'Email';
            $enabled = $settings->email_enabled;
        } elseif ($channel === 'whatsapp') {
            $settings->update(['wa_enabled' => ! $settings->wa_enabled]);
            $label = 'WhatsApp';
            $enabled = $settings->wa_enabled;
        } else {
            abort(404);
        }

        return redirect()
            ->back()
            ->with('success', "Notifikasi {$label} berhasil ".($enabled ? 'diaktifkan.' : 'dinonaktifkan.'));
    }
}
