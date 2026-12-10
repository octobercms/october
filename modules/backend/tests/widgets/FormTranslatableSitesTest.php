<?php

use Backend\Widgets\Form;
use Backend\Classes\Controller;
use System\Models\SiteGroup;
use System\Models\SiteDefinition;
use October\Rain\Database\Model;

/**
 * FormTranslatableSitesMultisiteModel is a multisite model without propagation.
 */
class FormTranslatableSitesMultisiteModel extends Model
{
    use \October\Rain\Database\Traits\Multisite;

    public $table = 'form_translatable_sites_multisites';

    protected $propagatable = [];

    protected $propagatableSync = false;
}

/**
 * FormTranslatableSitesSyncAllModel is a multisite model that syncs to all sites.
 */
class FormTranslatableSitesSyncAllModel extends FormTranslatableSitesMultisiteModel
{
    protected $propagatableSync = ['sync' => 'all'];
}

/**
 * FormTranslatableSitesTranslatableModel is a translatable model shared by all sites.
 */
class FormTranslatableSitesTranslatableModel extends Model
{
    use \October\Rain\Database\Traits\Translatable;

    public $table = 'form_translatable_sites_translatables';

    public $translatable = ['name'];
}

/**
 * FormTranslatableSitesTest covers which sites the translate field picker lists.
 */
class FormTranslatableSitesTest extends PluginTestCase
{
    /**
     * @var array sites keyed by code, in two groups with the same locales
     */
    protected $sites = [];

    public function setUp(): void
    {
        parent::setUp();

        Schema::create('form_translatable_sites_multisites', function ($table) {
            $table->increments('id');
            $table->integer('site_id')->nullable();
            $table->integer('site_root_id')->nullable();
            $table->string('name')->nullable();
            $table->timestamps();
        });

        Schema::create('form_translatable_sites_translatables', function ($table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->timestamps();
        });

        $helder = $this->makeGroup('helder');
        $alternative = $this->makeGroup('alternative');

        $this->sites = [
            'helder-nl' => $this->makeSite('helder-nl', 'nl', $helder),
            'helder-en' => $this->makeSite('helder-en', 'en', $helder),
            'alternative-nl' => $this->makeSite('alternative-nl', 'nl', $alternative),
            'alternative-en' => $this->makeSite('alternative-en', 'en', $alternative),
            'alternative-fr' => $this->makeSite('alternative-fr', 'fr', $alternative),
        ];

        Site::resetCache();
        Site::setEditSiteId($this->sites['helder-nl']->id);
    }

    public function tearDown(): void
    {
        Schema::dropIfExists('form_translatable_sites_multisites');
        Schema::dropIfExists('form_translatable_sites_translatables');
        Site::resetCache();

        parent::tearDown();
    }

    /**
     * testMultisiteListsLinkedSitesInEditGroup confirms linked records in another group are not offered
     */
    public function testMultisiteListsLinkedSitesInEditGroup()
    {
        $model = $this->makeMultisiteModel(FormTranslatableSitesMultisiteModel::class);
        $this->linkToSites($model, ['helder-en', 'alternative-nl', 'alternative-en']);

        $this->assertSame(['helder-en'], $this->getPickerSiteCodes($model));
    }

    /**
     * testMultisiteListsOnlySitesWithLinkedRecords confirms sites in the edit group without a record are not offered
     */
    public function testMultisiteListsOnlySitesWithLinkedRecords()
    {
        $model = $this->makeMultisiteModel(FormTranslatableSitesMultisiteModel::class);
        $this->linkToSites($model, ['alternative-en']);

        $this->assertSame([], $this->getPickerSiteCodes($model));
    }

    /**
     * testMultisiteSyncAllListsLinkedSitesInEveryGroup confirms records synced to all sites offer every group
     */
    public function testMultisiteSyncAllListsLinkedSitesInEveryGroup()
    {
        $model = $this->makeMultisiteModel(FormTranslatableSitesSyncAllModel::class);

        $codes = $this->getPickerSiteCodes($model);

        $this->assertContains('helder-en', $codes);
        $this->assertContains('alternative-nl', $codes);
        $this->assertContains('alternative-en', $codes);
        $this->assertContains('alternative-fr', $codes);
        $this->assertNotContains('helder-nl', $codes);
    }

    /**
     * testTranslatableListsEachLocaleOnce confirms sites sharing a locale are offered once, from the edit group
     */
    public function testTranslatableListsEachLocaleOnce()
    {
        $model = new FormTranslatableSitesTranslatableModel;
        $model->name = 'Product';
        $model->save();

        $sites = $this->makeForm($model)->getTranslatableSites($model);

        $this->assertSame(
            $sites->pluck('hard_locale')->unique()->values()->all(),
            $sites->pluck('hard_locale')->values()->all()
        );
        $this->assertNotContains('nl', $sites->pluck('hard_locale')->all());
        $this->assertSame('helder-en', $sites->firstWhere('hard_locale', 'en')->code);
        $this->assertSame('alternative-fr', $sites->firstWhere('hard_locale', 'fr')->code);
    }

    /**
     * makeGroup creates a site group
     */
    protected function makeGroup(string $code): SiteGroup
    {
        $group = new SiteGroup;
        $group->name = $code;
        $group->code = $code;
        $group->save();

        return $group;
    }

    /**
     * makeSite creates a site that can be edited in the backend
     */
    protected function makeSite(string $code, string $locale, SiteGroup $group): SiteDefinition
    {
        $site = new SiteDefinition;
        $site->name = $code;
        $site->code = $code;
        $site->locale = $locale;
        $site->group_id = $group->id;
        $site->is_enabled = true;
        $site->is_enabled_edit = true;
        $site->save();

        return $site;
    }

    /**
     * makeMultisiteModel creates a record in the edit site
     */
    protected function makeMultisiteModel(string $className)
    {
        return Site::withContext($this->sites['helder-nl']->id, function () use ($className) {
            $model = new $className;
            $model->name = 'Location';
            $model->save(['propagate' => true]);

            return $model;
        });
    }

    /**
     * linkToSites creates linked records for the given site codes
     */
    protected function linkToSites($model, array $codes): void
    {
        foreach ($codes as $code) {
            $siteId = $this->sites[$code]->id;
            Site::withContext($siteId, fn() => $model->findOrCreateForSite($siteId));
        }
    }

    /**
     * getPickerSiteCodes returns the site codes offered by the translate field picker
     */
    protected function getPickerSiteCodes($model): array
    {
        return $this->makeForm($model)->getTranslatableSites($model)->pluck('code')->all();
    }

    /**
     * makeForm builds a form with a translatable name field
     */
    protected function makeForm($model): Form
    {
        return new Form(new Controller, [
            'model' => $model,
            'arrayName' => 'Model',
            'fields' => [
                'name' => ['type' => 'text', 'translatable' => true]
            ]
        ]);
    }
}
