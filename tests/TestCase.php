<?php

use Illuminate\Database\Capsule\Manager as Capsule;

abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected FakeHetzner $api;

    /** Params the module normally receives from WHMCS. */
    protected array $params = [
        'serviceid' => 7,
        'pid' => 3,
        'serveraccesshash' => 'TESTTOKENTESTTOKENTESTTOKENTESTTOKENTESTTOKENTESTTOKEN1234',
        'customfields' => ['serverID' => '555'],
        'configoptions' => [],
        'configoption1' => 'vps',
        'configoption2' => 'cx22',
        'configoption3' => 'fsn1',
        'configoption4' => 'ubuntu-24.04',
        'clientsdetails' => ['userid' => 9],
    ];

    protected function setUp(): void
    {
        $this->api = new FakeHetzner();
        $this->api->install();

        $schema = Capsule::schema();
        foreach (['mod_hetznercloud_resources', 'mod_hetznercloud_settings', 'tblhosting', 'tblcurrencies', 'tblpricing'] as $table) {
            $schema->dropIfExists($table);
        }

        $schema->create('tblhosting', function ($t) {
            $t->integer('id')->primary();
            $t->string('domainstatus')->default('Active');
            $t->string('dedicatedip')->default('');
            $t->string('assignedips')->default('');
            $t->string('username')->default('');
            $t->string('password')->default('');
        });
        $schema->create('tblcurrencies', function ($t) {
            $t->integer('id')->primary();
            $t->string('code');
            $t->decimal('rate', 10, 5);
            $t->integer('default')->default(0);
        });
        $schema->create('tblpricing', function ($t) {
            $t->increments('id');
            $t->string('type');
            $t->integer('currency');
            $t->integer('relid');
            $t->decimal('monthly', 10, 2)->default(0);
        });

        Capsule::table('tblhosting')->insert(['id' => 7]);
        Capsule::table('tblcurrencies')->insert(['id' => 1, 'code' => 'EUR', 'rate' => 1, 'default' => 1]);

        $this->resetModuleState();
    }

    protected function tearDown(): void
    {
        FakeHetzner::uninstall();
    }

    /** Drop the module's static/file caches and recreate its tables. */
    protected function resetModuleState(): void
    {
        hetznercloud_ClearCache();
        hetznercloud_Setting(null, null, true);

        // InstallTables memoises; build the tables directly for a fresh DB.
        $schema = Capsule::schema();
        $schema->create('mod_hetznercloud_resources', function ($t) {
            $t->increments('id');
            $t->integer('serviceid');
            $t->string('type', 32);
            $t->string('resource_id', 64);
            $t->string('name', 191)->default('');
            $t->text('meta')->nullable();
            $t->integer('created_at')->default(0);
            $t->integer('updated_at')->default(0);
        });
        $schema->create('mod_hetznercloud_settings', function ($t) {
            $t->string('setting', 64)->primary();
            $t->text('value')->nullable();
        });
    }

    /** Hetzner action envelope. */
    protected function action(int $id = 1, string $status = 'success'): array
    {
        return [200, ['action' => ['id' => $id, 'status' => $status]]];
    }
}
