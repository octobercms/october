<?php namespace Tailor\Controllers;

use Lang;
use Flash;
use Backend;
use BackendAuth;
use Redirect;
use BackendMenu;
use Tailor\Models\GlobalRecord;
use Tailor\Classes\BlueprintIndexer;
use Backend\Classes\WildcardController;
use Backend\Classes\FormField;
use ForbiddenException;
use NotFoundException;

/**
 * Globals controller
 *
 * @package october\tailor
 * @author Alexey Bobkov, Samuel Georges
 */
class Globals extends WildcardController
{
    /**
     * @var array implement extensions
     */
    public $implement = [
        \Backend\Behaviors\FormController::class
    ];

    /**
     * @var string formConfig is `FormController` configuration.
     */
    public $formConfig = 'config_form.yaml';

    /**
     * @var \Tailor\Classes\Blueprint\GlobalBlueprint activeSource
     */
    protected $activeSource;

    /**
     * beforeDisplay
     */
    public function beforeDisplay()
    {
        // Pop off first parameter as source handle
        $sourceHandle = array_shift($this->params);

        $this->makeBlueprintSource($sourceHandle);

        if (!$this->activeSource) {
            throw new NotFoundException;
        }

        $this->checkSourcePermission();

        $this->setNavigationContext();
    }

    /**
     * index action
     */
    public function index()
    {
        if ($this->hasFatalError()) {
            return;
        }

        $this->setPageTitleFromMessage('titleUpdateForm', "Update Global");
        $this->pageSize = Backend::sizeToPixels($this->activeSource->formSize ?? 950) ?: null;

        // Uses "create" context to enable default values on newly introduced fields
        $response = $this->asExtension('FormController')->update(null, FormField::CONTEXT_CREATE);
        if ($response) {
            return $response;
        }

        // Disable site switcher prompt
        $this->getWidget('siteSwitcher')->setSwitchHandler(null);

        $this->prepareVars();
    }

    /**
     * prepareVars
     */
    protected function prepareVars()
    {
        $this->vars['entityName'] = $this->activeSource->name ?? '';
        $this->vars['activeSource'] = $this->activeSource;
    }

    /**
     * onSave
     */
    public function onSave()
    {
        return $this->asExtension('FormController')->update_onSave();
    }

    /**
     * onCancel
     */
    public function onCancel()
    {
        $this->asExtension('FormController')->update_onCancel();

        return Redirect::refresh();
    }

    /**
     * onResetDefault AJAX handler
     */
    public function onResetDefault()
    {
        if ($model = $this->findSingularModelObjectWithFallback()) {
            $model->delete();
        }

        Flash::success(Lang::get('backend::lang.form.reset_success'));

        return Redirect::refresh();
    }

    /**
     * formGetRedirectUrl
     */
    public function formGetRedirectUrl($context = null, $model = null): string
    {
        return 'tailor/globals/'.$this->activeSource->handleSlug;
    }

    /**
     * formFindModelObject
     */
    public function formFindModelObject($recordId)
    {
        return $this->findSingularModelObjectWithFallback();
    }

    /**
     * isGlobalMultisite
     */
    protected function isGlobalMultisite(): bool
    {
        return $this->activeSource && $this->activeSource->useMultisite();
    }

    /**
     * makeBlueprintSource
     */
    protected function makeBlueprintSource($activeSource = null)
    {
        if (!$activeSource) {
            $this->activeSource = BlueprintIndexer::instance()->listGlobals()[0] ?? null;
        }
        else {
            $this->activeSource = $activeSource
                ? BlueprintIndexer::instance()->findGlobalByHandle($activeSource)
                : null;
        }
    }

    /**
     * checkSourcePermission
     */
    protected function checkSourcePermission($permissionName = null, $throwException = true)
    {
        $hasPermission = $this->user->hasAnyAccess([$this->activeSource->getPermissionCodeName($permissionName)]);

        if ($throwException && !$hasPermission) {
            throw new ForbiddenException;
        }

        return $hasPermission;
    }

    /**
     * hasSourcePermission
     */
    protected function hasSourcePermission($permissionName = null)
    {
        return $this->checkSourcePermission($permissionName, false);
    }

    /**
     * setNavigationContext
     */
    protected function setNavigationContext()
    {
        $item = BlueprintIndexer::instance()->findSecondaryNavigation($this->activeSource->uuid);
        if ($item) {
            $item->setBackendControllerContext();
        }
        else {
            BackendMenu::setContext('October.Tailor', 'tailor');
        }
    }

    /**
     * setPageTitleMessage
     */
    protected function setPageTitleFromMessage(string $message, string $defaultMessage = 'Tailor')
    {
        $global = $this->activeSource;

        if (!$global) {
            $this->pageTitle = $defaultMessage;
            return;
        }

        $vars = [
            'name' => $global->name
        ];

        $this->pageTitle = $global->getMessage(
            $message,
            $this->customMessages[$message] ?? $defaultMessage,
            $vars
        );
    }

    /**
     * findSingularModelObjectWithFallback
     */
    protected function findSingularModelObjectWithFallback()
    {
        $uuid = $this->activeSource->uuid;

        if (!$this->isGlobalMultisite()) {
            return GlobalRecord::findForGlobalUuid($uuid);
        }

        // Check site context first
        $record = GlobalRecord::inGlobalUuid($uuid)->first();
        if ($record) {
            return $record;
        }

        // Try by removing the multisite restriction
        $record = GlobalRecord::inGlobalUuid($uuid)->withSyncSites()->get()->first(
            fn($record) => BackendAuth::userHasSiteAccess($record->site_id)
        );
        if ($record) {
            return $record;
        }

        // Time to create a new record
        return GlobalRecord::findForGlobalUuid($uuid);
    }
}
