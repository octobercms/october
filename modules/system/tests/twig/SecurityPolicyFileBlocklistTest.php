<?php

use System\Models\File;
use System\Twig\SecurityPolicy;
use System\Twig\SecurityPolicyLegacy;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Twig\Sandbox\SecurityNotAllowedMethodError;

/**
 * SecurityPolicyFileBlocklistTest verifies a template cannot point a file attachment at a path of its choosing.
 */
class SecurityPolicyFileBlocklistTest extends TestCase
{
    /** @return array<int, string> */
    public function fileFactoryMethods(): array
    {
        return ['fromPost', 'fromFile', 'fromData', 'fromUrl', 'getDisk'];
    }

    public function testFileFactoriesBlocked()
    {
        $this->assertMethodsBlocked(new SecurityPolicy, new File, $this->fileFactoryMethods());
    }

    public function testFileFactoriesBlockedOnLegacyPolicy()
    {
        $this->assertMethodsBlocked(new SecurityPolicyLegacy, new File, $this->fileFactoryMethods());
    }

    public function testRawAttributeHydrationBlocked()
    {
        $policy = new SecurityPolicy;
        $builder = (new ReflectionClass(EloquentBuilder::class))->newInstanceWithoutConstructor();

        $this->assertMethodsBlocked($policy, new File, ['newFromBuilder', 'hydrate']);
        $this->assertMethodsBlocked($policy, $builder, ['hydrate']);
    }

    public function testFileReadMethodsStillAllowed()
    {
        $policy = new SecurityPolicy;
        $file = new File;

        foreach (['getPath', 'getThumb', 'getContents', 'getLastModified', 'getExtension'] as $method) {
            $policy->checkMethodAllowed($file, $method);
        }

        $this->assertTrue(true);
    }

    protected function assertMethodsBlocked($policy, $object, array $methods): void
    {
        foreach ($methods as $method) {
            try {
                $policy->checkMethodAllowed($object, $method);
                $this->fail("Expected {$method}() to be blocked on ".get_class($object));
            }
            catch (SecurityNotAllowedMethodError $e) {
                $this->assertStringContainsString($method, $e->getMessage());
            }
        }
    }
}
