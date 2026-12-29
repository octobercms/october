<?php namespace Tailor\Classes\Blueprint;

/**
 * SubmissionBlueprint for user-submitted content with approval workflow
 *
 * @package october\tailor
 * @author Alexey Bobkov, Samuel Georges
 */
class SubmissionBlueprint extends EntryBlueprint
{
    /**
     * @var string typeName of the blueprint
     */
    protected $typeName = 'submission';

    /**
     * getModelClassName
     */
    public function getModelClassName()
    {
        return \Tailor\Models\SubmissionRecord::class;
    }

    /**
     * getTitleTemplate returns a Twig template used to build the record title
     */
    public function getTitleTemplate(): ?string
    {
        return $this->submission['titleTemplate'] ?? null;
    }

    /**
     * getNotifyGroup returns the admin user group code to notify, null disables notifications
     */
    public function getNotifyGroup(): ?string
    {
        return $this->submission['notifyGroup'] ?? null;
    }

    /**
     * getNotifyEmails returns the valid email addresses to notify, accepting a single address or a list
     */
    public function getNotifyEmails(): array
    {
        $result = [];

        foreach ((array) ($this->submission['notifyEmail'] ?? []) as $email) {
            if (is_string($email) && filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
                $result[] = trim($email);
            }
        }

        return $result;
    }

    /**
     * getNotifyTemplate returns the mail template used for the notification
     */
    public function getNotifyTemplate(): string
    {
        return $this->submission['notifyTemplate'] ?? 'tailor:submission';
    }

    /**
     * getNotifyReplyTo returns the field name used as the reply-to address
     */
    public function getNotifyReplyTo(): string
    {
        return $this->submission['notifyReplyTo'] ?? 'email';
    }

    /**
     * getSpamSweepDays returns the lookback window for rejecting spam by IP, zero disables the sweep
     */
    public function getSpamSweepDays(): int
    {
        return (int) ($this->submission['spamSweepDays'] ?? 30);
    }

    /**
     * getPurgeRejectedDays returns days to keep rejected submissions, zero disables purging
     */
    public function getPurgeRejectedDays(): int
    {
        return (int) ($this->submission['purgeRejectedDays'] ?? 30);
    }

    /**
     * isReadOnly returns true when records keep their submitted values and cannot be created or edited in the admin panel
     */
    public function isReadOnly(): bool
    {
        return (bool) ($this->submission['readOnly'] ?? false);
    }

    /**
     * useAutoApprove returns true when submissions arrive approved instead of pending moderation
     */
    public function useAutoApprove(): bool
    {
        return (bool) ($this->submission['autoApprove'] ?? false);
    }

    /**
     * useDrafts returns false since submissions don't use drafts
     */
    public function useDrafts(): bool
    {
        return false;
    }

    /**
     * isEntryEnabledByDefault returns false since submissions arrive as pending, unless auto approved
     */
    public function isEntryEnabledByDefault(): bool
    {
        return $this->useAutoApprove();
    }

    /**
     * usePageFinder returns false since submissions are not linkable pages
     */
    public function usePageFinder(string $context = 'item')
    {
        return false;
    }
}
