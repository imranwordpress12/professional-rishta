<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\SiteSetting;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    public function home(): View
    {
        $packages = Package::query()->orderBy('display_order')->get();

        return view('public.home', [
            'packages' => $packages,
            'adminWhatsapp' => SiteSetting::getValue('admin_whatsapp_number', config('matrimonial.contact.whatsapp_number')),
        ]);
    }

    public function about(): View
    {
        return view('public.about');
    }
}
