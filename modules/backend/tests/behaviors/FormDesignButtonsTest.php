<?php

use Backend\Models\UserGroup;
use Backend\Controllers\UserGroups;

require_once __DIR__.'/../fixtures/models/BackendUserFixture.php';

class FormDesignButtonsTest extends PluginTestCase
{
    /**
     * @var bool useTransactions isolates each test with a database transaction
     */
    protected $useTransactions = true;

    /**
     * testDocumentCreateSaveFollowsRedirect ensures saving a new record follows the create redirect.
     */
    public function testDocumentCreateSaveFollowsRedirect()
    {
        $html = $this->renderDocumentForm();

        $this->assertNull($this->getSaveButtonData($html));
    }

    /**
     * testDocumentUpdateSaveStaysOnForm ensures saving an existing record stays on the form.
     */
    public function testDocumentUpdateSaveStaysOnForm()
    {
        $html = $this->renderDocumentForm($this->makeGroup());

        $this->assertSame('redirect: 0', $this->getSaveButtonData($html));
    }

    /**
     * getSaveButtonData returns the request data of the Save button, not Save & Close, or null when it has none.
     */
    protected function getSaveButtonData(string $html): ?string
    {
        preg_match_all('/<button[^>]*>/', $html, $matches);

        foreach ($matches[0] as $tag) {
            if (str_contains($tag, 'data-request="onSave"') && !str_contains($tag, 'data-browser-redirect-back')) {
                return preg_match('/data-request-data="([^"]*)"/', $tag, $data) ? $data[1] : null;
            }
        }

        $this->fail('The save button was not rendered.');
    }

    /**
     * renderDocumentForm renders the user groups form in the document design, using the update context when a group is passed.
     */
    protected function renderDocumentForm(?UserGroup $group = null): string
    {
        $this->actingAs((new BackendUserFixture)->asSuperUser());

        Block::reset();

        $controller = new UserGroups;
        $controller->asExtension('FormController')->setConfig([
            'name' => 'Group',
            'form' => '~/modules/backend/models/usergroup/fields.yaml',
            'modelClass' => UserGroup::class,
            'design' => ['displayMode' => 'document'],
        ]);

        if ($group) {
            $controller->update($group->id);
        }
        else {
            $controller->create();
        }

        return $controller->formRenderDesign() . Block::get('body');
    }

    /**
     * makeGroup saves a user group to open in the update context.
     */
    protected function makeGroup(): UserGroup
    {
        $group = new UserGroup;
        $group->name = 'Content Editors';
        $group->save();

        return $group;
    }

    /**
     * tearDown
     */
    public function tearDown(): void
    {
        Block::reset();

        parent::tearDown();
    }
}
