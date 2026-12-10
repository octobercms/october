<?php

use Cms\Classes\Page;
use Cms\Classes\Theme;
use Cms\Models\PageLookupItem;
use System\Models\SiteDefinition;
use System\Classes\SiteCollection;

/**
 * PageMenuItemTest covers how a page menu item resolves.
 */
class PageMenuItemTest extends TestCase
{
    public function testMissingPageResolvesWithoutSiteLinks()
    {
        $this->swapSiteManager(new SiteCollection([
            $this->makeSite(['id' => 1, 'code' => 'primary']),
            $this->makeSite(['id' => 2, 'code' => 'secondary']),
        ]));

        $item = new PageLookupItem;
        $item->type = 'cms-page';
        $item->reference = 'no-such-page';
        $item->sites = true;

        $result = Page::resolveMenuItem($item, '/', Theme::load('test'));

        $this->assertNull($result['mtime']);
        $this->assertSame([], $result['sites']);
    }

    /**
     * swapSiteManager replaces the site manager facade with one that lists more than one site
     * and passes every other call to the real site manager.
     */
    protected function swapSiteManager(SiteCollection $sites): void
    {
        Site::swap(new class(Site::getFacadeRoot(), $sites) {
            public function __construct(protected $manager, protected SiteCollection $sites)
            {
            }

            public function hasMultiSite(): bool
            {
                return true;
            }

            public function listEnabled(): SiteCollection
            {
                return $this->sites;
            }

            public function __call($method, $parameters)
            {
                return $this->manager->$method(...$parameters);
            }
        });
    }

    /**
     * makeSite builds an unsaved site definition from attributes.
     */
    protected function makeSite(array $attributes): SiteDefinition
    {
        $site = new SiteDefinition;
        $site->attributes = $attributes;
        $site->syncOriginal();

        return $site;
    }
}
