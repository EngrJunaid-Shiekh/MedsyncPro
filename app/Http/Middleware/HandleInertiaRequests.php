<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use App\Models\Setting;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'roles' => $request->user()->getRoleNames(),
                    'permissions' => $request->user()->getAllPermissions()->pluck('name'),
                ] : null,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'invoice_id' => $request->session()->get('invoice_id'),
                'sale_id' => $request->session()->get('sale_id'),
            ],
            'settings' => [
                'theme' => Setting::get('theme', 'system'),
                'date_format' => Setting::get('date_format', 'MM/DD/YYYY'),
                'language' => Setting::get('language', 'en'),
                'timezone' => Setting::get('timezone', 'UTC'),
                'currency_symbol' => Setting::get('currency_symbol', 'PKR'),
                'enable_notification_sound' => Setting::get('enable_notification_sound', '1'),
                'auto_print_receipt' => Setting::get('auto_print_receipt', '0'),
                'default_printer' => Setting::get('default_printer', ''),
                'pharmacy_name' => Setting::get('pharmacy_name', 'MedSync PRO'),
                'pharmacy_address' => Setting::get('pharmacy_address', '123 Health Care Avenue, Medical District'),
                'pharmacy_phone' => Setting::get('pharmacy_phone', '+92 300 1234567'),
                'pharmacy_email' => Setting::get('pharmacy_email', 'billing@medsyncpro.clinic'),
                'invoice_footer' => Setting::get('invoice_footer', 'Thank you for choosing MedSync PRO.'),
                'pharmacy_logo' => Setting::get('pharmacy_logo'),
                'enable_box_selling' => Setting::get('enable_box_selling', '1'),
                'enable_strip_selling' => Setting::get('enable_strip_selling', '1'),
                'enable_unit_selling' => Setting::get('enable_unit_selling', '1'),
            ],
        ];
    }
}
