<?php

use Cms\Classes\Page;
use Cms\Classes\Theme;
use Cms\Classes\PageCode;
use Cms\Classes\Controller;
use Tailor\Models\EntryRecord;
use Tailor\Components\SectionComponent;

class SectionComponentTest extends PluginTestCase
{
    /**
     * @var bool autoMigrateTailor migrates the tailor blueprints once for the reused database
     */
    protected $autoMigrateTailor = true;

    /**
     * @var bool useTransactions isolates each test with a database transaction
     */
    protected $useTransactions = true;

    /**
     * testFindsRecordByBaseIdentifier ensures the base identifier can be used as the lookup column.
     */
    public function testFindsRecordByBaseIdentifier()
    {
        $post = $this->makePost('First');
        $this->makePost('Second');

        $component = $this->makeComponent(['handle' => 'UnitTest\Post', 'identifier' => 'baseid', 'value' => $post->baseid]);

        $this->assertEquals($post->getKey(), $component->getPrimaryRecord()?->getKey());
    }

    /**
     * testUnknownBaseIdentifierFindsNothing ensures a value matching no record finds nothing.
     */
    public function testUnknownBaseIdentifierFindsNothing()
    {
        $this->makePost('First');

        $component = $this->makeComponent(['handle' => 'UnitTest\Post', 'identifier' => 'baseid', 'value' => 'missing']);

        $this->assertNull($component->getPrimaryRecord());
    }

    /**
     * makeComponent builds a section component wired to a CMS controller
     */
    protected function makeComponent(array $properties): SectionComponent
    {
        $theme = Theme::load('test');
        $controller = new Controller($theme);
        $page = Page::load($theme, 'index.htm');
        $pageCode = new PageCode($page, null, $controller);

        $component = new SectionComponent($pageCode, $properties);
        $component->name = $component->alias = 'section';

        return $component;
    }

    /**
     * makePost saves a published stream entry with a title.
     */
    protected function makePost(string $title): EntryRecord
    {
        $post = EntryRecord::inSection('UnitTest\Post');
        $post->title = $title;
        $post->slug = strtolower($title);
        $post->is_enabled = true;
        $post->save();

        return $post;
    }
}
