<?php

use Backend\Models\UserRole;
use Dashboard\Models\Dashboard;
use Dashboard\Controllers\Index;

require_once __DIR__.'/../../../backend/tests/fixtures/models/BackendUserFixture.php';
require_once __DIR__.'/../fixtures/DashboardRegistrationsFixture.php';

class DashboardIndexControllerTest extends PluginTestCase
{
    use DashboardRegistrationsFixture;

    /**
     * @var bool useTransactions isolates each test with a database transaction
     */
    protected $useTransactions = true;

    /**
     * testRegisteredDashboardIsListedAfterSystemDashboard ensures a registered dashboard is synced without replacing the landing dashboard.
     */
    public function testRegisteredDashboardIsListedAfterSystemDashboard()
    {
        $controller = $this->makeIndexController((new BackendUserFixture)->asSuperUser());
        $controller->index();

        $this->assertEquals(['system', 'sales'], $controller->vars['dashboards']->pluck('code')->all());
        $this->assertEquals('system', $controller->vars['dashboard']->code);
        $this->assertTrue((bool) $controller->vars['dashboards']->last()->is_system);
    }

    /**
     * testDefaultDashboardFollowsSortOrder ensures the first dashboard in the sort order opens ahead of a personal dashboard.
     */
    public function testDefaultDashboardFollowsSortOrder()
    {
        $controller = $this->makeIndexController((new BackendUserFixture)->asSuperUser());
        Dashboard::syncAll(Index::class, ['system' => ['name' => 'System Dashboard']]);

        $dashboard = new Dashboard;
        $dashboard->name = 'My Dashboard';
        $dashboard->code = 'my-dashboard';
        $dashboard->owner_type = Index::class;
        $dashboard->is_custom = true;
        $dashboard->save();

        $controller->index();

        $this->assertEquals(['system', 'my-dashboard', 'sales'], $controller->vars['dashboards']->pluck('code')->all());
        $this->assertEquals('system', $controller->vars['dashboard']->code);
    }

    /**
     * testRegisteredDashboardSuppliesReports ensures the dash config carries the reports of the registered definition.
     */
    public function testRegisteredDashboardSuppliesReports()
    {
        $controller = $this->makeIndexController((new BackendUserFixture)->asSuperUser());
        $controller->index();

        $config = $controller->dashGetConfig();

        $this->assertArrayHasKey('sales_title', $config->sales['reports']);
        $this->assertFalse($config->sales['showInterval']);
    }

    /**
     * testRegisteredDashboardRequiresPermission ensures users without the permission cannot list or load the dashboard, and their visit keeps it.
     */
    public function testRegisteredDashboardRequiresPermission()
    {
        $controller = $this->makeIndexController((new BackendUserFixture)->withPermission('dashboard'));
        $controller->index();

        $this->assertNotContains('sales', $controller->vars['dashboards']->pluck('code')->all());
        $this->assertFalse($controller->dashHasDefinition('sales'));
        $this->assertTrue(Dashboard::applyOwner(Index::class)->where('code', 'sales')->exists());
    }

    /**
     * testRegisteredDashboardShownWithPermission ensures users with the permission can list and load the dashboard.
     */
    public function testRegisteredDashboardShownWithPermission()
    {
        $user = (new BackendUserFixture)->withPermission(['dashboard' => 1, 'acme.sales.view' => 1]);

        $controller = $this->makeIndexController($user);
        $controller->index();

        $this->assertContains('sales', $controller->vars['dashboards']->pluck('code')->all());
        $this->assertTrue($controller->dashHasDefinition('sales'));
    }

    /**
     * testSystemDashboardFollowsAssignedRoles ensures a system dashboard without global access is listed only for its assigned roles, including for the user whose visit created it.
     */
    public function testSystemDashboardFollowsAssignedRoles()
    {
        $developerRole = UserRole::create(['name' => 'Dashboard Developers', 'code' => 'dashboard-developers']);
        $editorRole = UserRole::create(['name' => 'Dashboard Editors', 'code' => 'dashboard-editors']);
        $developer = $this->makeRoleUser(7, $developerRole);
        $editor = $this->makeRoleUser(8, $editorRole);

        $this->makeIndexController($editor)->index();

        $dashboard = Dashboard::applyOwner(Index::class)->where('code', 'system')->first();
        $dashboard->is_global = false;
        $dashboard->roles = [$developerRole->id];
        $dashboard->save();

        $controller = $this->makeIndexController($developer);
        $controller->index();

        $this->assertContains('system', $controller->vars['dashboards']->pluck('code')->all());

        $controller = $this->makeIndexController($editor);
        $controller->index();

        $this->assertNotContains('system', $controller->vars['dashboards']->pluck('code')->all());
        $this->assertFalse((bool) $dashboard->fresh()->is_global);
    }

    /**
     * makeRoleUser returns a user with dashboard access and the given role.
     */
    protected function makeRoleUser(int $id, UserRole $role): BackendUserFixture
    {
        $user = (new BackendUserFixture)->withPermission('dashboard');
        $user->forceFill(['id' => $id, 'role_id' => $role->id]);

        return $user;
    }

    /**
     * makeIndexController returns a dashboard controller for the user, with the sales dashboard registered.
     */
    protected function makeIndexController(BackendUserFixture $user): Index
    {
        $this->registerDashboardsAs([
            'Acme.Sales' => ['sales' => '~/modules/dashboard/tests/fixtures/dashboards/sales.yaml']
        ]);

        $this->actingAs($user);

        return new Index;
    }
}
