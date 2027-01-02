<?php

use Dashboard\Models\Dashboard;
use Dashboard\Controllers\Index;

require_once __DIR__.'/../../../backend/tests/fixtures/models/BackendUserFixture.php';

/**
 * DashboardTest covers how a dashboard lookup applies the user's personal layout.
 */
class DashboardTest extends PluginTestCase
{
    /**
     * @var bool useTransactions isolates each test with a database transaction
     */
    protected $useTransactions = true;

    /**
     * setUp signs in a super user, since personal layouts are stored per user.
     */
    public function setUp(): void
    {
        parent::setUp();

        $user = (new BackendUserFixture)->asSuperUser();
        $user->id = 42;
        $this->actingAs($user);
    }

    /**
     * testFetchDashboardAppliesPreferenceWithoutSavedRow ensures a personal layout applies to a dashboard that has no saved row.
     */
    public function testFetchDashboardAppliesPreferenceWithoutSavedRow()
    {
        $definition = [['widgets' => [['type' => 'sales']]]];
        $model = new Dashboard;
        $model->updateDashboardPreference(Index::class, 'plugin-board', $definition);

        $dashboard = $model->fetchDashboard(Index::class, 'plugin-board');

        $this->assertFalse($dashboard->exists);
        $this->assertEquals('plugin-board', $dashboard->code);
        $this->assertTrue($dashboard->is_personalized);
        $this->assertEquals($definition, $dashboard->definition);
    }

    /**
     * testFetchDashboardReturnsNullWithoutRowOrPreference ensures a dashboard with nothing saved is left to its default layout.
     */
    public function testFetchDashboardReturnsNullWithoutRowOrPreference()
    {
        $this->assertNull((new Dashboard)->fetchDashboard(Index::class, 'unknown-board'));
    }

    /**
     * testFetchDashboardAppliesUserPreferenceWhenDashboardExists ensures a saved dashboard still receives the personal layout.
     */
    public function testFetchDashboardAppliesUserPreferenceWhenDashboardExists()
    {
        Dashboard::syncAll(Index::class, ['sales' => ['name' => 'Sales']]);

        $definition = [['widgets' => [['type' => 'sales']]]];
        $model = new Dashboard;
        $model->updateDashboardPreference(Index::class, 'sales', $definition);

        $dashboard = $model->fetchDashboard(Index::class, 'sales');

        $this->assertTrue($dashboard->exists);
        $this->assertTrue((bool) $dashboard->is_personalized);
        $this->assertEquals($definition, $dashboard->definition);
    }
}
