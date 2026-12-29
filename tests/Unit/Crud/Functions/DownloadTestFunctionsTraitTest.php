<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Crud\Functions\DownloadTestFunctionsTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class DownloadTestFunctionsTraitTest extends TestCase
{
    protected function setUp(): void
    {
        DownloadTraitHarness::reset();
    }

    public function testDoTestDownloadDelegatesDefaultAndCustomArguments(): void
    {
        $harness = new DownloadDelegationTraitHarness('doTestDownload');

        $harness->doTestDownload();
        $harness->doTestDownload('42', 'report.pdf', 'exports', 'alice');

        self::assertSame([
            [
                'params' => ['id' => 'default-id'],
                'filename' => null,
                'folder' => null,
                'userLogin' => null,
            ],
            [
                'params' => ['id' => '42'],
                'filename' => 'report.pdf',
                'folder' => 'exports',
                'userLogin' => 'alice',
            ],
        ], $harness->genericDownloadCalls);
    }

    public function testDoTestGenericDownloadWithoutFilenameChecksStatusAndRequest(): void
    {
        $harness = new DownloadTraitHarness('doTestGenericDownload');

        $harness->doTestGenericDownload(['id' => '7']);

        self::assertSame([[
            'route' => [
                'name' => 'test_entity_download',
                'params' => ['id' => '7'],
            ],
            'userLogin' => null,
        ]], DownloadTraitHarness::$httpGetWithLoginCalls);
        self::assertSame(Response::HTTP_OK, DownloadTraitHarness::$lastApiOutput->getStatusCode());
        self::assertSame('file content', DownloadTraitHarness::$lastApiOutput->getResponse()->getContent());
        self::assertFalse(DownloadTraitHarness::$lastApiOutput->getHeaders()->has('Content-Disposition'));
    }

    public function testDoTestGenericDownloadWithFilenameChecksStatusAndHeaders(): void
    {
        $harness = new DownloadTraitHarness('doTestGenericDownload');
        DownloadTraitHarness::$responseFilename = 'report.pdf';

        $harness->doTestGenericDownload(['id' => '7'], 'report.pdf', null, 'alice');

        self::assertSame('alice', DownloadTraitHarness::$httpGetWithLoginCalls[0]['userLogin']);
        self::assertSame(Response::HTTP_OK, DownloadTraitHarness::$lastApiOutput->getStatusCode());
        self::assertSame('binary', DownloadTraitHarness::$lastApiOutput->getHeaderLine('Content-Transfer-Encoding'));
        self::assertSame(
            'attachment; filename="report.pdf"',
            DownloadTraitHarness::$lastApiOutput->getHeaderLine('Content-Disposition')
        );
    }

    public function testDoTestGenericDownloadCopiesArtifactWhenFilenameAndFolderAreProvided(): void
    {
        $harness = new DownloadTraitHarness('doTestGenericDownload');
        $projectDir = sys_get_temp_dir().'/easy-api-tests-download-'.bin2hex(random_bytes(6));
        $sourceDir = $projectDir.'/tests/artifacts/exports';
        $source = $sourceDir.'/report.pdf';
        $destination = $projectDir.'/exports/report.pdf';
        DownloadTraitHarness::setProjectDir($projectDir);
        DownloadTraitHarness::$responseFilename = 'report.pdf';

        try {
            self::assertTrue(mkdir($sourceDir, 0755, true));
            self::assertSame(13, file_put_contents($source, 'artifact data'));

            $harness->doTestGenericDownload(['id' => '9'], 'report.pdf', 'exports', 'bob');

            self::assertFileExists($destination);
            self::assertSame('artifact data', file_get_contents($destination));
            self::assertSame([
                'name' => 'test_entity_download',
                'params' => ['id' => '9'],
            ], DownloadTraitHarness::$httpGetWithLoginCalls[0]['route']);
            self::assertSame('bob', DownloadTraitHarness::$httpGetWithLoginCalls[0]['userLogin']);
            self::assertSame(Response::HTTP_OK, DownloadTraitHarness::$lastApiOutput->getStatusCode());
            self::assertSame('binary', DownloadTraitHarness::$lastApiOutput->getHeaderLine('Content-Transfer-Encoding'));
            self::assertSame(
                'attachment; filename="report.pdf"',
                DownloadTraitHarness::$lastApiOutput->getHeaderLine('Content-Disposition')
            );
        } finally {
            DownloadTraitHarness::setProjectDir(null);
            $this->removeDirectory($projectDir);
        }

        self::assertDirectoryDoesNotExist($projectDir);
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        foreach (scandir($directory) as $entry) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }

            $path = $directory.'/'.$entry;
            if (is_dir($path) && !is_link($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($directory);
    }
}

class DownloadDelegationTraitHarness extends TestCase
{
    use DownloadTestFunctionsTrait;

    protected const string baseRouteName = 'test_entity';
    protected const string identifier = 'id';
    protected const string defaultEntityId = 'default-id';

    public array $genericDownloadCalls = [];

    public function doTestGenericDownload(array $params = [], ?string $filename = null, ?string $folder = null, ?string $userLogin = null)
    {
        $this->genericDownloadCalls[] = [
            'params' => $params,
            'filename' => $filename,
            'folder' => $folder,
            'userLogin' => $userLogin,
        ];
    }
}

class DownloadTraitHarness extends TestCase
{
    use DownloadTestFunctionsTrait;

    protected const string baseRouteName = 'test_entity';
    protected const string identifier = 'id';
    protected const string defaultEntityId = 'default-id';

    protected static ?string $projectDir = null;

    public static array $httpGetWithLoginCalls = [];
    public static ?string $responseFilename = null;
    public static ?ApiOutput $lastApiOutput = null;

    public static function reset(): void
    {
        self::$projectDir = null;
        self::$httpGetWithLoginCalls = [];
        self::$responseFilename = null;
        self::$lastApiOutput = null;
    }

    public static function setProjectDir(?string $projectDir): void
    {
        self::$projectDir = $projectDir;
    }

    protected static function httpGetWithLogin(array $route, ?string $userLogin): ApiOutput
    {
        self::$httpGetWithLoginCalls[] = ['route' => $route, 'userLogin' => $userLogin];

        $response = new Response('file content', Response::HTTP_OK);
        if (null !== self::$responseFilename) {
            $response->headers->set('Content-Transfer-Encoding', 'binary');
            $response->headers->set(
                'Content-Disposition',
                'attachment; filename="'.self::$responseFilename.'"'
            );
        }

        self::$lastApiOutput = new ApiOutput($response);

        return self::$lastApiOutput;
    }
}
