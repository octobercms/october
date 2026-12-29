<?php namespace Tailor\Models\EntryRecord;

/**
 * HasDuplication
 *
 * @package october\tailor
 * @author Alexey Bobkov, Samuel Georges
 */
trait HasDuplication
{
    /**
     * duplicateRecord
     */
    public function duplicateRecord()
    {
        $copy = $this->duplicateWithRelations();
        $copy->is_enabled = false;

        // A duplicate is a new record, so it never keeps the base identifier of the original
        if (array_key_exists('baseid', $copy->getAttributes())) {
            $copy->baseid = null;
        }

        if ($this->title) {
            $copy->title = sprintf("%s (%s)", $this->title, __('Copy'));
        }

        if ($this->slug) {
            $copy->slug = $this->slug . '-copy';
        }

        return $copy;
    }
}
