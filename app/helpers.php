<?php

/**
 * Global helpers shared by controllers, services and Blade views.
 */

if (!function_exists('money')) {
    /**
     * Format an amount in Tunisian dinar — the marketplace currency (§ devise).
     *
     * The dinar has 3 decimals (1 DT = 1000 millimes), so 12.50 is displayed
     * as "12,500 DT", which is how Tunisian menus quote prices.
     *
     * @param  int|float|string|null  $amount
     */
    function money(int|float|string|null $amount, int $decimals = 3): string
    {
        return number_format((float) ($amount ?? 0), $decimals, ',', ' ') . ' DT';
    }
}

if (!function_exists('money_plain')) {
    /**
     * Same amount without the currency suffix (JS payloads, charts…).
     */
    function money_plain(int|float|string|null $amount, int $decimals = 3): string
    {
        return number_format((float) ($amount ?? 0), $decimals, ',', ' ');
    }
}
