<?php

use Cms\Classes\Theme;
use Cms\Classes\Controller;
use Cms\Classes\CmsController;
use System\Models\SiteDefinition;

class CmsControllerTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        App::bind(Controller::class, fn () => new Controller(Theme::load('test')));

        $this->applyPrefixedSite('hu');
    }

    /**
     * testPrefixedNotFoundPage answers the not found page of a prefixed site with a 404 status
     */
    public function testPrefixedNotFoundPage()
    {
        $response = (new CmsController)->run('hu/404');

        $this->assertEquals(404, $response->getStatusCode());
        $this->assertEquals('<p>Page not found</p>', $response->getContent());
    }

    /**
     * testErrorPageHiddenInProduction serves the not found page when the error page is requested directly
     */
    public function testErrorPageHiddenInProduction()
    {
        Config::set('app.debug', false);

        foreach (['error', 'hu/error'] as $url) {
            $response = (new CmsController)->run($url);

            $this->assertEquals(404, $response->getStatusCode(), $url);
            $this->assertEquals('<p>Page not found</p>', $response->getContent(), $url);
        }
    }

    /**
     * testErrorPageShownInDebugMode
     */
    public function testErrorPageShownInDebugMode()
    {
        Config::set('app.debug', true);

        $response = (new CmsController)->run('hu/error');

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('<p>Something went wrong</p>', $response->getContent());
    }

    /**
     * applyPrefixedSite swaps the site manager with a stub that resolves every request to a prefixed site
     */
    protected function applyPrefixedSite(string $prefix): void
    {
        $site = new SiteDefinition;
        $site->attributes = [
            'code' => 'test-'.$prefix,
            'name' => 'Test Site',
            'locale' => $prefix,
            'is_enabled' => true,
            'is_prefixed' => true,
            'route_prefix' => '/'.$prefix
        ];
        $site->syncOriginal();

        Site::swap(new class(App::make('system.sites'), $site) {
            public function __construct(public $manager, public $site)
            {
            }

            public function getSiteFromRequest($rootUrl, $url)
            {
                return $this->site;
            }

            public function getActiveSite()
            {
                return $this->site;
            }

            public function applyActiveSite($site)
            {
            }

            public function __call($name, $params)
            {
                return $this->manager->$name(...$params);
            }
        });
    }
}
