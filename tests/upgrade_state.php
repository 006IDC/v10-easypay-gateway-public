<?php
// Run the actual upgrade with a synthetic registry. Unexpected writes fail the test.
namespace app\common\lib { class Plugin {} }
namespace think\facade {
    final class Db
    {
        public static $registry;
        public static function execute($sql, $params = [])
        {
            if (!preg_match('/^(?:CREATE TABLE IF NOT EXISTS)\b/i', ltrim($sql))
                || strpos($sql, 'easy_pay') === false) {
                throw new \RuntimeException('Unexpected upgrade SQL');
            }
        }
    }
}
namespace {
    use think\facade\Db;
    function config($key) { return $key === 'six_client_care.live_delivery' ? false : 'test_'; }
    require __DIR__ . '/../plugins/gateway/easy_pay_gateway/EasyPayGateway.php';

    $plugin = new \gateway\easy_pay_gateway\EasyPayGateway();
    foreach ([0, 1] as $enabled) {
        $custom = ['custom' => 'site-specific'];
        $expected = ['id' => 7, 'name' => 'EasyPayGateway', 'version' => '1.0.2',
            'status' => $enabled, 'config' => json_encode($custom)];
        Db::$registry = $expected;
        for ($pass = 0; $pass < 2; $pass++) {
            if ($plugin->upgrade() !== true || Db::$registry !== $expected) {
                throw new RuntimeException('Upgrade changed status or custom settings');
            }
        }
    }
    echo "PASS enabled and disabled upgrades preserve configuration\n";
}
