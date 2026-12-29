<?php namespace Tailor\Controllers;

use Arr;
use Lang;
use Site;
use Flash;
use Backend;
use BackendAuth;
use Redirect;
use BackendMenu;
use Tailor\Classes\RecordIndexer;
use Tailor\Classes\Blueprint;
use Tailor\Classes\BlueprintIndexer;
use Tailor\Models\EntryRecord;
use Tailor\Models\SubmissionRecord;
use Backend\Classes\WildcardController;
use Tailor\Classes\Blueprint\SingleBlueprint;
use Tailor\Classes\Blueprint\StructureBlueprint;
use Tailor\Classes\Blueprint\SubmissionBlueprint;
use ApplicationException;
use ForbiddenException;
use NotFoundException;

/**
 * Entries controller
 *
 * @package october\tailor
 * @author Alexey Bobkov, Samuel Georges
 */
class Entries extends WildcardController
{
    /**
     * @var array implement extensions
     */
    public $implement = [
        \Backend\Behaviors\ListController::class,
        \Backend\Behaviors\FormController::class,
        \Backend\Behaviors\RelationController::class,
        \Tailor\Behaviors\PreviewController::class,
        \Tailor\Behaviors\VersionController::class,
        \Tailor\Behaviors\DraftController::class
    ];

    /**
     * @var array listConfig is `ListController` configuration.
     */
    public $listConfig = 'config_list.yaml';

    /**
     * @var string formConfig is `FormController` configuration.
     */
    public $formConfig = 'config_form.yaml';

    /**
     * @var \Tailor\Classes\Blueprint\EntryBlueprint activeSource
     */
    protected $activeSource;

    /**
     * @var string actionMethod is the action method to call
     */
    protected $actionMethod;

    /**
     * @var \Model modelInstance is an instance of the blueprint model
     */
    protected $modelInstance;

    /**
     * @var array customMessages contains default messages that you can override
     */
    protected $customMessages = [
        'buttonCreate' => "Create :name",
        'buttonUpdate' => "Update :name",
        'titleIndexList' => "Manage :name Entries",
        'titlePreviewForm' => "Preview :name",
        'titleCreateForm' => "Create :name",
        'titleUpdateForm' => "Update :name",
    ];

    /**
     * beforeDisplay
     */
    public function beforeDisplay()
    {
        // Pop off first parameter as source handle
        $sourceHandle = array_shift($this->params);
        $this->makeBlueprintSource($sourceHandle);

        $validMethods = ['create'];
        $slug = $this->params[0] ?? null;

        if (in_array($slug, $validMethods)) {
            // Pop second parameter as action method
            $actionMethod = array_shift($this->params);

            $this->actionMethod = $this->actionView = $actionMethod;
        }
        elseif ($this->isSectionSingular() || $slug) {
            $this->actionMethod = $this->actionView = 'update';
        }

        if (!$this->activeSource) {
            throw new NotFoundException;
        }

        $this->modelInstance = $this->activeSource->newModelInstance();

        $this->checkSourcePermission();

        $this->setNavigationContext();

        $this->setPreviewPageContext('section', $this->activeSource);
    }

    /**
     * actionUrl returns a URL for this controller and supplied action.
     */
    public function actionUrl($action = null, $path = null)
    {
        $url = 'tailor/entries/'.$this->activeSource->handleSlug.'/'.$action;
        if ($path) {
            $url .= '/'.$path;
        }

        return Backend::url($url);
    }

    /**
     * index action
     */
    public function index()
    {
        if ($this->hasFatalError()) {
            return;
        }

        if ($this->actionMethod) {
            $this->bodyClass = $this->getDesignBodyClass();

            $this->addJs('/modules/tailor/assets/js/vue-entry-header-controls.js', ['type' => 'module']);
            $this->addJs('/modules/tailor/assets/js/vue-entry-document.js', ['type' => 'module']);

            $this->registerVueComponent(\Backend\VueComponents\DropdownMenuButton::class);
            $this->registerVueComponent(\Tailor\VueComponents\PublishButton::class);
            $this->registerVueComponent(\Tailor\VueComponents\DraftNotes::class);

            if ($this->isSectionSubmission()) {
                $this->registerVueComponent(\Tailor\VueComponents\SubmissionControls::class);
            }
            else {
                $this->registerVueComponent(\Tailor\VueComponents\PublishingControls::class);
            }

            return $this->{$this->actionMethod}(...$this->params);
        }

        if ($this->isSectionSubmission()) {
            SubmissionRecord::purgeRejectedRecords($this->activeSource->uuid);
        }

        $this->asExtension('ListController')->index();

        $this->setPageTitleFromMessage('titleIndexList', "Manage Entries");

        $this->prepareVars();
    }

    /**
     * index_onBulkAction
     */
    public function index_onBulkAction()
    {
        if (
            ($bulkAction = post('action')) &&
            ($checkedIds = post('checked')) &&
            is_array($checkedIds) &&
            count($checkedIds)
        ) {
            foreach ($checkedIds as $modelId) {
                if (!$model = $this->formFindModelObject($modelId)) {
                    continue;
                }

                switch ($bulkAction) {
                    case 'disable':
                        $this->checkSourcePermission('publish');
                        $model->is_enabled = false;
                        $model->save(['propagate' => true]);
                        Flash::success(__('Entries have been disabled'));
                        break;

                    case 'enable':
                        $this->checkSourcePermission('publish');
                        $model->is_enabled = true;
                        $model->save(['propagate' => true]);
                        Flash::success(__('Entries have been enabled'));
                        break;

                    case 'delete':
                        $this->checkSourcePermission('delete');
                        if (!$model->isSoftDeleteEnabled() || !$model->trashed()) {
                            $model->delete();
                        }
                        Flash::success(__('Entries have been deleted'));
                        break;

                    case 'restore':
                        $this->checkSourcePermission('delete');
                        $this->checkSourcePermission('publish');
                        $model->restore();
                        Flash::success(__('Entries have been restored'));
                        break;

                    case 'forceDelete':
                        $this->checkSourcePermission('delete');
                        $model->forceDelete();
                        Flash::success(__('Entries have been deleted'));
                        break;

                    case 'duplicate':
                        $this->checkSourcePermission('create');
                        if ($this->isSectionReadOnly()) {
                            throw new ForbiddenException;
                        }
                        $copy = $model->duplicateRecord();
                        $copy->save(['propagate' => true]);
                        RecordIndexer::instance()->process($copy);
                        $this->indexRecordForOtherSites($copy);
                        Flash::success(__('Entries have been duplicated'));
                        break;

                    case 'approve':
                        $this->checkSourcePermission('publish');
                        $model->is_enabled = true;
                        $model->save();
                        Flash::success(__('Submissions have been approved'));
                        break;

                    case 'reject':
                        $this->checkSourcePermission('delete');
                        $model->delete();
                        Flash::success(__('Submissions have been rejected'));
                        break;

                    case 'spam':
                        $this->checkSourcePermission('delete');
                        $model->rejectOtherSpamSubmissions();
                        $model->delete();
                        Flash::success(__('Submissions have been marked as spam'));
                        break;
                }
            }
        }

        return $this->listRefresh();
    }

    /**
     * create action
     */
    public function create()
    {
        $this->checkSourcePermission('create');

        if ($this->isSectionReadOnly()) {
            throw new ForbiddenException;
        }

        if ($this->isSectionDraftable()) {
            return $this->asExtension('DraftController')->create();
        }

        $this->setPageTitleFromMessage('titleCreateForm', "Create Entry");

        $this->asExtension('FormController')->create();

        $this->prepareVars();

        $this->vars['initialState']['isCreateAction'] = true;
    }

    /**
     * update action
     */
    public function update($recordId = null)
    {
        $this->setPageTitleFromMessage('titleUpdateForm', "Update Entry");

        if ($this->isVersionMode()) {
            $response = $this->asExtension('VersionController')->update($recordId);
        }
        elseif ($this->isDraftMode()) {
            $response = $this->asExtension('DraftController')->update($recordId);
        }
        else {
            $response = $this->asExtension('FormController')->update($recordId);
        }

        if ($response) {
            return $response;
        }

        $model = $this->formGetModel();

        // Record not found or some error happened
        if (!$model) {
            return;
        }

        // Helpful redirect to active draft for non-publishers
        if (!$this->hasSourcePermission('publish') && ($redirect = $this->makeDraftRedirectToClosest($model))) {
            return $redirect;
        }

        if ($model->isVersionStatus()) {
            $this->actionView = 'version';
        }

        $this->prepareVars();
    }

    /**
     * prepareVars
     */
    protected function prepareVars()
    {
        $model = $this->getPrimaryModel();

        $this->vars['primaryModel'] = $model;
        $this->vars['entityName'] = $this->activeSource->name ?? '';
        $this->vars['activeSource'] = $this->activeSource;
        $this->vars['initialState'] = $this->makeInitialState($model);
        $this->vars['langState'] = $this->makeLangState();
    }

    /**
     * makeInitialState
     */
    public function makeInitialState($model): array
    {
        if (!$model) {
            return [];
        }

        $initialState = [
            'primaryRecordUrl' => $this->actionUrl($model->getKey()),
            'entryTypeOptions' => $model->getContentGroupOptions(),
            'draftable' => $this->isSectionDraftable(),
            'contentGroup' => $model->content_group,
            'isDraft' => $this->isSectionDraftable() && $this->formGetModel()->isDraftStatus(),
            'isSingular' => $this->isSectionSingular(),
            'isDeleted' => $model->trashed(),
            'isLocked' => $this->isLiveRecordLocked($this->formGetModel()),
            'drafts' => $model->getDraftRecords(),
            'statusCode' => $model->status_code,
            'hasPreviewPage' => $this->hasPreviewPage(),
            'statusCodeOptions' => Arr::trans($model->getStatusCodeOptions()),
            'showTreeControls' => $this->isSectionStructured() && $this->activeSource->hasTree() && !$model->trashed(),
            'fullSlug' => $model->fullslug,
            'canDelete' => $this->hasSourcePermission('delete'),
            'canPublish' => $this->hasSourcePermission('publish'),
            'canRestore' => $model->trashed(),
            'isSubmission' => $this->isSectionSubmission(),
        ];

        if ($initialState['isDraft']) {
            $formModel = $this->formGetModel();
            $initialState['isFirstDraft'] = $formModel->isFirstDraftStatus();
            $initialState['draftNotes'] = $formModel->getDraftNotes();
            $initialState['draftName'] = $formModel->getDraftName();
            $initialState['currentDraftId'] = $formModel->getDraftId();
        }

        $showEntryTypeSelector = isset($initialState['entryTypeOptions']) && $initialState['entryTypeOptions'];
        if ($initialState['isDraft'] && !$initialState['isFirstDraft']) {
            $showEntryTypeSelector = false;
        }

        if ($initialState['isDeleted']) {
            $showEntryTypeSelector = false;
        }

        $initialState['showEntryTypeSelector'] = $showEntryTypeSelector;

        return $initialState;
    }

    /**
     * makeLangState
     */
    public function makeLangState()
    {
        return [
            'form_save' => e(Lang::get('backend::lang.form.save')),
            'form_delete' => e(Lang::get('backend::lang.form.delete')),
            'form_restore' => e(Lang::get('backend::lang.form.restore')),
            'form_error' => e(Lang::get('backend::lang.form.error')),
            'form_confirm_delete' => e(Lang::get('backend::lang.form.confirm_delete')),
            'form_save_close' => __("Save & Close"),
            'force_delete' => __("Delete Forever"),
            'force_delete_confirm' => __("Do you really want to delete this permanently?"),
            'save_draft' => __("Save Draft"),
            'discard_draft' => __("Discard Draft"),
            'discard_draft_confirm' => __("Do you really want to discard the draft?"),
            'save_apply_draft' => __("Save & Apply Draft"),
            'delete_entry_confirm' => __("Do you really want to delete the record? It will also delete all drafts if any exist."),
            'create_draft' => __("Create New Draft"),
            'select_draft' => __("Select Draft to Edit"),
            'edit_primary_record' => __("Edit the Primary Record"),
            'draft_notes' => __("Notes"),
            'confirm_create_draft' => __("The document has unsaved changes. Do you want to discard them and proceed with creating a new draft?"),
            'preview' => __("Preview"),
            'unnamed_draft' => __("Unnamed Draft"),
            'submission_reject_confirm_title' => __("Reject Submission"),
            'submission_reject_confirm' => __("Are you sure you want to reject this submission?"),
            'submission_spam_confirm_title' => __("Mark as Spam"),
            'submission_spam_confirm' => __("This will also reject other recent submissions from the same IP address. Are you sure?"),
        ];
    }

    /**
     * prepareAjaxResponseVars
     */
    protected function prepareAjaxResponseVars()
    {
        $model = $this->formGetModel();

        return [
            'result' => [
                'drafts' => $model->getDraftRecords(),
                'versions' => $model->getVersionRecords(),
                'statusCode' => $model->status_code,
                'fullSlug' => $model->fullslug
            ]
        ];
    }

    /**
     * getPrimaryModel
     */
    protected function getPrimaryModel()
    {
        if ($this->isVersionMode()) {
            return $this->versionGetPrimaryModel();
        }

        if ($this->isDraftMode()) {
            return $this->draftGetPrimaryModel();
        }

        return $this->formGetModel();
    }

    /**
     * onCommitDraft is saving a draft without publishing it
     */
    public function onCommitDraft($recordId = null)
    {
        $redirect = $this->asExtension('DraftController')->onCommitDraft($recordId);
        if (post('close')) {
            return $redirect;
        }

        return $this->prepareAjaxResponseVars();
    }

    /**
     * onSave
     */
    public function onSave($recordId = null)
    {
        if ($this->actionMethod === 'update') {
            if ($this->isSectionDraftable()) {
                $this->checkSourcePermission('publish');
            }

            $redirect = $this->asExtension('FormController')->update_onSave($recordId);
            if (post('close')) {
                return $redirect;
            }

            return $this->prepareAjaxResponseVars();
        }
        else {
            if ($this->actionMethod !== 'create' || $this->isSectionReadOnly()) {
                throw new ForbiddenException;
            }

            $this->checkSourcePermission('create');

            // Drafts sections create through a first draft, saving directly writes live content
            if ($this->isSectionDraftable()) {
                $this->checkSourcePermission('publish');
            }

            return $this->asExtension('FormController')->create_onSave();
        }
    }

    /**
     * onDelete
     */
    public function onDelete($recordId = null)
    {
        $this->checkSourcePermission('delete');

        if ($this->actionMethod === 'update') {
            return $this->asExtension('FormController')->update_onDelete($recordId);
        }
    }

    /**
     * onRestore
     */
    public function onRestore($recordId = null)
    {
        $this->checkSourcePermission('delete');
        $this->checkSourcePermission('publish');

        if ($model = $this->formFindModelObject($recordId)) {
            $model->restore();

            Flash::success(Lang::get('backend::lang.form.restore_success', [
                'name' => Lang::get($this->asExtension('FormController')->getConfig('name', 'backend::lang.model.name'))
            ]));

            return Redirect::refresh();
        }
    }

    /**
     * onForceDelete
     */
    public function onForceDelete($recordId = null)
    {
        $this->checkSourcePermission('delete');

        if ($model = $this->formFindModelObject($recordId)) {
            $model->forceDelete();

            Flash::success(__(":name Deleted", [
                'name' => Lang::get($this->asExtension('FormController')->getConfig('name', 'backend::lang.model.name'))
            ]));

            if ($redirect = $this->makeRedirect('delete', $model)) {
                return $redirect;
            }
        }
    }

    /**
     * onSubmissionReject rejects a single submission from the edit page
     */
    public function onSubmissionReject($recordId = null)
    {
        $this->checkSourcePermission('delete');

        if ($model = $this->formFindModelObject($recordId)) {
            $model->delete();

            Flash::success(__('Submission has been rejected'));

            return $this->makeRedirect('delete', $model) ?: Redirect::refresh();
        }
    }

    /**
     * onSubmissionSpam rejects a submission and other recent submissions from the same IP
     */
    public function onSubmissionSpam($recordId = null)
    {
        $this->checkSourcePermission('delete');

        if ($model = $this->formFindModelObject($recordId)) {
            $model->rejectOtherSpamSubmissions();
            $model->delete();

            Flash::success(__('Submission has been marked as spam'));

            return $this->makeRedirect('delete', $model) ?: Redirect::refresh();
        }
    }

    /**
     * onChangeEntryType
     */
    public function onChangeEntryType()
    {
        // Relation Controller
        if (post('_relation_field')) {
            $widget = $this->relationGetManageFormWidget();
            $this->onRelationManageForm();
            $widget->setFormValues();
            return ['#'.$widget->getId('managePopup') => $this->relationMakePartial('manage_form')];
        }

        $this->formGetWidget()->setFormValues();
        $this->prepareVars();

        return ['#entryPrimaryTabs' => $this->makePartial('primary_tabs')];
    }

    /**
     * onResetStructure
     */
    public function onResetStructure()
    {
        if (!$this->isSectionStructured()) {
            throw new ForbiddenException;
        }

        $this->checkSourcePermission('publish');

        $model = $this->listGetWidget()->getModel();
        $model->resetTreeNesting();
        $model->resetTreeOrphans();

        Flash::success(__("Structure has been reset"));

        return $this->listRefresh();
    }

    /**
     * listGetConfig
     */
    public function listGetConfig($definition)
    {
        $section = $this->activeSource;

        $config = $this->asExtension('ListController')->listGetConfig($definition);

        // Structure config
        if ($this->isSectionStructured()) {
            $config->structure = [
                'maxDepth' => $section->getMaxDepth(),
                'showTree' => $section->hasTree(),
                'permissions' => $section->getPermissionCodeName('publish'),
            ] + ((array) $section->structure);
        }

        // Default sorting
        if ($section->defaultSort) {
            $config->defaultSort = $section->defaultSort;
        }

        // Each source needs its own session store
        $config->widgetAlias = camel_case(
            $definition . '-' . $section->handleSlug
        );

        // Model class
        $config->modelClass = $this->modelInstance::class;

        return $config;
    }

    /**
     * relationExtendManageWidget
     */
    public function relationExtendManageWidget($widget, $field, $model)
    {
        $model = $widget->getModel();

        // Entry type switching
        if ($model instanceof \Tailor\Classes\BlueprintModel) {
            if ($entryType = post('_content_group_switch')) {
                $model->setBlueprintGroup($entryType);
            }
            elseif (!$model->exists) {
                // Ignore the parent form value when opening the child form (see _edit_popup.php)
                $model->setDefaultContentGroup(post('_form_session_key') ? post('_content_group_value') : null);
            }
        }

        // Disable adaptive fields
        $widget->bindEvent('form.extendFields', function ($fields) {
            foreach ($fields as $field) {
                if ($field->span === 'adaptive') {
                    $field->span('full')->externalToolbarBus(null);
                }
            }
        });

        // Publishing fields of child entries require publish permission on their own blueprint
        if (
            $widget instanceof \Backend\Widgets\Form &&
            $model instanceof EntryRecord &&
            !BackendAuth::userHasAccess($model->getBlueprintDefinition()->getPermissionCodeName('publish'))
        ) {
            if (!$model->exists) {
                $model->is_enabled = false;
            }

            $widget->bindEvent('form.extendFields', function () use ($widget) {
                $widget->getField('is_enabled')?->hidden();
                $widget->getField('published_at')?->hidden();
                $widget->getField('expired_at')?->hidden();
            });
        }
    }

    /**
     * relationExtendConfig makes relation managed children read only when they belong to live content the user cannot publish
     */
    public function relationExtendConfig($config, $field, $model)
    {
        if ($this->isLiveRecordLocked($model) || $this->isSectionReadOnly()) {
            $config->readOnly = true;
        }
    }

    /**
     * relationBeforeSave
     */
    public function relationBeforeSave($field, $model)
    {
        // Entry type switching
        if (
            $model instanceof \Tailor\Classes\BlueprintModel &&
            ($entryType = post('_content_group_value'))
        ) {
            $model->setBlueprintGroup($entryType);
        }
    }

    /**
     * listExtendModel
     */
    public function listExtendModel($model)
    {
        $model->extendWithBlueprint($this->activeSource->uuid);

        return $model;
    }

    /**
     * listExtendQuery
     */
    public function listExtendQuery($query)
    {
        if ($this->isSectionDraftable()) {
            $query->withSavedDrafts();
        }
    }

    /**
     * listExtendRecords
     */
    public function listExtendRecords($records)
    {
        $this->eagerLoadRelationsForList($this->listGetWidget(), $records);
    }

    /**
     * listOverrideRecordUrl
     */
    public function listOverrideRecordUrl($record, $definition = null)
    {
        return "tailor/entries/{$this->activeSource->handleSlug}/{$record->id}";
    }

    /**
     * listAfterReorder
     */
    public function listAfterReorder($record, $definition = null)
    {
        // Reload the new record position
        $record = $record->newQueryWithoutScopes()->find($record->getKey());

        RecordIndexer::instance()->process($record);

        $this->indexRecordForOtherSites($record);
    }

    /**
     * listExtendRefreshResults updates bulk actions when the list changes
     */
    public function listExtendRefreshResults($filter, $result)
    {
        return ['#listBulkActions' => $this->makePartial('list_bulk_actions')];
    }

    /**
     * eagerLoadRelations
     */
    protected function eagerLoadRelationsForList($list, $models)
    {
        if (!$models->count()) {
            return;
        }

        $definitions = $models->first()->getRelationDefinitions();

        foreach ($definitions as $type => $relations) {
            foreach ($relations as $name => $options) {
                if (!$list->isColumnVisible($name)) {
                    continue;
                }

                $models->loadMissing($name);
            }
        }
    }

    /**
     * formBeforeSave
     */
    public function formBeforeSave($model)
    {
        // Entry type switching
        if ($entryType = post('_content_group_value')) {
            $model->setBlueprintGroup($entryType);
        }

        if ($this->isSectionVersionable()) {
            $this->asExtension('VersionController')->versionBeforeSave($model);
        }
    }

    /**
     * formAfterSave
     */
    public function formAfterSave($model)
    {
        RecordIndexer::instance()->process($model);

        $this->indexRecordForOtherSites($model);
    }

    /**
     * formFindModelObject
     */
    public function formFindModelObject($recordId)
    {
        if (!$recordId && $this->isSectionSingular()) {
            $recordId = $this->findSingularModelObjectWithFallback()->getKey();
        }

        $model = $this->modelInstance::inSection($this->activeSource->handle);

        // Remove multisite restriction
        if ($this->formHasMultisite($model)) {
            $model = $model->withSites();
        }

        if ($this->isVersionMode()) {
            $model = $model->withVersions();
        }

        if ($this->isDraftMode()) {
            $model = $model->withDrafts();
        }
        else {
            $model = $model->withSavedDrafts();
        }

        // Include deleted records
        $model = $model->withTrashed()->find($recordId);

        if (!$model) {
            throw new ApplicationException(__("Form record with an ID of :id could not be found.", [
                'class' => $this->modelInstance::class, 'id' => $recordId
            ]));
        }

        // Enforce site role isolation on the resolved record
        if ($this->formHasMultisite($model) && !BackendAuth::userHasSiteAccess($model->site_id)) {
            throw new ApplicationException(__("Form record with an ID of :id could not be found.", [
                'class' => $this->modelInstance::class, 'id' => $recordId
            ]));
        }

        // Mimic parent method
        $this->formExtendModel($model);

        return $model;
    }

    /**
     * formGetRedirectUrl
     */
    public function formGetRedirectUrl($context = null, $model = null): string
    {
        if (post('close') || $this->isSectionSingular() || $context === 'delete') {
            $url = 'tailor/entries/'.$this->activeSource->handleSlug;
        }
        else {
            $url = 'tailor/entries/'.$this->activeSource->handleSlug.'/'.$model->getKey();
        }

        return $url;
    }

    /**
     * formCreateModelObject
     */
    public function formCreateModelObject()
    {
        $model = $this->modelInstance;

        $model->extendWithBlueprint($this->activeSource->uuid);

        $model->setDefaultContentGroup(get('entry_type'));

        // Without publish permission, enabled should be default false
        if (!$this->hasSourcePermission('publish')) {
            $model->is_enabled = false;
        }

        return $model;
    }

    /**
     * formExtendModel
     */
    public function formExtendModel($model)
    {
        // Entry type switching
        if ($entryType = post('_content_group_switch')) {
            $model->setBlueprintGroup($entryType);
        }
        // Preserve the unsaved entry type during AJAX requests
        elseif ($entryType = post('_content_group_value')) {
            $model->setDefaultContentGroup($entryType);
        }
    }

    /**
     * formExtendFieldsBefore disables form features that would write live content the user cannot publish.
     */
    public function formExtendFieldsBefore($widget)
    {
        // Form widgets inherit preview mode, which stops their handlers from saving immediately
        if ($this->isLiveRecordLocked($widget->model)) {
            $widget->previewMode = true;
        }

        // Other site records resolved from a published record or its drafts are live content
        if (
            $this->isSectionDraftable() &&
            $widget->model instanceof EntryRecord &&
            !$widget->model->isFirstDraftStatus() &&
            !$this->hasSourcePermission('publish')
        ) {
            $widget->useTranslatable = false;
        }
    }

    /**
     * formExtendFields
     */
    public function formExtendFields($widget)
    {
        if (!$this->hasSourcePermission('publish')) {
            $widget->getField('is_enabled')?->hidden();
            $widget->getField('published_at')?->hidden();
            $widget->getField('expired_at')?->hidden();
        }

        // Read only submissions keep their submitted values, only the approval status can change
        if ($this->isSectionReadOnly()) {
            foreach ($widget->getFields() as $name => $field) {
                if ($name !== 'is_enabled') {
                    $field->disabled();
                }
            }
        }
    }

    /**
     * checkSourcePermission
     */
    public function checkSourcePermission($names = null, $throwException = true)
    {
        if ($names) {
            $permissionNames = array_map(function($name) {
                return $this->activeSource->getPermissionCodeName($name);
            }, (array) $names);
        }
        else {
            $permissionNames = [$this->activeSource->getPermissionCodeName()];
        }

        $hasPermission = $this->user->hasAnyAccess($permissionNames);

        if (!$hasPermission && $throwException) {
            throw new ForbiddenException;
        }

        return $hasPermission;
    }

    /**
     * hasSourcePermission
     */
    public function hasSourcePermission(...$names)
    {
        return $this->checkSourcePermission($names, false);
    }

    /**
     * isLiveRecordLocked returns true when the model is live content of a drafts section and the user cannot publish.
     */
    protected function isLiveRecordLocked($model): bool
    {
        return $this->isSectionDraftable() &&
            $model instanceof EntryRecord &&
            !$model->isDraftStatus() &&
            !$this->hasSourcePermission('publish');
    }

    /**
     * isSectionActive
     */
    protected function isSectionActive(Blueprint $section): bool
    {
        return $this->activeSource->uuid === $section->uuid;
    }

    /**
     * isSectionDraftable
     */
    protected function isSectionDraftable(): bool
    {
        return $this->activeSource && $this->activeSource->useDrafts();
    }

    /**
     * isSectionVersionable
     */
    protected function isSectionVersionable(): bool
    {
        return $this->activeSource && $this->activeSource->useVersions();
    }

    /**
     * isSectionSingular
     */
    protected function isSectionSingular(): bool
    {
        return $this->activeSource && $this->activeSource instanceof SingleBlueprint;
    }

    /**
     * isSectionMultisite
     */
    protected function isSectionMultisite(): bool
    {
        return $this->activeSource && $this->activeSource->useMultisite();
    }

    /**
     * isSectionStructure
     */
    protected function isSectionStructured(): bool
    {
        return $this->activeSource && $this->activeSource instanceof StructureBlueprint;
    }

    /**
     * isSectionSubmission
     */
    protected function isSectionSubmission(): bool
    {
        return $this->activeSource && $this->activeSource instanceof SubmissionBlueprint;
    }

    /**
     * isSectionReadOnly returns true when records cannot be created or edited in the admin panel
     */
    protected function isSectionReadOnly(): bool
    {
        return $this->isSectionSubmission() && $this->activeSource->isReadOnly();
    }

    /**
     * makeBlueprintSource
     */
    protected function makeBlueprintSource($activeSource = null): void
    {
        $this->activeSource = $activeSource
            ? BlueprintIndexer::instance()->findSectionByHandle($activeSource)
            : null;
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
        $section = $this->activeSource;

        if (!$section) {
            $this->pageTitle = $defaultMessage;
            return;
        }

        $vars = [
            'name' => $section->name
        ];

        $this->pageTitle = $section->getMessage(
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

        if (!$this->isSectionMultisite()) {
            return $this->modelInstance::findSingleForSectionUuid($uuid);
        }

        // Check site context first
        $record = $this->modelInstance::inSectionUuid($uuid)->first();
        if ($record) {
            return $record;
        }

        // Try by removing the multisite restriction
        $record = $this->modelInstance::inSectionUuid($uuid)->withSites()->first();
        if ($record) {
            return $record;
        }

        // Time to create a new record
        return $this->modelInstance::findSingleForSectionUuid($uuid);
    }

    /**
     * indexRecordForOtherSites runs the record indexer on the copies of a record in the other sites,
     * since moving a record in a synced structure moves its copies too.
     */
    protected function indexRecordForOtherSites($record): void
    {
        if (
            !$this->isSectionStructured() ||
            !$record->isMultisiteSyncEnabled() ||
            !$record->getMultisiteConfig('structure', true)
        ) {
            return;
        }

        foreach ($record->getMultisiteSyncSites() as $siteId) {
            if ((int) $siteId === (int) $record->site_id) {
                continue;
            }

            $otherRecord = $record->findForSite($siteId);
            if (!$otherRecord || $otherRecord->trashed()) {
                continue;
            }

            Site::withContext($siteId, function () use ($otherRecord) {
                RecordIndexer::instance()->process($otherRecord);
            });
        }
    }
}
