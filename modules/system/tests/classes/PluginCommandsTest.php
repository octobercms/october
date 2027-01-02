<?php

use System\Models\PluginVersion;
use System\Classes\PluginManager;

/**
 * PluginCommandsTest covers the plugin:disable and plugin:enable console commands.
 */
class PluginCommandsTest extends PluginTestCase
{
    /**
     * @var bool useTransactions isolates each test with a database transaction
     */
    protected $useTransactions = true;

    /**
     * @var string disabledFile replaces the application's disabled plugins file for the test
     */
    protected $disabledFile;

    /**
     * setUp loads a fixture plugin with an enabled version record and a separate disabled plugins file
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->loadPlugin('October.Sample');

        Db::table('system_plugin_versions')->updateOrInsert(
            ['code' => 'October.Sample'],
            ['version' => '1.0.0', 'is_disabled' => 0, 'created_at' => now()]
        );

        $this->disabledFile = storage_path('framework/testing/disabled-' . uniqid() . '.php');
        @mkdir(dirname($this->disabledFile), 0755, true);

        $manager = PluginManager::instance();
        self::setProtectedProperty($manager, 'metaFile', $this->disabledFile);
        self::setProtectedProperty($manager, 'disabledPlugins', []);
    }

    /**
     * tearDown removes the disabled plugins file written by the commands
     */
    public function tearDown(): void
    {
        @unlink($this->disabledFile);

        parent::tearDown();
    }

    public function testDisableAndEnableUpdateTheDisabledFile()
    {
        Artisan::call('plugin:disable', ['name' => 'October.Sample']);

        $this->assertTrue((bool) PluginVersion::where('code', 'October.Sample')->value('is_disabled'));
        $this->assertArrayHasKey('October.Sample', $this->readDisabledFile());

        Artisan::call('plugin:enable', ['name' => 'October.Sample']);

        $this->assertFalse((bool) PluginVersion::where('code', 'October.Sample')->value('is_disabled'));
        $this->assertArrayNotHasKey('October.Sample', $this->readDisabledFile());
    }

    public function testEnableRestoresPluginDisabledInTheBackend()
    {
        PluginVersion::where('code', 'October.Sample')->first()->setContextDisabled();
        $this->assertArrayHasKey('October.Sample', $this->readDisabledFile());

        Artisan::call('plugin:enable', ['name' => 'October.Sample']);

        $this->assertArrayNotHasKey('October.Sample', $this->readDisabledFile());
    }

    /**
     * readDisabledFile returns the plugins the disabled file lists as disabled everywhere
     */
    protected function readDisabledFile(): array
    {
        return (array) ((require $this->disabledFile)['global'] ?? []);
    }
}
