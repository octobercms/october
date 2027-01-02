<?php

use Cms\Classes\Page;
use Cms\Classes\Theme;
use Cms\Classes\Layout;
use October\Rain\Halcyon\Model;

class CmsObjectQueryTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        Model::clearBootedModels();
        Model::flushEventListeners();
    }

    public function testWhere()
    {
        $page = Page::where('layout', 'caramba')->first();
        $this->assertEquals('/no-layout', $page->url);
    }

    public function testWhereComponent()
    {
        $pages = Page::whereComponent('testArchive', 'posts-per-page', '6');
        $this->assertCount(1, $pages->all());

        $page = $pages->first();
        $this->assertEquals('/with-components', $page->url);
    }

    public function testWithComponent()
    {
        $pages = Page::withComponent('testArchive')->all();
        $this->assertCount(2, $pages);
        foreach ($pages as $page) {
            $this->assertTrue(!!$page->hasComponent('testArchive'));
        }
    }

    public function testWithComponentCallback()
    {
        include_once base_path() . '/modules/system/tests/fixtures/plugins/october/tester/components/Archive.php';

        $pages = Page::withComponent('testArchive', function ($component) {
            return $component->property('posts-per-page') == '69';
        })->all();

        $this->assertCount(1, $pages);
    }

    public function testLists()
    {
        // Default theme: test
        $pages = Page::lists('baseFileName');
        sort($pages);

        $this->assertEquals([
            "404",
            "a/a-page",
            "ajax-capture-test",
            "ajax-test",
            "authors",
            "b/b-page",
            "b/c/c-page",
            "blog-archive",
            "blog-category",
            "blog-post",
            "code-namespaces",
            "code-namespaces-aliases",
            "code-parser-recovery",
            "component-custom-render",
            "component-partial",
            "component-partial-alias-override",
            "component-partial-nesting",
            "component-partial-override",
            "cycle-test",
            "error",
            "index",
            "no-component",
            "no-component-class",
            "no-layout",
            "no-partial",
            "optional-full-php-tags",
            "optional-short-php-tags",
            "submission-thanks",
            "throw-php",
            "vue-ajax-test",
            "vue-empty",
            "vue-test",
            "with-ajax-component",
            "with-component",
            "with-components",
            "with-content",
            "with-layout",
            "with-partial-only",
            "with-partials",
            "with-placeholder",
            "with-props-attrs",
            "with-props-function",
            "with-props-nested",
        ], $pages);

        $layouts = Layout::lists('baseFileName');
        sort($layouts);

        $this->assertEquals([
            "a/a-layout",
            "ajax-test",
            "content",
            "cycle-test",
            "no-php",
            "partials",
            "php-parser-test",
            "placeholder",
            "sidebar",
        ], $layouts);
    }

    public function testListsNonExistentTheme()
    {
        $pages = Page::inTheme('NON_EXISTENT_THEME')->lists('baseFileName');
        $this->assertEmpty($pages);
    }
}
