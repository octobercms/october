<?php namespace Dashboard\Widgets\Dash;

use BackendAuth;
use Backend\Classes\WidgetManager;
use Dashboard\Models\Dashboard as DashboardModel;

/**
 * ReportProcessor concern
 */
trait ReportProcessor
{
    /**
     * processOverrideFromDatabase
     */
    protected function processOverrideFromDatabase()
    {
        // @todo check if dash can be customized, if this is actually
        // enabled and allowed i.e not a static dash

        $this->isCustom = false;
        $this->isPersonalized = false;
        $this->allRows = null;

        $savedDash = (new DashboardModel)->fetchDashboard(
            $this->controller,
            $this->code
        );

        if ($savedDash && $savedDash->definition) {
            $this->reports = $this->allRows = $savedDash->definition;
            $this->isCustom = true;
            $this->isPersonalized = (bool) $savedDash->is_personalized;
        }

        if ($savedDash) {
            $this->applyIntervalDefaultsFromDatabase($savedDash);
        }
    }

    /**
     * applyIntervalDefaultsFromDatabase overrides the widget's interval defaults
     * with values managed by the user via the dashboard form, falling back to
     * the YAML/property defaults when a column is empty.
     */
    protected function applyIntervalDefaultsFromDatabase(DashboardModel $savedDash): void
    {
        if (strlen((string) $savedDash->default_start)) {
            $this->defaultStart = $savedDash->default_start;
        }

        if (strlen((string) $savedDash->default_end)) {
            $this->defaultEnd = $savedDash->default_end;
        }

        if (strlen((string) $savedDash->default_interval)) {
            $this->defaultInterval = $savedDash->default_interval;
        }

        if (strlen((string) $savedDash->default_compare)) {
            $this->defaultCompare = $savedDash->default_compare;
        }
    }

    /**
     * processPermissionCheck check if user has permissions to show the report
     * and removes it if permission is denied
     */
    protected function processPermissionCheck(array $reports)
    {
        // listReportWidgets() filters widgets by permission
        $permittedWidgets = WidgetManager::instance()->listReportWidgets();

        foreach ($reports as $reportName => $report) {
            // Check explicit report permissions
            if (
                $report->permissions &&
                !BackendAuth::userHasAccess($report->permissions, false)
            ) {
                $this->removeReport($reportName);
                continue;
            }

            // Check widget class permissions against registered widgets;
            // resolve both widget and widgetClass keys so a stored definition
            // cannot dodge the permission filter by choosing the alias key
            $widgetClass = $this->isCustom
                ? ($report->configuration['widget'] ?? $report->configuration['widgetClass'] ?? null)
                : ($report->type ?? null);

            if ($widgetClass && $this->isReportWidget($widgetClass)) {
                $resolvedClass = WidgetManager::instance()->resolveReportWidget($widgetClass);
                if (!isset($permittedWidgets[$resolvedClass])) {
                    $this->removeReport($reportName);
                }
            }
        }
    }

    /**
     * processDashWidgetReports processes dash widgets from flexible source (yaml or custom)
     */
    protected function processDashWidgetReports(array $reports)
    {
        if ($this->isCustom) {
            $this->processDashWidgetReportsFromCustomData($reports);
        }
        else {
            $this->processDashWidgetReportsFromYaml($reports);
        }
    }

    /**
     * processDashWidgetReportsFromCustom locates dash widgets from a custom data source
     */
    protected function processDashWidgetReportsFromCustomData(array $reports)
    {
        foreach ($reports as $report) {
            $newConfig = [
                'label' => $report->configuration['title'] ?? null,
                ...(array) $report->configuration
            ];

            $report->useConfig($newConfig);

            if (!in_array((string) $report->type, ['static', 'widget'])) {
                continue;
            }

            // Skip unregistered widgets, e.g. from a removed plugin, so a stale
            // saved definition cannot crash the entire dashboard
            $widgetClass = $report->config['widget'] ?? $report->config['widgetClass'] ?? null;
            if (!$this->isPermittedReportWidget((string) $widgetClass)) {
                continue;
            }

            // Create form widget instance and bind to controller
            $this->makeDashReportWidget($report)->bindToController();
        }
    }

    /**
     * processDashWidgetReports will mutate reports types that are registered as widgets,
     * convert their type to 'widget' and internally allocate the widget object
     */
    protected function processDashWidgetReportsFromYaml(array $reports)
    {
        foreach ($reports as $report) {
            // Types static and widget are reserved
            if (
                in_array($report->type, ['static', 'widget']) ||
                !$this->isReportWidget((string) $report->type)
            ) {
                continue;
            }

            $newConfig = ['widget' => $report->type];

            if (is_array($report->config)) {
                $newConfig += $report->config;
            }

            $widgetType = $this->isVueReportWidget($report->type)
                ? 'widget'
                : 'static';

            $report->useConfig($newConfig)->displayAs($widgetType);

            // Create form widget instance and bind to controller
            $this->makeDashReportWidget($report)->bindToController();
        }
    }

    /**
     * processReportRows
     */
    protected function processReportRows(array $reports)
    {
        // Already loaded from saved dash
        if ($this->allRows) {
            return;
        }

        $rows = [];

        foreach ($reports as $report) {
            $extraConfig = [
                'metrics' => $this->processReportRowWidgetMetrics((array) $report->metrics),
                'widgetClass' => $report->widget,
            ];

            if ($report->type === 'widget') {
                $widget = $this->getReportWidget($report->reportName);
                $extraConfig['componentName'] = $widget
                    ? $widget->getComponentName()
                    : strtolower(str_replace('\\', '-', $report->widget));
            }

            $report->configuration($extraConfig + $report->config);

            $rows[$report->row]['widgets'][] = $report;
        }

        $this->allRows = array_values($rows);
    }

    /**
     * processReportRowWidgetMetrics
     */
    protected function processReportRowWidgetMetrics($metrics)
    {
        $result = [];

        foreach ($metrics as $name => $config) {
            $result[] = ['metric' => $name] + $config;
        }

        return $result;
    }
}
