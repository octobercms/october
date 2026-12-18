<?php

use Dashboard\Classes\ReportWidgetBase;

/**
 * SalesReportWidgetFixture is a static report widget used by the dashboard tests.
 */
class SalesReportWidgetFixture extends ReportWidgetBase
{
    /**
     * defineProperties for the widget.
     */
    public function defineProperties()
    {
        return [
            'title' => ['title' => 'Title', 'default' => 'Sales', 'type' => 'string'],
            'region' => ['title' => 'Region', 'type' => 'dropdown']
        ];
    }

    /**
     * getRegionOptions returns the options of the region property.
     */
    public function getRegionOptions()
    {
        return ['apac' => 'Asia Pacific'];
    }

    /**
     * render the sales total.
     */
    public function render()
    {
        return 'sales total: 42';
    }

    /**
     * onRefreshSales is an AJAX handler of the widget.
     */
    public function onRefreshSales()
    {
        return ['total' => 42];
    }
}
