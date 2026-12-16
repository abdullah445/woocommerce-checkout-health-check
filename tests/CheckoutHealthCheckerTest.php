<?php
declare(strict_types=1);

// Plain-PHP tests, no PHPUnit or WordPress needed:  php tests/CheckoutHealthCheckerTest.php

require __DIR__ . '/../src/CheckoutHealthChecker.php';

$failures = 0;
function assertSame(mixed $expected, mixed $actual, string $label): void
{
    global $failures;
    if ($expected !== $actual) {
        $failures++;
        echo "FAIL: {$label} — expected " . var_export($expected, true)
            . ", got " . var_export($actual, true) . PHP_EOL;
    } else {
        echo "ok: {$label}" . PHP_EOL;
    }
}
function checkStatus(array $result, string $id): ?string
{
    foreach ($result['checks'] as $check) {
        if ($check['id'] === $id) {
            return $check['status'];
        }
    }
    return null;
}

$checker = new CheckoutHealthChecker();
$healthy = [
    'https' => true, 'gateways_enabled' => 2, 'currency' => 'GBP',
    'taxes_enabled' => true, 'rest_api_available' => true,
    'php_version' => '8.2', 'wp_version' => '6.5', 'woo_version' => '8.6',
];

$r = $checker->check($healthy);
assertSame('healthy', $r['status'], 'all-good signals are healthy');
assertSame(100, $r['score'], 'all-good score is 100');

$r = $checker->check(array_merge($healthy, ['gateways_enabled' => 0]));
assertSame('critical', $r['status'], 'no gateway is critical');
assertSame('fail', checkStatus($r, 'gateways'), 'no gateway check fails');

$r = $checker->check(array_merge($healthy, ['https' => false]));
assertSame('critical', $r['status'], 'no HTTPS is critical');

$r = $checker->check(array_merge($healthy, ['gateways_enabled' => 1, 'taxes_enabled' => false]));
assertSame('needs_attention', $r['status'], 'single gateway + taxes off needs attention');
assertSame('warn', checkStatus($r, 'gateways'), 'single gateway warns');

$r = $checker->check(array_merge($healthy, ['currency' => '']));
assertSame('fail', checkStatus($r, 'currency'), 'missing currency fails');

$r = $checker->check(array_merge($healthy, ['php_version' => '7.4', 'woo_version' => '7.0']));
assertSame('warn', checkStatus($r, 'php_version'), 'old PHP warns');
assertSame('warn', checkStatus($r, 'woo_version'), 'old WooCommerce warns');

$r = $checker->check([]);
assertSame('critical', $r['status'], 'empty signals are critical (currency/gateway unknown)');
assertSame(8, count($r['checks']), 'always returns 8 checks');

echo $failures === 0 ? PHP_EOL . "All tests passed." . PHP_EOL : PHP_EOL . "{$failures} failure(s)." . PHP_EOL;
exit($failures === 0 ? 0 : 1);
