<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'adminWhatsapp' => SiteSetting::getValue('admin_whatsapp_number', ''),
            'adminEmail' => SiteSetting::getValue('admin_contact_email', ''),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'admin_whatsapp_number' => ['nullable', 'string', 'max:20'],
            'admin_contact_email' => ['nullable', 'email', 'max:255'],
        ]);

        SiteSetting::setValue(
            'admin_whatsapp_number',
            filled($data['admin_whatsapp_number'] ?? null) ? trim((string) $data['admin_whatsapp_number']) : null
        );
        SiteSetting::setValue(
            'admin_contact_email',
            filled($data['admin_contact_email'] ?? null) ? strtolower(trim((string) $data['admin_contact_email'])) : null
        );

        return back()->with('status', 'Contact settings updated.');
    }
}
