<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\SettingRepository;
use Core\Auth;
use Core\Database;

final class SettingService
{
    /** @var array<string, string> */
    private const ALLOWED_KEYS = [
        'cafe_name' => 'string',
        'currency' => 'string',
        'currency_symbol' => 'string',
        'timezone' => 'string',
        'default_locale' => 'string',
        'tax_enabled' => 'boolean',
        'tax_rate' => 'decimal',
        'tax_mode' => 'string',
        'receipt_header' => 'string',
        'receipt_footer' => 'string',
        'shift_mode' => 'string',
        'negative_stock_policy' => 'string',
        'stock_deduction_timing' => 'string',
    ];

    public function __construct(
        private readonly Database $db,
        private readonly SettingRepository $settings,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        $this->auth->authorize('settings.manage');
        $raw = $this->settings->allGlobal();
        $result = [];
        foreach (self::ALLOWED_KEYS as $key => $type) {
            $result[$key] = $raw[$key]['setting_value'] ?? '';
        }
        return $result;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function update(array $input, string $ipAddress, string $userAgent): void
    {
        $this->auth->authorize('settings.manage');

        $current = $this->settings->allGlobal();
        $oldChanged = [];
        $newChanged = [];

        $normalized = $this->normalizeInput($input);

        $this->db->transaction(function () use ($normalized, $current, &$oldChanged, &$newChanged, $ipAddress, $userAgent): void {
            foreach ($normalized as $key => $value) {
                $prev = $current[$key]['setting_value'] ?? '';
                if ($prev !== $value) {
                    $oldChanged[$key] = $prev;
                    $newChanged[$key] = $value;
                    $this->settings->upsertGlobal($key, $value, self::ALLOWED_KEYS[$key]);
                }
            }

            if ($newChanged !== []) {
                $this->audit->log(
                    'settings.updated',
                    'setting',
                    null,
                    $oldChanged,
                    $newChanged,
                    null,
                    null,
                    $ipAddress,
                    $userAgent
                );
            }
        });
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    private function normalizeInput(array $input): array
    {
        $out = [];
        foreach (self::ALLOWED_KEYS as $key => $type) {
            if (!array_key_exists($key, $input)) {
                continue;
            }
            $val = $input[$key];
            if ($type === 'boolean') {
                $out[$key] = in_array($val, [true, 1, '1', 'true', 'on'], true) ? '1' : '0';
            } elseif ($key === 'tax_rate') {
                $numStr = trim((string) $val);
                [$w, $f] = array_pad(explode('.', $numStr, 2), 2, '0');
                $w = $w === '' ? '0' : ltrim($w, '0');
                $out[$key] = ($w === '' ? '0' : $w) . '.' . str_pad(substr($f, 0, 2), 2, '0');
            } else {
                $out[$key] = trim((string) $val);
            }
        }
        return $out;
    }
}
