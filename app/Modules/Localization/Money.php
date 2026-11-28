<?php

namespace App\Modules\Localization;

use App\Models\Organization;
use Carbon\Carbon;

/**
 * AD-12: one currency per balance, default BDT, ISO API values, localized UI
 * values. Per-org overrides must be valid ISO-4217-style 3-letter codes.
 */
final class Money
{
    public function currencyFor(Organization|int|null $organization): string
    {
        $default = (string) config('localization.currency', 'BDT');

        if ($organization !== null && config('localization.currency_per_org')) {
            $model = $organization instanceof Organization
                ? $organization
                : Organization::withoutGlobalScopes()->find($organization);
            $settings = $model?->settings ?? [];
            $override = $settings['currency'] ?? null;

            if (is_string($override) && preg_match('/^[A-Z]{3}$/', $override) === 1) {
                return $override;
            }
        }

        return $default;
    }

    /**
     * @return array{rate: string, amount: string}
     */
    public function vat(float|string $amount, Organization|int|null $organization): array
    {
        if (! config('localization.vat.enabled')) {
            return ['rate' => '0.00', 'amount' => '0.00'];
        }

        $rate = (float) config('localization.vat.rate', 0);

        return [
            'rate' => $this->format($rate),
            'amount' => $this->format(round(((float) $amount * $rate) / 100, 2)),
        ];
    }

    public function format(float|string $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    public function uiDate(Carbon|string|null $date): ?string
    {
        if ($date === null) {
            return null;
        }

        $value = $date instanceof Carbon ? $date : Carbon::parse($date);

        return $value->format((string) config('localization.date_format', 'd M Y'));
    }

    public function apiDate(Carbon|string|null $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return ($date instanceof Carbon ? $date : Carbon::parse($date))->toDateString();
    }
}
