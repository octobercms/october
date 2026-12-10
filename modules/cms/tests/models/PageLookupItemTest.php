<?php

use Cms\Models\PageLookupItem;

/**
 * PageLookupItemTest covers how page lookup type information is cached.
 */
class PageLookupItemTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        PageLookupItem::clearInternalCache();
    }

    public function tearDown(): void
    {
        PageLookupItem::clearInternalCache();

        parent::tearDown();
    }

    public function testClearInternalCacheFetchesTypeInfoAgain()
    {
        $calls = 0;
        Event::listen('cms.pageLookup.getTypeInfo', function ($type) use (&$calls) {
            if ($type === 'test-type') {
                $calls++;
                return ['references' => ['one' => 'One']];
            }
        });

        $item = new PageLookupItem;
        $this->assertEquals(['references' => ['one' => 'One']], $item->getTypeInfo('test-type'));
        $item->getTypeInfo('test-type');
        $this->assertEquals(1, $calls);

        PageLookupItem::clearInternalCache();

        $item->getTypeInfo('test-type');
        $this->assertEquals(2, $calls);
    }
}
