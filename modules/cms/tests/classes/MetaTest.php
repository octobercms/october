<?php

use Cms\Classes\Meta;
use Cms\Classes\Theme;

class MetaTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        Config::set('cms.database_templates', false);
    }

    public function testLoadMeta()
    {
        $theme = Theme::load('test');
        $meta = Meta::load($theme, 'sample.yaml');

        $this->assertEquals('Sample', $meta->name);
        $this->assertEquals(['one', 'two'], $meta->items);
    }

    public function testEmptyFileLoadsWithoutData()
    {
        $theme = Theme::load('test');
        $meta = Meta::load($theme, 'empty.yaml');

        $this->assertNotNull($meta);
        $this->assertEquals('empty.yaml', $meta->fileName);
        $this->assertNull($meta->name);
    }

    public function testFileWithoutMappingLoadsWithoutData()
    {
        $theme = Theme::load('test');
        $meta = Meta::load($theme, 'scalar.yaml');

        $this->assertNotNull($meta);
        $this->assertEquals('scalar.yaml', $meta->fileName);
        $this->assertNull($meta->name);
    }

    public function testEmptyFileDoesNotBreakListing()
    {
        $theme = Theme::load('test');

        $fileNames = [];
        foreach (Meta::listInTheme($theme, true) as $meta) {
            $fileNames[] = $meta->fileName;
        }

        $this->assertContains('sample.yaml', $fileNames);
        $this->assertContains('empty.yaml', $fileNames);
    }
}
