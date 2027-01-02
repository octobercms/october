<?php

use Media\Classes\MediaLibrary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Backend\Classes\Controller as BackendController;
use October\Rain\Extension\Container as ExtensionContainer;

require_once __DIR__.'/../../../backend/tests/fixtures/models/BackendUserFixture.php';

/**
 * MediaManagerQuickUploadTest covers the request checks an editor upload passes before the global media manager stores it.
 */
class MediaManagerQuickUploadTest extends PluginTestCase
{
    /**
     * @var array classCallbacks holds the class extensions registered before the test
     */
    protected $classCallbacks = [];

    /**
     * setUp signs in a super user, points the media library at a fake disk and registers the global media manager.
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->actingAs((new BackendUserFixture)->asSuperUser());

        Storage::fake('media');
        App::forgetInstance('media.library');

        $this->classCallbacks = ExtensionContainer::$classCallbacks;
        ExtensionContainer::$classCallbacks[BackendController::class] = [];

        (new class(app()) extends \Media\ServiceProvider {
            public function registerGlobalInstanceForTest()
            {
                $this->registerGlobalInstance();
            }
        })->registerGlobalInstanceForTest();

        Config::set('system.enable_csrf_protection', true);
        Session::put('_token', 'valid-token');
    }

    /**
     * tearDown restores the class extensions and clears the postback data and uploaded files.
     */
    public function tearDown(): void
    {
        ExtensionContainer::$classCallbacks = $this->classCallbacks;

        request()->request->replace();
        request()->files->replace();

        parent::tearDown();
    }

    /**
     * testQuickUploadRequiresCsrfToken ensures an upload posted without a token is not stored.
     */
    public function testQuickUploadRequiresCsrfToken()
    {
        $this->runQuickUpload();

        $this->assertEquals([], Storage::disk('media')->allFiles());
    }

    /**
     * testQuickUploadRejectsWrongCsrfToken ensures an upload posted with another token is not stored.
     */
    public function testQuickUploadRejectsWrongCsrfToken()
    {
        $this->runQuickUpload(['_token' => 'wrong-token']);

        $this->assertEquals([], Storage::disk('media')->allFiles());
    }

    /**
     * testQuickUploadStoresFileWithCsrfToken ensures an upload posted with the session token is stored.
     */
    public function testQuickUploadStoresFileWithCsrfToken()
    {
        $response = $this->runQuickUpload(['_token' => 'valid-token']);

        $this->assertEquals('success', $response->getOriginalContent()['result']);
        $this->assertEquals(['uploaded-files/photo.jpg'], Storage::disk('media')->allFiles());
    }

    /**
     * testQuickUploadRefreshesFolderListing ensures a folder listing read before an upload shows the uploaded file afterwards.
     */
    public function testQuickUploadRefreshesFolderListing()
    {
        $this->assertEquals([], $this->listFolderFiles('/uploaded-files'));

        $this->runQuickUpload(['_token' => 'valid-token']);

        $this->assertEquals(['photo.jpg'], $this->listFolderFiles('/uploaded-files'));
    }

    /**
     * testQuickUploadRequiresBackendAccess ensures an upload is not stored for a user who cannot open the page.
     */
    public function testQuickUploadRequiresBackendAccess()
    {
        $this->actingAs((new BackendUserFixture)->withPermission(['media.library' => 1, 'media.library.create' => 1]));

        try {
            $this->runQuickUpload(['_token' => 'valid-token']);
            $this->fail('Expected ForbiddenException was not thrown');
        }
        catch (ForbiddenException) {
        }

        $this->assertEquals([], Storage::disk('media')->allFiles());
    }

    /**
     * runQuickUpload posts an editor upload to a backend page and returns the response.
     */
    protected function runQuickUpload(array $postback = [])
    {
        request()->setMethod('POST');
        request()->request->add(['X_OCTOBER_MEDIA_MANAGER_QUICK_UPLOAD' => 1] + $postback);
        request()->files->set('file_data', UploadedFile::fake()->createWithContent('photo.jpg', 'image'));

        $controller = new class extends BackendController {
            public function index()
            {
                return Response::make('page');
            }
        };

        return $controller->run('index');
    }

    /**
     * listFolderFiles returns the names of the files the media library lists for a folder.
     */
    protected function listFolderFiles(string $folder): array
    {
        return array_map(fn ($item) => basename($item->path), MediaLibrary::instance()->listFolderContents($folder));
    }
}
