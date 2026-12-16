<?php
/**
 * Plugin Name: WooCommerce Checkout Health Check (Demo)
 * Description: Demo plugin that reports checkout health signals. Not for production use.
 * Version: 0.1.0
 * Author: Abdullah Khan
 * License: MIT
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/src/CheckoutHealthChecker.php';

/**
 * Collect real signals from WordPress/WooCommerce. Kept separate from the
 * pure checker so the logic stays testable without WordPress.
 */
function wcchc_collect_signals(): array
{
    $gateways = 0;
    if (function_exists('WC') && WC() && WC()->payment_gateways()) {
        foreach (WC()->payment_gateways()->payment_gateways() as $gateway) {
            if (($gateway->enabled ?? 'no') === 'yes') {
                $gateways++;
            }
        }
    }

    return [
        'https' => is_ssl(),
        'gateways_enabled' => $gateways,
        'currency' => function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : null,
        'taxes_enabled' => get_option('woocommerce_calc_taxes') === 'yes',
        'rest_api_available' => (bool) rest_get_server(),
        'php_version' => PHP_VERSION,
        'wp_version' => get_bloginfo('version'),
        'woo_version' => defined('WC_VERSION') ? WC_VERSION : null,
    ];
}

add_action('admin_notices', static function (): void {
    if (!current_user_can('manage_woocommerce')) {
        return;
    }
    $result = (new CheckoutHealthChecker())->check(wcchc_collect_signals());
    if ($result['status'] === 'healthy') {
        return;
    }
    $class = $result['status'] === 'critical' ? 'notice-error' : 'notice-warning';
    echo '<div class="notice ' . esc_attr($class) . '"><p><strong>Checkout health: '
        . esc_html($result['status']) . ' (' . (int) $result['score'] . '/100)</strong></p><ul>';
    foreach ($result['checks'] as $check) {
        if ($check['status'] !== 'pass') {
            echo '<li>' . esc_html($check['message']) . '</li>';
        }
    }
    echo '</ul></div>';
});
