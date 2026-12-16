<?php
declare(strict_types=1);

/**
 * Pure checkout-health logic. No WordPress calls in here, so it can be
 * unit-tested with plain arrays. The plugin file collects real signals
 * from WordPress/WooCommerce and passes them in.
 */
final class CheckoutHealthChecker
{
    private const MIN_PHP = '8.0';
    private const MIN_WP = '6.0';
    private const MIN_WOO = '8.0';

    /**
     * @param array{
     *   https?: bool,
     *   gateways_enabled?: int,
     *   currency?: string,
     *   taxes_enabled?: bool,
     *   rest_api_available?: bool,
     *   php_version?: string,
     *   wp_version?: string,
     *   woo_version?: string
     * } $signals
     * @return array{status: string, score: int, checks: array<int, array{id: string, status: string, message: string}>}
     */
    public function check(array $signals): array
    {
        $checks = [
            $this->boolCheck('https', $signals['https'] ?? null, 'fail',
                'Site is served over HTTPS.', 'Checkout is not on HTTPS; payment pages must be secure.'),
            $this->gatewayCheck($signals['gateways_enabled'] ?? null),
            $this->currencyCheck($signals['currency'] ?? null),
            $this->boolCheck('taxes', $signals['taxes_enabled'] ?? null, 'warn',
                'Tax calculation is enabled.', 'Taxes are disabled; confirm this is intentional for your market.'),
            $this->boolCheck('rest_api', $signals['rest_api_available'] ?? null, 'warn',
                'REST API is reachable.', 'REST API is not reachable; block checkout and integrations may break.'),
            $this->versionCheck('php_version', $signals['php_version'] ?? null, self::MIN_PHP, 'PHP'),
            $this->versionCheck('wp_version', $signals['wp_version'] ?? null, self::MIN_WP, 'WordPress'),
            $this->versionCheck('woo_version', $signals['woo_version'] ?? null, self::MIN_WOO, 'WooCommerce'),
        ];

        $score = 0;
        foreach ($checks as $check) {
            $score += match ($check['status']) {
                'pass' => 100,
                'warn' => 50,
                default => 0,
            };
        }
        $score = (int) round($score / count($checks));

        $hasFail = in_array('fail', array_column($checks, 'status'), true);
        $hasWarn = in_array('warn', array_column($checks, 'status'), true);
        $status = $hasFail ? 'critical' : ($hasWarn ? 'needs_attention' : 'healthy');

        return ['status' => $status, 'score' => $score, 'checks' => $checks];
    }

    private function boolCheck(string $id, ?bool $value, string $failStatus, string $passMsg, string $failMsg): array
    {
        if ($value === null) {
            return ['id' => $id, 'status' => 'warn', 'message' => 'Signal unavailable; could not verify.'];
        }
        return $value
            ? ['id' => $id, 'status' => 'pass', 'message' => $passMsg]
            : ['id' => $id, 'status' => $failStatus, 'message' => $failMsg];
    }

    private function gatewayCheck(?int $count): array
    {
        if ($count === null) {
            return ['id' => 'gateways', 'status' => 'warn', 'message' => 'Payment gateway signal unavailable.'];
        }
        if ($count < 1) {
            return ['id' => 'gateways', 'status' => 'fail', 'message' => 'No payment gateway is enabled; customers cannot pay.'];
        }
        if ($count === 1) {
            return ['id' => 'gateways', 'status' => 'warn', 'message' => 'Only one payment gateway enabled; no fallback if it fails.'];
        }
        return ['id' => 'gateways', 'status' => 'pass', 'message' => $count . ' payment gateways enabled.'];
    }

    private function currencyCheck(?string $currency): array
    {
        if ($currency === null || trim($currency) === '') {
            return ['id' => 'currency', 'status' => 'fail', 'message' => 'Store currency is not set.'];
        }
        if (!preg_match('/^[A-Z]{3}$/', strtoupper(trim($currency)))) {
            return ['id' => 'currency', 'status' => 'warn', 'message' => 'Currency "' . $currency . '" is not a standard 3-letter code.'];
        }
        return ['id' => 'currency', 'status' => 'pass', 'message' => 'Store currency is ' . strtoupper(trim($currency)) . '.'];
    }

    private function versionCheck(string $id, ?string $version, string $minimum, string $label): array
    {
        if ($version === null || $version === '') {
            return ['id' => $id, 'status' => 'warn', 'message' => $label . ' version unavailable.'];
        }
        if (version_compare($version, $minimum, '<')) {
            return ['id' => $id, 'status' => 'warn', 'message' => $label . ' ' . $version . ' is below the recommended ' . $minimum . '+.'];
        }
        return ['id' => $id, 'status' => 'pass', 'message' => $label . ' ' . $version . ' meets the recommended minimum.'];
    }
}
