<?php namespace Tailor\Models;

use App;
use Str;
use Mail;
use Cache;
use Backend;
use Request;
use Backend\Models\UserGroup;
use October\Contracts\Element\ListElement;
use October\Contracts\Element\FormElement;
use October\Contracts\Element\FilterElement;
use Tailor\Classes\Scopes\SubmissionRecordScope;

/**
 * SubmissionRecord model for user-submitted content
 *
 * @package october\tailor
 * @author Alexey Bobkov, Samuel Georges
 */
class SubmissionRecord extends EntryRecord
{
    use \Tailor\Models\SubmissionRecord\HasSubmissionStatus;

    /**
     * @var array rules for validation — submissions don't require title or slug
     */
    public $rules = [];

    /**
     * @var array fillable fields
     */
    protected $fillable = [];

    /**
     * afterBoot
     */
    public function afterBoot()
    {
        static::addGlobalScope(new SubmissionRecordScope);
    }

    /**
     * beforeSave computes the record title from the blueprint configuration
     */
    public function beforeSave()
    {
        if ($title = $this->makeSubmissionTitle()) {
            $this->title = $title;
        }
    }

    /**
     * beforeCreate auto-generates title and slug for the submission
     */
    public function beforeCreate()
    {
        if (!$this->title) {
            $this->title = 'Submission #' . strtoupper(Str::random(8));
        }

        if (!$this->slug) {
            $this->slug = Str::slug($this->title) . '-' . Str::random(8);
        }

        $this->is_enabled = $this->isAutoApprovedSubmission();

        $this->stampSubmissionMetadata();

        parent::beforeCreate();
    }

    /**
     * beforeUpdate approves a partial submission as it completes, when the blueprint approves submissions automatically
     */
    public function beforeUpdate()
    {
        if ($this->isDirty('is_partial_submission') && $this->isAutoApprovedSubmission()) {
            $this->is_enabled = true;
        }

        parent::beforeUpdate();
    }

    /**
     * isAutoApprovedSubmission returns true for a completed submission when the blueprint approves submissions automatically
     */
    protected function isAutoApprovedSubmission(): bool
    {
        return !$this->is_partial_submission && $this->getBlueprintDefinition()->useAutoApprove();
    }

    /**
     * stampSubmissionMetadata captures the visitor IP and user agent for frontend submissions
     */
    protected function stampSubmissionMetadata(): void
    {
        if (App::runningInConsole() || App::runningInBackend()) {
            return;
        }

        $this->submitted_ip = Request::ip();
        $this->submitted_user_agent = Str::limit((string) Request::userAgent(), 250);
    }

    /**
     * rejectOtherSpamSubmissions rejects pending submissions sharing this record IP within the spam window,
     * including approved submissions when the blueprint approves submissions automatically.
     */
    public function rejectOtherSpamSubmissions(): void
    {
        if (!$ip = $this->submitted_ip) {
            return;
        }

        $blueprint = $this->getBlueprintDefinition();

        $days = $blueprint->getSpamSweepDays();
        if ($days <= 0) {
            return;
        }

        $query = $this->newQuery()
            ->where('submitted_ip', $ip)
            ->where('id', '<>', $this->getKey())
            ->where('created_at', '>=', now()->subDays($days));

        // Automatic approval is not a moderation decision, so approved records are swept too
        if (!$blueprint->useAutoApprove()) {
            $query->where('is_enabled', false);
        }

        $others = $query->get();

        foreach ($others as $other) {
            $other->delete();
        }
    }

    /**
     * sendSubmissionNotifications emails the configured admin user group and addresses about
     * this submission, failing softly since the record is already saved.
     */
    public function sendSubmissionNotifications(): void
    {
        try {
            $blueprint = $this->getBlueprintDefinition();
            if (!$recipients = $this->findSubmissionNotifyRecipients()) {
                return;
            }

            $replyTo = $this->findSubmissionReplyToAddress();

            Mail::sendTo($recipients, $blueprint->getNotifyTemplate(), $this->makeSubmissionNotifyVars(), function ($message) use ($replyTo) {
                if ($replyTo) {
                    $message->replyTo($replyTo);
                }
            });
        }
        catch (\Throwable $ex) {
            trace_log($ex);
        }
    }

    /**
     * findSubmissionNotifyRecipients returns the notification recipients keyed by email address,
     * combining the users of the notify group with the notify email addresses.
     */
    protected function findSubmissionNotifyRecipients(): array
    {
        $blueprint = $this->getBlueprintDefinition();
        $recipients = [];

        if ($groupCode = $blueprint->getNotifyGroup()) {
            $group = UserGroup::where('code', $groupCode)->first();
            if ($group && $group->users->count()) {
                foreach ($group->users as $user) {
                    $recipients[$user->email] = ['email' => $user->email, 'name' => $user->full_name];
                }
            }
            else {
                trace_log("Submission notification group [{$groupCode}] not found or has no users.");
            }
        }

        foreach ($blueprint->getNotifyEmails() as $email) {
            $recipients[$email] ??= ['email' => $email, 'name' => null];
        }

        return $recipients;
    }

    /**
     * makeSubmissionNotifyVars builds mail template variables from the submitted field values
     */
    protected function makeSubmissionNotifyVars(): array
    {
        $vars = $fields = [];

        foreach ($this->getContentFieldsetDefinition()->getAllFields() as $name => $field) {
            $value = $this->getAttribute($name);
            if (is_array($value)) {
                $value = implode(', ', array_filter($value, 'is_scalar'));
            }

            if (!is_scalar($value) || $value === '') {
                continue;
            }

            $vars[$name] = $value;
            $fields[] = ['label' => __($field->label ?? $name), 'value' => (string) $value];
        }

        $blueprint = $this->getBlueprintDefinition();

        return $vars + [
            'fields' => $fields,
            'record' => $this,
            'title' => $this->title,
            'blueprintName' => $blueprint->name,
            'recordUrl' => Backend::url('tailor/entries/'.$blueprint->handleSlug.'/'.$this->getKey()),
        ];
    }

    /**
     * findSubmissionReplyToAddress returns a valid email from the configured reply-to field
     */
    protected function findSubmissionReplyToAddress(): ?string
    {
        $field = $this->getBlueprintDefinition()->getNotifyReplyTo();
        $address = $field ? $this->getAttribute($field) : null;

        return is_string($address) && filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : null;
    }

    /**
     * purgeRejectedRecords permanently deletes rejected submissions past the blueprint
     * retention period, running at most once per interval for performance.
     */
    public static function purgeRejectedRecords(string $uuid): int
    {
        if (!Cache::add('tailor.purge-submissions.'.$uuid, true, now()->addHours(6))) {
            return 0;
        }

        $model = static::inSectionUuid($uuid);

        $days = $model->getBlueprintDefinition()->getPurgeRejectedDays();
        if ($days <= 0) {
            return 0;
        }

        $records = $model->newQuery()
            ->onlyTrashed()
            ->where('deleted_at', '<', now()->subDays($days))
            ->get();

        foreach ($records as $record) {
            $record->forceDelete();
        }

        return $records->count();
    }

    /**
     * makeSubmissionTitle builds a title from the titleTemplate config or common fallback fields
     */
    protected function makeSubmissionTitle(): string
    {
        if ($template = $this->getBlueprintDefinition()->getTitleTemplate()) {
            $title = $this->parseSubmissionTitleTemplate($template);
        }
        else {
            $title = $this->findSubmissionTitleFallback();
        }

        $title = trim(preg_replace('/\s+/', ' ', (string) $title));

        return Str::limit($title, 191);
    }

    /**
     * parseSubmissionTitleTemplate renders a Twig title template with field values and the record
     */
    protected function parseSubmissionTitleTemplate(string $template): string
    {
        try {
            // Escaping is disabled since the result is stored as plain text
            return App::make('twig.environment')
                ->createTemplate('{% autoescape false %}'.$template.'{% endautoescape %}')
                ->render($this->attributes + ['record' => $this]);
        }
        catch (\Throwable $ex) {
            trace_log($ex);
            return '';
        }
    }

    /**
     * findSubmissionTitleFallback checks common field names for a usable title value
     */
    protected function findSubmissionTitleFallback(): string
    {
        foreach (['name', 'subject', 'author_name', 'full_name', 'email'] as $field) {
            if (!empty($this->attributes[$field])) {
                return (string) $this->attributes[$field];
            }
        }

        return '';
    }

    /**
     * defineListColumns
     */
    public function defineListColumns(ListElement $host)
    {
        $host->defineColumn('id', 'ID')->invisible();
        $host->defineColumn('title', 'Title')->searchable(true);

        $this->getContentFieldsetDefinition()->defineAllListColumns($host, ['except' => $this->fieldModifiers]);

        $host->defineColumn('submitted_ip', 'IP Address')->invisible()->searchable();
        $host->defineColumn('created_at', 'Submitted')->displayAs('datetime')->sortableDefault('desc');
        $host->defineColumn('status_code', 'Status')->shortLabel('')->displayAs('selectable')->sortable(false)->align('right');
        $this->applyCoreColumnModifiers($host);
    }

    /**
     * defineFilterScopes
     */
    public function defineFilterScopes(FilterElement $host)
    {
        $host->defineScope('status_code', 'Status')->displayAs('dropdown')->options('getStatusCodeOptions')->emptyOption('All Submissions')->modelScope('applyStatusFromFilter');

        $this->getContentFieldsetDefinition()->defineAllFilterScopes($host, ['except' => $this->fieldModifiers]);

        $host->defineScope('submitted_ip', 'IP Address')->displayAs('text');

        $this->applyCoreScopeModifiers($host);
    }

    /**
     * defineFormFields
     */
    public function defineFormFields(FormElement $host)
    {
        $host->addFormField('title', 'Title')->disabled()->cssClass('primary-title-field');
        $this->applyCoreFieldModifiers($host);
    }

    /**
     * defineSecondaryFormFields
     */
    public function defineSecondaryFormFields(FormElement $host)
    {
        $host->addFormField('is_enabled', 'Approved')->displayAs('switch')->defaults(false);
        $host->addFormField('created_at', 'Submitted')->displayAs('datepicker')->mode('datetime')->disabled()->context(['update', 'preview']);
        $host->addFormField('submitted_ip', 'IP Address')->disabled()->context(['update', 'preview']);
        $host->addFormField('submitted_user_agent', 'User Agent')->disabled()->context(['update', 'preview']);
        $this->applyCoreFieldModifiers($host);
    }
}
