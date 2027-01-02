<?php

use Cms\Classes\Theme;
use Cms\Classes\Snippet;
use Cms\Classes\Controller;
use Cms\Classes\PageManager;
use Cms\Classes\SnippetManager;
use October\Tester\Components\Post;
use October\Tester\Components\Archive;

/**
 * SnippetComponentLookupTest covers how a component class named in content markup is matched to a registered snippet.
 */
class SnippetComponentLookupTest extends TestCase
{
    /**
     * setUp registers the post component as the only page snippet.
     */
    public function setUp(): void
    {
        parent::setUp();

        include_once base_path() . '/modules/system/tests/fixtures/plugins/october/tester/components/Archive.php';
        include_once base_path() . '/modules/system/tests/fixtures/plugins/october/tester/components/Post.php';

        SnippetComponentLookupTestProbe::$instances = 0;

        App::instance('cms.snippets', new class extends SnippetManager {
            protected function listComponentSnippets()
            {
                return $this->loadSnippetsFromArray([Post::class => 'testPost'], []);
            }

            protected function listThemeSnippets($theme)
            {
                return [];
            }

            public function getPartialSnippetMap($theme)
            {
                return ['pagePartial' => 'page-partial.htm'];
            }
        });
    }

    /**
     * testCachedLookupFindsRegisteredComponentSnippet ensures a registered snippet component is found by its class.
     */
    public function testCachedLookupFindsRegisteredComponentSnippet()
    {
        $snippet = $this->findCachedSnippet('testPost', Post::class);

        $this->assertInstanceOf(Snippet::class, $snippet);
        $this->assertEquals(Post::class, $snippet->getComponentClass());
    }

    /**
     * testCachedLookupRejectsComponentThatIsNotASnippet ensures a component that is not a page snippet is not found.
     */
    public function testCachedLookupRejectsComponentThatIsNotASnippet()
    {
        $this->assertNull($this->findCachedSnippet('testArchive', Archive::class));
    }

    /**
     * testCachedLookupRejectsOtherClasses ensures a class that is not a component is not found.
     */
    public function testCachedLookupRejectsOtherClasses()
    {
        $this->assertNull($this->findCachedSnippet('probe', SnippetComponentLookupTestProbe::class));
    }

    /**
     * testMarkupResolvesRegisteredComponentSnippet ensures a registered snippet keeps its component and property defaults.
     */
    public function testMarkupResolvesRegisteredComponentSnippet()
    {
        $snippetInfo = $this->extractSnippet('testPost', Post::class);

        $this->assertEquals(Post::class, $snippetInfo['component']);
        $this->assertTrue($snippetInfo['properties']['show-featured']);
    }

    /**
     * testMarkupCannotNameAnotherClass ensures a class named in the markup is neither created nor used as the component.
     */
    public function testMarkupCannotNameAnotherClass()
    {
        $snippetInfo = $this->extractSnippet('probe', SnippetComponentLookupTestProbe::class);

        $this->assertNull($snippetInfo['component']);
        $this->assertEquals([], $snippetInfo['properties']);
        $this->assertSame(0, SnippetComponentLookupTestProbe::$instances);
    }

    /**
     * testMarkupCannotSwapComponentOfRegisteredSnippet ensures a registered snippet code keeps its own component class.
     */
    public function testMarkupCannotSwapComponentOfRegisteredSnippet()
    {
        $snippetInfo = $this->extractSnippet('testPost', SnippetComponentLookupTestProbe::class);

        $this->assertEquals(Post::class, $snippetInfo['component']);
        $this->assertSame(0, SnippetComponentLookupTestProbe::$instances);
    }

    /**
     * testContentRendersRegisteredComponentSnippet ensures a registered snippet is rendered in page content.
     */
    public function testContentRendersRegisteredComponentSnippet()
    {
        $result = $this->renderSnippet('testPost', Post::class);

        $this->assertStringContainsString('I am an override partial! Yay', $result);
    }

    /**
     * testContentSkipsComponentThatIsNotASnippet ensures a component that is not a page snippet is not added to the page.
     */
    public function testContentSkipsComponentThatIsNotASnippet()
    {
        $result = $this->renderSnippet('testArchive', Archive::class);

        $this->assertStringStartsWith('<!--', $result);
        $this->assertNull(Controller::getController()->findComponentByName('testArchive'));
    }

    /**
     * testContentRendersPartialSnippet ensures a theme partial snippet is rendered by its code.
     */
    public function testContentRendersPartialSnippet()
    {
        (new Controller(Theme::load('test')))->run('/');

        $result = PageManager::processSnippets('<figure data-snippet="pagePartial">&nbsp;</figure>');

        $this->assertStringContainsString('PAGE PARTIAL', $result);
    }

    /**
     * testContentIgnoresComponentNamedOnPartialSnippet ensures a class named beside a partial snippet code is not created.
     */
    public function testContentIgnoresComponentNamedOnPartialSnippet()
    {
        $result = $this->renderSnippet('pagePartial', SnippetComponentLookupTestProbe::class);

        $this->assertStringContainsString('PAGE PARTIAL', $result);
        $this->assertSame(0, SnippetComponentLookupTestProbe::$instances);
    }

    /**
     * findCachedSnippet runs the lookup used when content is rendered.
     */
    protected function findCachedSnippet(string $code, string $componentClass)
    {
        return SnippetManager::instance()->findByCodeOrComponent(Theme::load('test'), $code, $componentClass, true);
    }

    /**
     * extractSnippet returns the details extracted from a snippet declaration in content markup.
     */
    protected function extractSnippet(string $code, string $componentClass): array
    {
        $markup = $this->makeDeclaration($code, $componentClass);

        $method = new ReflectionMethod(PageManager::class, 'extractSnippetsFromMarkup');

        return $method->invoke(null, $markup, Theme::load('test'))[$markup];
    }

    /**
     * renderSnippet processes a snippet declaration as content of the home page.
     */
    protected function renderSnippet(string $code, string $componentClass): string
    {
        (new Controller(Theme::load('test')))->run('/');

        return PageManager::processSnippets($this->makeDeclaration($code, $componentClass));
    }

    /**
     * makeDeclaration returns the markup the editor stores for a component snippet.
     */
    protected function makeDeclaration(string $code, string $componentClass): string
    {
        return '<figure data-snippet="'.$code.'" data-component="'.$componentClass.'">&nbsp;</figure>';
    }
}

/**
 * SnippetComponentLookupTestProbe counts how many times it has been created.
 */
class SnippetComponentLookupTestProbe
{
    /**
     * @var int instances created
     */
    public static $instances = 0;

    /**
     * __construct counts the instance.
     */
    public function __construct()
    {
        static::$instances++;
    }

    /**
     * defineProperties mirrors a component with no properties.
     */
    public function defineProperties()
    {
        return [];
    }
}
