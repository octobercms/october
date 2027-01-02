<?php

use System\Classes\ResizeImages;
use System\Classes\ResizeImageItem;

/**
 * ResizeImagesTest covers the external image host validation that
 * gates server-side fetches in getSourcePathForResize(). This is the
 * defense-in-depth SSRF guard: requests to non-http(s) schemes and to
 * loopback, private, link-local, and reserved IP ranges must be rejected
 * before file_get_contents() is called.
 */
class ResizeImagesTest extends TestCase
{
    protected ResizeImages $resizer;

    public function setUp(): void
    {
        parent::setUp();
        $this->resizer = new ResizeImages();
    }

    public function testHttpAndHttpsSchemesAreAccepted()
    {
        $this->assertTrue($this->callValidate('http://93.184.216.34/img.jpg'));
        $this->assertTrue($this->callValidate('https://93.184.216.34/img.jpg'));
    }

    public function testNonHttpSchemesAreRejected()
    {
        foreach (['file:///etc/passwd', 'ftp://example.com/img.jpg', 'gopher://1.2.3.4/img.jpg', 'data:image/jpeg;base64,xxx'] as $url) {
            $this->assertFalse(
                $this->callValidate($url),
                "Expected scheme in {$url} to be rejected"
            );
        }
    }

    public function testLoopbackAddressesAreRejected()
    {
        foreach (['http://127.0.0.1/img.jpg', 'http://127.0.0.1:8000/admin.jpg', 'http://[::1]/img.jpg'] as $url) {
            $this->assertFalse(
                $this->callValidate($url),
                "Expected loopback {$url} to be rejected"
            );
        }
    }

    public function testLinkLocalMetadataAddressIsRejected()
    {
        // AWS / GCP / Azure cloud metadata service
        $this->assertFalse($this->callValidate('http://169.254.169.254/latest/meta-data/img.jpg'));
    }

    public function testRfc1918PrivateRangesAreRejected()
    {
        foreach (['http://10.0.0.1/img.jpg', 'http://172.16.0.1/img.jpg', 'http://192.168.1.1/img.jpg'] as $url) {
            $this->assertFalse(
                $this->callValidate($url),
                "Expected private-range {$url} to be rejected"
            );
        }
    }

    public function testIpv6PrivateRangesAreRejected()
    {
        foreach (['http://[fc00::1]/img.jpg', 'http://[fe80::1]/img.jpg'] as $url) {
            $this->assertFalse(
                $this->callValidate($url),
                "Expected IPv6 private-range {$url} to be rejected"
            );
        }
    }

    public function testPublicIpsAreAccepted()
    {
        $this->assertTrue($this->callValidate('http://93.184.216.34/img.jpg'));
        $this->assertTrue($this->callValidate('http://[2606:2800:220:1:248:1893:25c8:1946]/img.jpg'));
    }

    public function testMalformedUrlIsRejected()
    {
        foreach (['', 'not-a-url', 'http://', '://nohost/img.jpg'] as $url) {
            $this->assertFalse(
                $this->callValidate($url),
                "Expected malformed {$url} to be rejected"
            );
        }
    }

    public function testFetchIsPinnedToTheValidatedAddress()
    {
        // The second answer is what a rebinding host would return to a later lookup
        $resizer = $this->makeResizerWithAnswers([['93.184.216.34'], ['127.0.0.1']]);
        $url = 'http://rebind.example.test:9999/secret.png?v=1';

        $addresses = self::callProtectedMethod($resizer, 'resolveExternalImageHost', [$url]);
        $this->assertSame(['93.184.216.34'], $addresses);

        [$requestUrl, $options] = self::callProtectedMethod($resizer, 'makeExternalImageRequest', [$url, $addresses[0]]);

        $this->assertSame('http://93.184.216.34:9999/secret.png?v=1', $requestUrl);
        $this->assertSame('Host: rebind.example.test:9999', $options['http']['header']);
        $this->assertSame(0, $options['http']['follow_location']);
        $this->assertSame(['rebind.example.test'], $resizer->lookups);
    }

    public function testPinnedHttpsRequestVerifiesTheOriginalHostName()
    {
        $resizer = $this->makeResizerWithAnswers([]);

        [$requestUrl, $options] = self::callProtectedMethod($resizer, 'makeExternalImageRequest', [
            'https://user:secret@cdn.example.test/img/photo.jpg',
            '2606:2800:220:1:248:1893:25c8:1946',
        ]);

        $this->assertSame('https://user:secret@[2606:2800:220:1:248:1893:25c8:1946]/img/photo.jpg', $requestUrl);
        $this->assertSame('Host: cdn.example.test', $options['http']['header']);
        $this->assertSame('cdn.example.test', $options['ssl']['peer_name']);
    }

    public function testLiteralAddressUrlIsFetchedUnchanged()
    {
        $resizer = $this->makeResizerWithAnswers([]);
        $url = 'https://93.184.216.34/img.jpg';

        $this->assertSame(['93.184.216.34'], self::callProtectedMethod($resizer, 'resolveExternalImageHost', [$url]));

        [$requestUrl, $options] = self::callProtectedMethod($resizer, 'makeExternalImageRequest', [$url, '93.184.216.34']);

        $this->assertSame($url, $requestUrl);
        $this->assertArrayNotHasKey('header', $options['http']);
        $this->assertSame([], $resizer->lookups);
    }

    public function testHostWithAnyPrivateAnswerIsRejected()
    {
        $resizer = $this->makeResizerWithAnswers([
            ['93.184.216.34', '10.0.0.5'],
            ['93.184.216.34', '::ffff:127.0.0.1'],
        ]);

        $this->assertSame([], self::callProtectedMethod($resizer, 'resolveExternalImageHost', ['http://mixed.example.test/img.jpg']));
        $this->assertFalse(self::callProtectedMethod($resizer, 'validateExternalImageHost', ['http://mixed.example.test/img.jpg']));
    }

    public function testUnresolvedHostIsRejected()
    {
        $resizer = $this->makeResizerWithAnswers([[]]);

        $this->assertSame([], self::callProtectedMethod($resizer, 'resolveExternalImageHost', ['http://missing.example.test/img.jpg']));
    }

    public function testResolvedAddressesAreOnePerFamilyWithIpv4First()
    {
        $resizer = $this->makeResizerWithAnswers([
            ['2606:2800:220:1:248:1893:25c8:1946', '93.184.216.34', '93.184.216.35', '2606:2800:220:1:248:1893:25c8:1947'],
        ]);

        $this->assertSame(
            ['93.184.216.34', '2606:2800:220:1:248:1893:25c8:1946'],
            self::callProtectedMethod($resizer, 'resolveExternalImageHost', ['https://dual.example.test/img.jpg'])
        );
    }

    public function testResetCacheInvalidatesForAllInstances()
    {
        $info = ['version' => 'abc-1', 'path' => '/tmp/source.jpg', 'extension' => 'jpg'];

        self::callProtectedMethod($this->resizer, 'putCache', ['abc', $info]);
        $this->assertEquals($info, self::callProtectedMethod($this->resizer, 'getCache', ['abc']));

        // Another instance sees the entry through the shared store
        $otherInstance = new ResizeImages();
        $this->assertEquals($info, self::callProtectedMethod($otherInstance, 'getCache', ['abc']));

        // Any instance resets the cache, the generation bump makes old
        // entries invisible everywhere, including this request
        ResizeImages::resetCache();

        $this->assertFalse(self::callProtectedMethod($this->resizer, 'getCache', ['abc']));
        $this->assertFalse(self::callProtectedMethod($otherInstance, 'getCache', ['abc']));

        // New entries store and read under the new generation
        self::callProtectedMethod($this->resizer, 'putCache', ['abc', $info]);
        $this->assertEquals($info, self::callProtectedMethod($otherInstance, 'getCache', ['abc']));
    }

    public function testResetCachePurgesLegacyIndex()
    {
        $legacyKey = 'resizer.' . md5('legacy-item');
        Cache::forever($legacyKey, base64_encode(json_encode(['version' => 'x'])));
        Cache::forever('resizer.index', base64_encode(json_encode([$legacyKey])));

        ResizeImages::resetCache();

        $this->assertNull(Cache::get($legacyKey));
        $this->assertNull(Cache::get('resizer.index'));
    }

    /**
     * makeResizerWithAnswers returns a resizer whose DNS lookups return the given answers in order
     */
    protected function makeResizerWithAnswers(array $answers): ResizeImages
    {
        $resizer = new class extends ResizeImages {
            public array $answers = [];
            public array $lookups = [];

            protected function lookupExternalImageHost(string $host): array
            {
                $this->lookups[] = $host;

                return array_shift($this->answers) ?? [];
            }
        };

        $resizer->answers = $answers;

        return $resizer;
    }

    /**
     * testGetContentsResizesOnlyMissingOrStaleFiles checks getContents skips resizing when the resized file is up to date.
     */
    public function testGetContentsResizesOnlyMissingOrStaleFiles()
    {
        Storage::fake('resources');

        $resizer = new class extends ResizeImages {
            public $processed = 0;

            protected function processImage($cacheKey): void
            {
                $this->processed++;
            }
        };

        $sourcePath = sys_get_temp_dir() . '/' . uniqid('resize') . '.jpg';
        file_put_contents($sourcePath, 'source');

        try {
            $imageItem = (new ResizeImageItem)->fromObject($sourcePath);
            $imageItem->toOptions([]);
            $imageItem->toDimensions(100, 100);
            $cacheKey = $imageItem->getCacheKey();
            self::callProtectedMethod($resizer, 'putCache', [$cacheKey, $imageItem->getCacheInfo()]);

            $resizedPath = $resizer->getStoragePath($imageItem);
            Storage::disk('resources')->put($resizedPath, 'resized');

            touch($sourcePath, time() - 100);
            touch(Storage::disk('resources')->path($resizedPath), time());
            clearstatcache();
            $resizer->getContents($cacheKey);
            $this->assertSame(0, $resizer->processed);

            touch($sourcePath, time() + 100);
            clearstatcache();
            $resizer->getContents($cacheKey);
            $this->assertSame(1, $resizer->processed);

            Storage::disk('resources')->delete($resizedPath);
            $resizer->getContents($cacheKey);
            $this->assertSame(2, $resizer->processed);
        }
        finally {
            @unlink($sourcePath);
        }
    }

    /**
     * callValidate invokes the protected validateExternalImageHost method.
     */
    protected function callValidate(string $url): bool
    {
        return self::callProtectedMethod($this->resizer, 'validateExternalImageHost', [$url]);
    }
}
