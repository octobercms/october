<?php

use System\Classes\SiteManager;
use Backend\Models\UserPreference;

require_once __DIR__.'/../../../backend/tests/fixtures/models/BackendUserFixture.php';

/**
 * SiteEditPreferenceTest covers storing the edit site chosen in the site switcher.
 */
class SiteEditPreferenceTest extends PluginTestCase
{
    /**
     * @var bool useTransactions isolates each test with a database transaction
     */
    protected $useTransactions = true;

    /**
     * setUp signs in a user, since the edit site is stored as a user preference.
     */
    public function setUp(): void
    {
        parent::setUp();

        $user = (new BackendUserFixture)->asSuperUser();
        $user->id = 42;
        $this->actingAs($user);
    }

    /**
     * testStoreEditSitePreferenceKeepsSites ensures switching the edit site does not rebuild the site list
     */
    public function testStoreEditSitePreferenceKeepsSites()
    {
        $manager = SiteManager::instance();
        $sites = $manager->listSites();
        $this->setProtectedProperty($manager, 'editSiteCache', $sites->first());

        $manager->storeEditSitePreference($sites->first()->id);

        $this->assertSame($sites, $this->getProtectedProperty($manager, 'sites'));
        $this->assertNull($this->getProtectedProperty($manager, 'editSiteCache'));
        $this->assertEquals($sites->first()->id, UserPreference::forUser()->get('system::site.edit'));
    }
}
