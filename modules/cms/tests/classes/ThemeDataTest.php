<?php

use Cms\Classes\Theme;
use Cms\Models\ThemeData;
use Illuminate\Support\Facades\Schema;
use October\Rain\Database\Schema\Blueprint;

class ThemeDataTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        Config::set('cms.active_theme', 'test');
        Event::forget('cms.theme.getActiveTheme');
        Theme::resetCache();
        Cache::flush();
        ThemeData::flushEventListeners();

        $this->resetThemeDataInstances();
        $this->createThemeDataTable();
        $this->createTranslateAttributesTable();
    }

    public function tearDown(): void
    {
        $this->resetThemeDataInstances();
        Schema::dropIfExists('cms_theme_data');
        Schema::dropIfExists('system_translate_attributes');

        parent::tearDown();
    }

    /**
     * testAutoJsonable
     */
    public function testAutoJsonable()
    {
        $theme = Theme::load('test')->getCustomData();

        $this->assertTrue($theme->isJsonable('nestedform'));
        $this->assertTrue($theme->isJsonable('breakdown'));
        $this->assertTrue($theme->isJsonable('nested'));
    }

    public function testForThemeStoresRowAttributes()
    {
        $themeData = ThemeData::forTheme(Theme::load('test'));
        $cached = Cache::get(ThemeData::getCacheKey('test'));

        $this->assertIsArray($cached);
        $this->assertSame($themeData->id, $cached['id']);
        $this->assertSame('test', $cached['theme']);
        $this->assertIsArray($cached['data']);
        $this->assertArrayHasKey('created_at', $cached);
        $this->assertArrayHasKey('updated_at', $cached);
    }

    public function testForThemeRehydratesFromCache()
    {
        $theme = Theme::load('test');
        $themeData = ThemeData::forTheme($theme);
        $themeData->position = 'top';
        $themeData->save();

        $this->resetThemeDataInstances();
        $warmed = ThemeData::forTheme($theme);
        $this->assertEquals('top', $warmed->position);
        $this->assertTrue($warmed->isJsonable('nestedform'));

        ThemeData::where('theme', 'test')->update([
            'data' => json_encode(['position' => 'left'])
        ]);

        $this->resetThemeDataInstances();
        $fromCache = ThemeData::forTheme($theme);

        $this->assertEquals('top', $fromCache->position);
        $this->assertTrue($fromCache->exists);
        $this->assertEquals($warmed->id, $fromCache->id);
    }

    public function testForThemeReusesInstanceRehydratedFromCache()
    {
        $theme = Theme::load('test');
        $themeData = ThemeData::forTheme($theme);
        $themeData->position = 'top';
        $themeData->save();

        $this->resetThemeDataInstances();
        ThemeData::forTheme($theme);
        $this->assertIsArray(Cache::get(ThemeData::getCacheKey('test')));

        $this->resetThemeDataInstances();
        $fromCache = ThemeData::forTheme($theme);

        $this->assertSame($fromCache, ThemeData::forTheme($theme));
    }

    public function testSaveBustsThemeDataCache()
    {
        $theme = Theme::load('test');
        $themeData = ThemeData::forTheme($theme);
        $themeData->position = 'top';
        $themeData->save();

        $this->resetThemeDataInstances();
        ThemeData::forTheme($theme);
        $this->assertNotNull(Cache::get(ThemeData::getCacheKey('test')));

        $themeData->position = 'left';
        $themeData->save();

        $this->assertNull(Cache::get(ThemeData::getCacheKey('test')));

        $this->resetThemeDataInstances();
        $reloaded = ThemeData::forTheme($theme);
        $this->assertEquals('left', $reloaded->position);
    }

    public function testDeleteBustsThemeDataCache()
    {
        $theme = Theme::load('test');
        $themeData = ThemeData::forTheme($theme);
        $themeData->position = 'top';
        $themeData->save();

        $this->resetThemeDataInstances();
        ThemeData::forTheme($theme);
        $this->assertNotNull(Cache::get(ThemeData::getCacheKey('test')));

        $themeData->delete();

        $this->assertNull(Cache::get(ThemeData::getCacheKey('test')));
    }

    public function testSaveRefreshesThemeDataInstance()
    {
        $theme = Theme::load('test');
        $themeData = ThemeData::forTheme($theme);
        $themeData->position = 'top';
        $themeData->save();

        // Save a separately fetched record, as the theme options form does
        $record = ThemeData::where('theme', 'test')->first();
        $record->position = 'left';
        $record->save();

        $this->assertEquals('left', ThemeData::forTheme($theme)->position);
    }

    public function testDeleteForgetsThemeDataInstance()
    {
        $theme = Theme::load('test');
        $themeData = ThemeData::forTheme($theme);
        $themeData->position = 'top';
        $themeData->save();

        $themeData->delete();

        $fresh = ThemeData::forTheme($theme);
        $this->assertNotSame($themeData, $fresh);
        $this->assertTrue($fresh->exists);
    }

    public function testClearInternalCacheForgetsInstances()
    {
        $theme = Theme::load('test');
        $themeData = ThemeData::forTheme($theme);

        ThemeData::clearInternalCache();

        $this->assertNotSame($themeData, ThemeData::forTheme($theme));
    }

    public function testLegacyCachedModelIsIgnored()
    {
        $theme = Theme::load('test');
        $themeData = ThemeData::forTheme($theme);
        $themeData->position = 'top';
        $themeData->save();

        $this->resetThemeDataInstances();
        Cache::put(ThemeData::getCacheKey('test'), $themeData, now()->addMinutes(1440));

        $fromDatabase = ThemeData::forTheme($theme);

        $this->assertInstanceOf(ThemeData::class, $fromDatabase);
        $this->assertEquals('top', $fromDatabase->position);
        $this->assertIsArray(Cache::get(ThemeData::getCacheKey('test')));
    }

    protected function resetThemeDataInstances(): void
    {
        self::setProtectedProperty(new ThemeData, 'instances', []);
    }

    protected function createThemeDataTable(): void
    {
        Schema::dropIfExists('cms_theme_data');

        Schema::create('cms_theme_data', function (Blueprint $table) {
            $table->increments('id');
            $table->string('theme')->nullable()->index();
            $table->mediumText('data')->nullable();
            $table->timestamps();
        });
    }

    protected function createTranslateAttributesTable(): void
    {
        Schema::dropIfExists('system_translate_attributes');

        Schema::create('system_translate_attributes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('model_type', 512);
            $table->integer('model_id');
            $table->string('locale', 16);
            $table->string('attribute', 128);
            $table->mediumText('value')->nullable();
        });
    }
}
