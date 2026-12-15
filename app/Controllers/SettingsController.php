<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\SettingService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class SettingsController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly SettingService $settings,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        return $this->view('settings/index', [
            'title' => __('admin.settings_title'),
            'settings' => $this->settings->all(),
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function update(Request $request): Response
    {
        $data = $this->validate($request, [
            'cafe_name' => ['required', 'string', 'min:2', 'max:150'],
            'currency' => ['required', 'string', 'in:MAD'],
            'currency_symbol' => ['required', 'string', 'min:1', 'max:10'],
            'default_locale' => ['required', 'string', 'in:ar,fr'],
            'tax_enabled' => ['nullable', 'boolean'],
            'tax_rate' => ['required', 'decimal:2', 'min:0', 'max:100'],
            'tax_mode' => ['required', 'string', 'in:inclusive,exclusive'],
            'receipt_header' => ['nullable', 'string', 'max:500'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'shift_mode' => ['required', 'string', 'in:per_cashier,shared_register'],
            'negative_stock_policy' => ['required', 'string', 'in:block,warn,allow'],
            'stock_deduction_timing' => ['required', 'string', 'in:on_confirm,on_payment'],
        ]);

        if (!array_key_exists('tax_enabled', $request->post())) {
            $data['tax_enabled'] = '0';
        }

        $this->settings->update($data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('admin.settings_saved'));

        return $this->redirect(app_url('/settings'));
    }
}
