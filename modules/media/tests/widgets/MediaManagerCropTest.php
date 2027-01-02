<?php

use Media\Classes\MediaLibrary;
use Media\Widgets\MediaManager;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../../../backend/tests/fixtures/models/BackendUserFixture.php';

/**
 * MediaManagerCropTest covers the file types the image crop tool opens and saves.
 */
class MediaManagerCropTest extends PluginTestCase
{
    /**
     * @var array cropSessionKeys opened by a test, removed again in tearDown.
     */
    protected $cropSessionKeys = [];

    /**
     * setUp signs in a super user and points the media library at a fake disk.
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->actingAs((new BackendUserFixture)->asSuperUser());

        Storage::fake('media');
        App::forgetInstance('media.library');
    }

    /**
     * tearDown ends the crop sessions and clears the postback data between tests.
     */
    public function tearDown(): void
    {
        foreach ($this->cropSessionKeys as $cropSessionKey) {
            request()->request->replace(['cropSessionKey' => $cropSessionKey]);
            $this->makeWidget()->onEndCroppingSession();
        }

        request()->request->replace();

        parent::tearDown();
    }

    /**
     * testCropSavesImageInItsOwnType ensures a cropped image is stored with the extension of the image it was cut from.
     */
    public function testCropSavesImageInItsOwnType()
    {
        Storage::disk('media')->put('photo.jpg', $this->makeJpeg(20, 20));
        $cropSessionKey = $this->openCropSession('/photo.jpg');

        $result = $this->cropImage($cropSessionKey, '/photo.jpg', ['x' => 2, 'y' => 2, 'w' => 8, 'h' => 6]);

        $size = getimagesizefromstring(Storage::disk('media')->get($result['path']));

        $this->assertStringEndsWith('.jpg', $result['path']);
        $this->assertEquals([8, 6, IMAGETYPE_JPEG], array_slice($size, 0, 3));
    }

    /**
     * testCropRefreshesFolderListing ensures a folder listing read before a crop shows the cropped image afterwards.
     */
    public function testCropRefreshesFolderListing()
    {
        Storage::disk('media')->put('photo.jpg', $this->makeJpeg(20, 20));
        $this->assertEquals([], $this->listFolderFiles('/cropped-images'));
        $cropSessionKey = $this->openCropSession('/photo.jpg');

        $result = $this->cropImage($cropSessionKey, '/photo.jpg', ['x' => 2, 'y' => 2, 'w' => 8, 'h' => 6]);

        $this->assertEquals([basename($result['path'])], $this->listFolderFiles('/cropped-images'));
    }

    /**
     * testCropCannotSaveUnderAnotherFileType ensures the saved file cannot take an extension other than the staged image's.
     */
    public function testCropCannotSaveUnderAnotherFileType()
    {
        // The size lines let markup pass as an image so the crop session opens
        $markup = "<svg xmlns=\"http://www.w3.org/2000/svg\"><script>alert(1)</script><!--\n#define x_width 16\n#define x_height 16\n--></svg>";
        Storage::disk('media')->put('photo.jpg', $markup);
        $cropSessionKey = $this->openCropSession('/photo.jpg');

        try {
            $this->cropImage($cropSessionKey, '/photo.svg', ['x' => 0, 'y' => 0, 'w' => 0, 'h' => 0]);
            $this->fail('Expected ApplicationException was not thrown');
        }
        catch (ApplicationException) {
        }

        try {
            $this->cropImage($cropSessionKey, '/photo.png', ['x' => 0, 'y' => 0, 'w' => 0, 'h' => 0]);
            $this->fail('Expected ApplicationException was not thrown');
        }
        catch (ApplicationException) {
        }

        $this->assertEquals([], Storage::disk('media')->allFiles('cropped-images'));
    }

    /**
     * testCropPopupRejectsVectorImage ensures the crop tool does not open for an SVG file.
     */
    public function testCropPopupRejectsVectorImage()
    {
        Storage::disk('media')->put('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><circle r="4"/></svg>');

        $this->expectException(ApplicationException::class);

        $this->openCropSession('/logo.svg');
    }

    /**
     * testCropPopupRejectsOtherFiles ensures the crop tool does not open for a file that is not an image.
     */
    public function testCropPopupRejectsOtherFiles()
    {
        Storage::disk('media')->put('notes.txt', 'notes');

        $this->expectException(ApplicationException::class);

        $this->openCropSession('/notes.txt');
    }

    /**
     * openCropSession opens the crop popup for a library file and returns its session key.
     */
    protected function openCropSession(string $path): string
    {
        request()->setMethod('POST');
        request()->request->replace(['path' => $path]);

        $widget = $this->makeWidget();
        $widget->onLoadImageCropPopup();

        return $this->cropSessionKeys[] = $widget->vars['cropSessionKey'];
    }

    /**
     * cropImage posts a crop of the staged original, saved under the name of the given library path.
     */
    protected function cropImage(string $cropSessionKey, string $path, array $selection): array
    {
        request()->request->replace([
            'img' => 'original.jpg',
            'path' => $path,
            'cropSessionKey' => $cropSessionKey,
            'selection' => $selection,
            'selectionMode' => MediaManager::SELECTION_MODE_NORMAL,
            'selectionWidth' => '',
            'selectionHeight' => ''
        ]);

        return $this->makeWidget()->onCropImage();
    }

    /**
     * makeJpeg returns the contents of a blank JPEG image.
     */
    protected function makeJpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);

        ob_start();
        imagejpeg($image);

        return ob_get_clean();
    }

    /**
     * listFolderFiles returns the names of the files the media library lists for a folder.
     */
    protected function listFolderFiles(string $folder): array
    {
        return array_map(fn ($item) => basename($item->path), MediaLibrary::instance()->listFolderContents($folder));
    }

    /**
     * makeWidget returns a new media manager widget.
     */
    protected function makeWidget(): MediaManager
    {
        return new MediaManager(new \Backend\Classes\Controller, 'ocmediamanager');
    }
}
