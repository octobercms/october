<?php namespace Tailor\Components;

use Session;
use Redirect;
use Cms\Classes\Page;
use Tailor\Classes\BlueprintIndexer;
use Tailor\Classes\ContentDecoder\SubmissionDecoder;
use Tailor\Models\SubmissionRecord;
use Cms\Classes\ComponentModuleBase;
use ApplicationException;

/**
 * SubmissionComponent handles user-submitted content via a Tailor blueprint

 */
class SubmissionComponent extends ComponentModuleBase
{
    /**
     * init attaches the wizard or standard form behavior based on the wizard property
     */
    public function init()
    {
        $this->extendClassWith(
            $this->property('wizard')
                ? \Cms\Behaviors\WizardComponent::class
                : \Cms\Behaviors\FormComponent::class
        );
    }

    /**
     * componentDetails
     */
    public function componentDetails()
    {
        return [
            'name' => 'Submission',
            'description' => 'Displays a submission form for user content.',
            'icon' => 'icon-inbox',
            'ajaxPartial' => true
        ];
    }

    /**
     * defineProperties
     */
    public function defineProperties()
    {
        return [
            'handle' => [
                'title' => 'Handle',
                'type' => 'dropdown',
                'showExternalParam' => false
            ],
            'wizard' => [
                'title' => 'Wizard Submission',
                'description' => 'Allow partial submissions across multiple steps',
                'type' => 'checkbox',
                'default' => false,
                'showExternalParam' => false
            ],
            'redirect' => [
                'title' => 'Redirect To',
                'description' => 'Page to redirect to after a successful submission',
                'type' => 'dropdown',
                'default' => '',
                'showExternalParam' => false
            ],
        ];
    }

    /**
     * getRedirectOptions
     */
    public function getRedirectOptions()
    {
        return ['' => '- none -'] + Page::getNameList();
    }

    /**
     * onRun restores the submitted record on the page redirected to after a successful submission
     */
    public function onRun()
    {
        if (!$recordId = Session::get($this->formGetSubmittedSessionKey())) {
            return;
        }

        if ($model = $this->formCreateModel()->newQuery()->find($recordId)) {
            $this->controller->vars['formSubmitted'] = true;
            $this->controller->vars['formModel'] = $model;
        }
    }

    /**
     * getHandleOptions
     */
    public function getHandleOptions()
    {
        $blueprints = BlueprintIndexer::instance()->listSections();

        $result = [];
        foreach ($blueprints as $bp) {
            if ($bp->type === 'submission') {
                $result[$bp->handle] = $bp->name . ' ('.$bp->handle.')';
            }
        }

        return $result;
    }

    /**
     * formCreateModel returns a new SubmissionRecord wired to the blueprint
     */
    public function formCreateModel()
    {
        $model = new SubmissionRecord;
        $model->extendWithBlueprint($this->getBlueprintUuid());
        return $model;
    }

    /**
     * formGetFieldConfig derives field definitions from the blueprint fieldset
     */
    public function formGetFieldConfig(): array
    {
        $fieldset = BlueprintIndexer::instance()
            ->findContentFieldset($this->getBlueprintUuid());

        if (!$fieldset) {
            return [];
        }

        // Core attributes such as is_enabled are never visitor input, even when a blueprint field modifies them
        $fieldModifiers = (new SubmissionRecord)->fieldModifiers;

        $config = [];
        foreach ($fieldset->getAllFields() as $name => $field) {
            if (in_array($name, $fieldModifiers)) {
                continue;
            }

            $config[$name] = [
                'label' => $field->label,
                'type' => $field->type ?? 'text',
                'validation' => $field->validation ?? '',
                'options' => $field->options ?? [],
                'placeholder' => $field->placeholder ?? '',
                'comment' => $field->comment ?? '',
                'default' => $field->defaults ?? null,
                'hidden' => (bool) ($field->hidden ?? false),
                'fileTypes' => $field->fileTypes ?? null,
                'maxFiles' => $field->maxFiles ?? null,
                'tags' => (array) ($field->tags ?? []),
            ];
        }

        return $config;
    }

    /**
     * formGetRejectedTypes accepts relation-backed types since the submission decoder guards them
     */
    public function formGetRejectedTypes(): array
    {
        return ['mediafinder'];
    }

    /**
     * formCoerceRelationValues applies relation-backed values via the submission decoder and sanitizes the remaining scalar values
     */
    public function formCoerceRelationValues($model, array $data, array $allowedFields): array
    {
        $decoder = new SubmissionDecoder($this);

        // Every relation except file attachments must pass the decoder trust rules
        $fileFields = $this->formGetFileFieldNames();
        $relationFields = [];
        foreach ($allowedFields as $name) {
            if ($model->hasRelation($name) && !in_array($name, $fileFields)) {
                $relationFields[] = $name;
            }
        }

        if ($relationFields) {
            // Nested uploaded files merge into their matching rows, postback values never can
            $values = array_replace_recursive(
                array_only($data, $relationFields),
                array_only(files(), $relationFields)
            );

            if ($values) {
                $decoder->decode($model, $values);
            }

            $data = array_except($data, $relationFields);
        }

        $fieldset = $model->getFieldsetDefinition();
        foreach ($data as $name => $value) {
            if ($field = $fieldset->getField($name)) {
                $data[$name] = $decoder->sanitizeFieldValue($field, $value);
            }
        }

        return $data;
    }

    /**
     * onFormSubmit adds spam protection before delegating to the behavior
     */
    public function onFormSubmit()
    {
        $this->checkHoneypot();

        $result = $this->getFormBehavior()->onFormSubmit();

        $model = $this->controller->vars['formModel'] ?? null;
        if ($model instanceof SubmissionRecord) {
            $model->sendSubmissionNotifications();

            if ($redirect = $this->makeSubmissionRedirect($model)) {
                return $redirect;
            }
        }

        return $result;
    }

    /**
     * makeSubmissionRedirect returns a redirect to the configured page, keeping the record for that page in the session
     */
    protected function makeSubmissionRedirect(SubmissionRecord $model)
    {
        if (!$pageName = $this->property('redirect')) {
            return null;
        }

        // A base identifier fills the :baseid parameter of the page, when it has one
        $params = $model->isBaseIdentifierEnabled() ? ['baseid' => $model->baseid] : [];

        if (!$url = $this->controller->pageUrl($pageName, $params)) {
            return null;
        }

        Session::flash($this->formGetSubmittedSessionKey(), $model->getKey());

        return Redirect::to($url);
    }

    /**
     * onFormStep adds spam protection before delegating the forward step to the behavior
     */
    public function onFormStep()
    {
        if (!$this->isClassExtendedWith(\Cms\Behaviors\WizardComponent::class)) {
            throw new ApplicationException('Multi-step submissions are not enabled for this form.');
        }

        $this->checkHoneypot();

        return $this->getFormBehavior()->onFormStep();
    }

    /**
     * onFormGoto delegates back navigation to the behavior, no validation required
     */
    public function onFormGoto()
    {
        if (!$this->isClassExtendedWith(\Cms\Behaviors\WizardComponent::class)) {
            throw new ApplicationException('Multi-step submissions are not enabled for this form.');
        }

        return $this->getFormBehavior()->onFormGoto();
    }

    /**
     * getFormBehavior returns the form behavior attached to this component
     * @return \Cms\Behaviors\FormComponent|\Cms\Behaviors\WizardComponent
     */
    protected function getFormBehavior()
    {
        return $this->asExtension('WizardComponent') ?: $this->asExtension('FormComponent');
    }

    /**
     * formMarkPartial flags the record as an incomplete submission
     */
    public function formMarkPartial($model): void
    {
        $model->is_partial_submission = true;
    }

    /**
     * formMarkComplete clears the incomplete submission flag
     */
    public function formMarkComplete($model): void
    {
        $model->is_partial_submission = false;
    }

    /**
     * formFindPartialModel only resolves records still marked as partial submissions
     */
    public function formFindPartialModel($model, $recordId)
    {
        return $model->newQuery()
            ->where($model->getKeyName(), $recordId)
            ->where('is_partial_submission', true)
            ->first();
    }

    /**
     * formGetSessionKey scopes partial submission tracking to the blueprint
     */
    public function formGetSessionKey(): string
    {
        return 'cms_form_partial.' . $this->getBlueprintUuid();
    }

    /**
     * formGetSubmittedSessionKey scopes the record kept for the redirect page to the blueprint
     */
    public function formGetSubmittedSessionKey(): string
    {
        return 'cms_form_submitted.' . $this->getBlueprintUuid();
    }

    /**
     * checkHoneypot rejects submissions that fill the hidden honeypot field
     */
    protected function checkHoneypot(): void
    {
        if (post('_oc_hp') !== null && strlen(post('_oc_hp')) > 0) {
            throw new ApplicationException('Submission blocked.');
        }
    }

    /**
     * getBlueprintUuid resolves the handle to a blueprint UUID
     */
    protected function getBlueprintUuid(): string
    {
        $handle = $this->property('handle');

        $blueprint = BlueprintIndexer::instance()->findSectionByHandle($handle);
        if (!$blueprint) {
            throw new ApplicationException("Submission handle [{$handle}] not found");
        }

        return $blueprint->uuid;
    }
}
