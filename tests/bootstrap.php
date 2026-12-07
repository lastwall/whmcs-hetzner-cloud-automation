<?php
/**
 * Test bootstrap: loads the module without WHMCS.
 *
 * - WHMCS\Database\Capsule is aliased to illuminate/database, pointed at an
 *   in-memory SQLite database.
 * - WHMCS helper functions the module calls are stubbed.
 * - HTTP goes through FakeHetzner (see hetznercloud_Send() in api.php).
 */

require __DIR__ . '/../vendor/autoload.php';

define('WHMCS', true);

class_alias(\Illuminate\Database\Capsule\Manager::class, 'WHMCS\Database\Capsule');

$capsule = new \Illuminate\Database\Capsule\Manager();
$capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
$capsule->setAsGlobal();

if (!function_exists('logModuleCall')) {
    function logModuleCall($module, $action, $request, $response, $processed = '', $replace = [])
    {
    }
}

if (!function_exists('encrypt')) {
    function encrypt($value)
    {
        return 'enc:' . $value;
    }
}

if (!function_exists('decrypt')) {
    function decrypt($value)
    {
        return preg_replace('/^enc:/', '', (string) $value);
    }
}

require __DIR__ . '/FakeHetzner.php';
require __DIR__ . '/TestCase.php';

$moduleDir = __DIR__ . '/../modules/servers/hetznercloud/';

foreach (['version', 'api', 'storage', 'lang', 'functions', 'setup', 'clientarea', 'hetznercloud'] as $file) {
    require_once $moduleDir . $file . '.php';
}
