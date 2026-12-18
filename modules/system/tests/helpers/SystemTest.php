<?php

use System\Helpers\System;

class SystemTest extends TestCase
{
    public function testComposerToOctoberCode()
    {
        $helper = new System;

        $code = $helper->composerToOctoberCode('acme.blog');
        $this->assertEquals('acme.blog', $code);

        $code = $helper->composerToOctoberCode('rainlab/mailchimp-plugin');
        $this->assertEquals('rainlab.mailchimp', $code);

        $code = $helper->composerToOctoberCode('rainlab/mailchimp-plugin-9999999');
        $this->assertEquals('rainlab.mailchimp', $code);

        $code = $helper->composerToOctoberCode('rainlab/oc-vanilla-theme');
        $this->assertEquals('rainlab.vanilla', $code);

        // Only an oc- prefix comes off, names that start with o or c keep them
        $code = $helper->composerToOctoberCode('responsiv/currency-plugin');
        $this->assertEquals('responsiv.currency', $code);

        $code = $helper->composerToOctoberCode('acme/cool-theme');
        $this->assertEquals('acme.cool', $code);
    }

    public function testListModulesMemoizesManifestHit()
    {
        Manifest::put(System::MANIFEST_MODULES, ['System', 'Cms']);

        $helper = new System;

        $this->assertSame(['System', 'Cms'], $helper->listModules());
        $this->assertSame(['System', 'Cms'], self::getProtectedProperty($helper, 'listModulesCache'));

        // Later calls no longer consult the manifest
        Manifest::forget(System::MANIFEST_MODULES);
        $this->assertSame(['System', 'Cms'], $helper->listModules());
    }
}
