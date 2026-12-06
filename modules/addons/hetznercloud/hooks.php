<?php
/**
 * Hetzner Cloud addon hooks. WHMCS loads this file only while the addon is active.
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

// Daily: re-price generated products from Hetzner's current prices (see hetznercloud_SyncPrices).
add_hook('DailyCronJob', 1, function () {
    require_once ROOTDIR . '/modules/servers/hetznercloud/version.php';
    require_once ROOTDIR . '/modules/servers/hetznercloud/api.php';
    require_once ROOTDIR . '/modules/servers/hetznercloud/storage.php';
    require_once ROOTDIR . '/modules/servers/hetznercloud/lang.php';
    require_once ROOTDIR . '/modules/servers/hetznercloud/setup.php';

    try {
        hetznercloud_SyncPrices();
    } catch (\Throwable $e) {
        hetznercloud_LogCall('SyncPrices', '', $e->getMessage());
    }
});
