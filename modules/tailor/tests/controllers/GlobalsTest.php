<?php

use System\Models\SiteDefinition;
use Tailor\Models\GlobalRecord;
use Tailor\Controllers\Globals;
use Tailor\Classes\BlueprintIndexer;

require_once __DIR__.'/../../../backend/tests/fixtures/models/BackendUserFixture.php';

class GlobalsTest extends PluginTestCase
{
    /**
     * @var bool autoMigrateTailor migrates the tailor blueprints once for the reused database
     */
    protected $autoMigrateTailor = true;

    /**
     * @var bool useTransactions isolates each test with a database transaction
     */
    protected $useTransactions = true;

    public function tearDown(): void
    {
        Site::resetCache();

        parent::tearDown();
    }

    /**
     * testFallbackSkipsRecordFromRestrictedSite ensures a new site record is not seeded from a site the user's role cannot access.
     */
    public function testFallbackSkipsRecordFromRestrictedSite()
    {
        $restrictedSite = $this->makeSite('restricted', ['is_role_restricted' => true, 'allow_roles' => []]);
        $this->makeGlobalRecord($restrictedSite, 'Restricted Note');

        $record = $this->makeGlobalController()->formFindModelObject(null);

        $this->assertNotEquals($restrictedSite->id, $record->site_id);
        $this->assertNull($record->site_note);
    }

    /**
     * testFallbackUsesRecordFromAccessibleSite ensures a new site record is still seeded from a site the user can access.
     */
    public function testFallbackUsesRecordFromAccessibleSite()
    {
        $restrictedSite = $this->makeSite('restricted', ['is_role_restricted' => true, 'allow_roles' => []]);
        $this->makeGlobalRecord($restrictedSite, 'Restricted Note');

        $openSite = $this->makeSite('open');
        $this->makeGlobalRecord($openSite, 'Open Note');

        $record = $this->makeGlobalController()->formFindModelObject(null);

        $this->assertEquals($openSite->id, $record->site_id);
        $this->assertEquals('Open Note', $record->site_note);
    }

    /**
     * testFallbackUsesRestrictedSiteForSuperUser ensures users with access to the restricted site keep the fallback.
     */
    public function testFallbackUsesRestrictedSiteForSuperUser()
    {
        $restrictedSite = $this->makeSite('restricted', ['is_role_restricted' => true, 'allow_roles' => []]);
        $this->makeGlobalRecord($restrictedSite, 'Restricted Note');

        $record = $this->makeGlobalController(true)->formFindModelObject(null);

        $this->assertEquals($restrictedSite->id, $record->site_id);
        $this->assertEquals('Restricted Note', $record->site_note);
    }

    /**
     * makeGlobalController returns a controller for the multisite global acting as a user with its permission.
     */
    protected function makeGlobalController(bool $isSuperUser = false): Globals
    {
        $global = BlueprintIndexer::instance()->findGlobalByHandle('UnitTest\SiteSettings');

        $user = (new BackendUserFixture)->withPermission([$global->getPermissionCodeName() => 1]);
        $this->actingAs($isSuperUser ? $user->asSuperUser() : $user);

        $controller = new Globals;
        self::setProtectedProperty($controller, 'activeSource', $global);

        return $controller;
    }

    /**
     * makeGlobalRecord saves the global record of a site with a known note.
     */
    protected function makeGlobalRecord(SiteDefinition $site, string $note): GlobalRecord
    {
        return Site::withContext($site->id, function () use ($note) {
            $record = GlobalRecord::findForGlobal('UnitTest\SiteSettings');
            $record->site_note = $note;
            $record->save();

            return $record;
        });
    }

    /**
     * makeSite creates an extra site with a code and attributes.
     */
    protected function makeSite(string $code, array $attributes = []): SiteDefinition
    {
        $site = new SiteDefinition;
        $site->name = 'Site ' . $code;
        $site->code = 'site-' . $code;
        $site->locale = 'en';
        $site->is_enabled = true;
        $site->is_enabled_edit = true;

        foreach ($attributes as $key => $value) {
            $site->$key = $value;
        }

        $site->save();

        Site::resetCache();

        return $site;
    }
}
