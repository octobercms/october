<?php

use System\Classes\MailManager;
use System\Models\MailTemplate;

/**
 * MailTemplateTest covers listing the database and file mail templates together.
 */
class MailTemplateTest extends PluginTestCase
{
    /**
     * @var bool useTransactions isolates each test with a database transaction
     */
    protected $useTransactions = true;

    /**
     * testAllTemplatesIncludesFileTemplates ensures file templates without a database row are listed once
     */
    public function testAllTemplatesIncludesFileTemplates()
    {
        $fileCodes = [];
        foreach ((array) MailManager::instance()->listRegisteredTemplates() as $code => $view) {
            if (View::exists($view)) {
                $fileCodes[] = $code;
            }
        }

        $this->assertGreaterThan(1, count($fileCodes));

        // Only the first file template keeps a database row, the rest come from their views
        MailTemplate::whereIn('code', $fileCodes)->delete();
        $this->saveTemplate($fileCodes[0]);
        $this->saveTemplate('test::mail.custom_db_template');

        $codes = array_map(fn($template) => $template->code, MailTemplate::allTemplates());

        $this->assertContains('test::mail.custom_db_template', $codes);
        foreach ($fileCodes as $code) {
            $this->assertContains($code, $codes);
        }

        $this->assertSame(array_unique($codes), $codes);
    }

    /**
     * saveTemplate saves a custom database template with the given code
     */
    protected function saveTemplate(string $code): void
    {
        $template = new MailTemplate;
        $template->code = $code;
        $template->description = 'Custom Description';
        $template->subject = 'Custom Subject';
        $template->content_html = '<p>Custom</p>';
        $template->is_custom = true;
        $template->save();
    }
}
