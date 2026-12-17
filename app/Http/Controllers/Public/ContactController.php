<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(): View
    {
        return view('public.contact', [
            'adminWhatsapp' => SiteSetting::getValue('admin_whatsapp_number', config('matrimonial.contact.whatsapp_number')),
            'adminEmail' => SiteSetting::getValue('admin_contact_email', config('matrimonial.contact.email')),
        ]);
    }
}
