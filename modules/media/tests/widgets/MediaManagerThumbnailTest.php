<?php

use Media\Widgets\MediaManager;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../../../backend/tests/fixtures/models/BackendUserFixture.php';

/**
 * MediaManagerThumbnailTest covers thumbnail sizes, batch limits, and path validation and escaping.
 */
class MediaManagerThumbnailTest extends PluginTestCase
{
    /**
     * setUp signs in a super user and points the media library at a fake disk with a real image.
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->actingAs((new BackendUserFixture)->asSuperUser());

        Storage::fake('media');
        App::forgetInstance('media.library');

        $image = imagecreatetruecolor(400, 300);
        ob_start();
        imagejpeg($image);
        Storage::disk('media')->put('photo.jpg', ob_get_clean());
    }

    /**
     * tearDown clears postback data between tests.
     */
    public function tearDown(): void
    {
        request()->request->replace();

        parent::tearDown();
    }

    /**
     * testGenerateThumbnailAcceptsRenderedSizes ensures the sizes the view modes render are generated.
     * @dataProvider renderedSizesProvider
     */
    public function testGenerateThumbnailAcceptsRenderedSizes($width, $height)
    {
        $result = $this->generateThumbnail($width, $height, 1700000000);

        $this->assertEquals('thumb-1', $result['id']);
        $this->assertStringNotContainsString('thumbnail-error-message', $result['markup']);
    }

    /**
     * renderedSizesProvider supplies the list and grid sizes, as integers and as posted strings.
     */
    public function renderedSizesProvider(): array
    {
        return [
            'list' => [75, 75],
            'grid' => [165, 165],
            'grid as strings' => ['165', '165'],
        ];
    }

    /**
     * testGenerateThumbnailRejectsOtherSizes ensures any other size or an invalid lastModified produces an error thumbnail.
     * @dataProvider otherSizesProvider
     */
    public function testGenerateThumbnailRejectsOtherSizes($width, $height, $lastModified)
    {
        $result = $this->generateThumbnail($width, $height, $lastModified);

        $this->assertEquals('thumb-1', $result['id']);
        $this->assertStringContainsString('thumbnail-error-message', $result['markup']);
    }

    /**
     * otherSizesProvider supplies sizes the view modes never render, and an invalid lastModified.
     */
    public function otherSizesProvider(): array
    {
        return [
            'huge' => [20000, 299, 1700000000],
            'near grid' => [166, 165, 1700000000],
            'mixed' => [165, 75, 1700000000],
            'zero' => [0, 0, 1700000000],
            'float string' => ['165.0', '165', 1700000000],
            'boolean' => [true, true, 1700000000],
            'array' => [['165'], 165, 1700000000],
            'missing' => [null, null, 1700000000],
            'invalid lastModified' => [165, 165, 'abc'],
        ];
    }

    /**
     * testSidebarThumbnailKeepsItsOwnSize ensures the sidebar thumbnail, which sets its own size, still generates.
     */
    public function testSidebarThumbnailKeepsItsOwnSize()
    {
        request()->setMethod('POST');
        request()->request->replace(['path' => '/photo.jpg', 'lastModified' => 1700000000]);

        $result = $this->makeWidget()->onGetSidebarThumbnail();

        $this->assertStringNotContainsString('thumbnail-error-message', $result['markup']);
    }

    /**
     * testGenerateThumbnailRejectsNonStringPath ensures a non-string path produces an error thumbnail.
     */
    public function testGenerateThumbnailRejectsNonStringPath()
    {
        $result = self::callProtectedMethod($this->makeWidget(), 'generateThumbnail', [[
            'id' => 'thumb-1',
            'path' => ['nested'],
        ]]);

        $this->assertStringContainsString('thumbnail-error-message', $result['markup']);
    }

    /**
     * testGenerateThumbnailRejectsInvalidVectorPath ensures a vector path that fails path validation produces an error thumbnail.
     */
    public function testGenerateThumbnailRejectsInvalidVectorPath()
    {
        $result = self::callProtectedMethod($this->makeWidget(), 'generateThumbnail', [[
            'id' => 'thumb-1',
            'path' => '/icons/logo".svg',
        ]]);

        $this->assertStringContainsString('thumbnail-error-message', $result['markup']);
        $this->assertStringNotContainsString('logo"', $result['markup']);
    }

    /**
     * testGenerateThumbnailEncodesVectorUrlSegments ensures vector URLs encode spaces, # and % in the path.
     */
    public function testGenerateThumbnailEncodesVectorUrlSegments()
    {
        $result = self::callProtectedMethod($this->makeWidget(), 'generateThumbnail', [[
            'id' => 'thumb-1',
            'path' => '/icons/logo #1 100%.svg',
        ]]);

        $this->assertStringContainsString('logo%20%231%20100%25.svg', $result['markup']);
        $this->assertStringNotContainsString('thumbnail-error-message', $result['markup']);
    }

    /**
     * testThumbnailImagePartialEscapesUrl ensures the thumbnail partial escapes its image URL.
     */
    public function testThumbnailImagePartialEscapesUrl()
    {
        $markup = $this->makeWidget()->makePartial('thumbnail-image', [
            'isError' => false,
            'imageUrl' => 'https://example.com/a.svg" data-x="1',
        ]);

        $this->assertStringContainsString('a.svg&quot; data-x=&quot;1', $markup);
    }

    /**
     * testOnGenerateThumbnailsCapsBatchAndSkipsInvalidEntries ensures a batch is cut at ten items and empty results are left out.
     */
    public function testOnGenerateThumbnailsCapsBatchAndSkipsInvalidEntries()
    {
        $batch = ['not-an-array', ['path' => '/icons/no-id.svg']];
        for ($i = 1; $i <= 12; $i++) {
            $batch[] = ['id' => 'svg-'.$i, 'path' => '/icons/logo-'.$i.'.svg'];
        }

        request()->setMethod('POST');
        request()->request->replace(['batch' => $batch]);

        $response = $this->makeWidget()->onGenerateThumbnails();

        $this->assertCount(8, $response['generatedThumbnails']);

        foreach ($response['generatedThumbnails'] as $entry) {
            $this->assertArrayHasKey('id', $entry);
            $this->assertArrayHasKey('markup', $entry);
        }
    }

    /**
     * generateThumbnail requests a thumbnail of the fixture image at the given size.
     */
    protected function generateThumbnail($width, $height, $lastModified)
    {
        return self::callProtectedMethod($this->makeWidget(), 'generateThumbnail', [[
            'id' => 'thumb-1',
            'path' => '/photo.jpg',
            'width' => $width,
            'height' => $height,
            'lastModified' => $lastModified,
        ]]);
    }

    /**
     * makeWidget returns a new media manager widget.
     */
    protected function makeWidget(): MediaManager
    {
        return new MediaManager(new \Backend\Classes\Controller, 'ocmediamanager');
    }
}
