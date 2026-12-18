<?php

use Backend\Classes\Controller;
use Dashboard\Widgets\Dash;
use Dashboard\Models\Dashboard;
use Dashboard\Controllers\Index;

require_once __DIR__.'/../../../backend/tests/fixtures/models/BackendUserFixture.php';
require_once __DIR__.'/../fixtures/DashboardRegistrationsFixture.php';
require_once __DIR__.'/../fixtures/SalesReportWidgetFixture.php';

class DashReportWidgetTest extends PluginTestCase
{
    use DashboardRegistrationsFixture;

    /**
     * @var bool useTransactions isolates each test with a database transaction
     */
    protected $useTransactions = true;

    /**
     * setUp registers the sales report widget behind a permission.
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->registerDashboardsAs([
            'Acme.Sales' => ['widgets' => [
                SalesReportWidgetFixture::class => ['label' => 'Sales', 'permissions' => ['acme.sales.view']]
            ]]
        ]);

        request()->setMethod('POST');
    }

    /**
     * testStaticContentRequiresWidgetPermission ensures a posted widget class is not rendered without its permission.
     */
    public function testStaticContentRequiresWidgetPermission()
    {
        $this->actingAs($this->makeDashboardUser());
        $this->postWidgetConfig();

        $this->expectException(SystemException::class);

        $this->makeDashWidget()->onGetWidgetStaticContent();
    }

    /**
     * testStaticContentRendersPermittedWidget ensures the widget is rendered for users with its permission.
     */
    public function testStaticContentRendersPermittedWidget()
    {
        $this->actingAs($this->makeDashboardUser()->withPermission('acme.sales.view'));
        $this->postWidgetConfig();

        /** @var array $result */
        $result = $this->makeDashWidget()->onGetWidgetStaticContent()->toResponse(request());

        $this->assertEquals('sales total: 42', $result['result']);
    }

    /**
     * testStaticContentRejectsUnregisteredWidget ensures a report widget class that was never registered is not rendered.
     */
    public function testStaticContentRejectsUnregisteredWidget()
    {
        $this->registerDashboardsAs([]);
        $this->actingAs((new BackendUserFixture)->asSuperUser());
        $this->postWidgetConfig();

        $this->expectException(SystemException::class);

        $this->makeDashWidget()->onGetWidgetStaticContent();
    }

    /**
     * testPendingWidgetRequiresWidgetPermission ensures a posted widget class is not bound to the controller without its permission.
     */
    public function testPendingWidgetRequiresWidgetPermission()
    {
        $this->actingAs($this->makeDashboardUser());
        $this->postWidgetConfig(['_dash_definition' => 'system']);

        $controller = new Index;
        $controller->index();

        $this->assertNull($controller->widget->dashSystemProbe);
    }

    /**
     * testPendingWidgetBindsPermittedWidget ensures the handlers of a posted widget class are available to users with its permission.
     */
    public function testPendingWidgetBindsPermittedWidget()
    {
        $this->actingAs($this->makeDashboardUser()->withPermission('acme.sales.view'));
        $this->postWidgetConfig(['_dash_definition' => 'system']);

        $controller = new Index;
        $controller->index();

        $this->assertInstanceOf(SalesReportWidgetFixture::class, $controller->widget->dashSystemProbe);
    }

    /**
     * testSavedWidgetRequiresWidgetPermission ensures a saved layout cannot bind a widget class without its permission, wherever the class is placed.
     */
    public function testSavedWidgetRequiresWidgetPermission()
    {
        $user = $this->makeDashboardUser();
        $user->forceSave();
        $this->actingAs($user);

        $controller = new Index;
        $controller->index();

        (new Dashboard)->updateDashboardPreference($controller, 'system', [['widgets' => [
            ['type' => 'static', 'reportName' => 'inside', 'configuration' => ['widgetClass' => SalesReportWidgetFixture::class]],
            ['type' => 'static', 'reportName' => 'outside', 'widgetClass' => SalesReportWidgetFixture::class, 'configuration' => ['title' => 'Sales']]
        ]]]);

        request()->request->add(['_dash_definition' => 'system']);

        $controller = new Index;
        $controller->index();

        $this->assertNull($controller->widget->dashSystemInside);
        $this->assertNull($controller->widget->dashSystemOutside);
    }

    /**
     * testPropertyOptionsRequireWidgetPermission ensures the options of a posted widget class are not read without its permission.
     */
    public function testPropertyOptionsRequireWidgetPermission()
    {
        $this->actingAs($this->makeDashboardUser());
        request()->request->add(['inspectorProperty' => 'region', 'widgetClass' => SalesReportWidgetFixture::class]);

        $this->assertEquals(['options' => []], $this->makeDashWidget()->onInspectableGetOptions());
    }

    /**
     * testPropertyOptionsLoadForPermittedWidget ensures the options are returned to users with the widget permission.
     */
    public function testPropertyOptionsLoadForPermittedWidget()
    {
        $this->actingAs($this->makeDashboardUser()->withPermission('acme.sales.view'));
        request()->request->add(['inspectorProperty' => 'region', 'widgetClass' => SalesReportWidgetFixture::class]);

        $this->assertEquals(
            ['options' => [['value' => 'apac', 'title' => 'Asia Pacific']]],
            $this->makeDashWidget()->onInspectableGetOptions()
        );
    }

    /**
     * postWidgetConfig posts the sales widget as an unsaved static widget.
     */
    protected function postWidgetConfig(array $extraData = []): void
    {
        request()->request->add($extraData + [
            'widget_config' => [
                'type' => 'static',
                'reportName' => 'probe',
                'widgetClass' => SalesReportWidgetFixture::class
            ]
        ]);
    }

    /**
     * makeDashboardUser returns a user that can view and manage dashboards.
     */
    protected function makeDashboardUser(): BackendUserFixture
    {
        return (new BackendUserFixture)->withPermission(['dashboard' => 1, 'dashboard.manage' => 1]);
    }

    /**
     * makeDashWidget returns a dash widget for the current user.
     */
    protected function makeDashWidget(): Dash
    {
        return new Dash(new Controller);
    }
}
