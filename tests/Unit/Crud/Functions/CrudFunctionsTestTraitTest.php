<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Core\ApiTestAssertionsTrait;
use EasyApiTests\Crud\Functions\CrudFunctionsTestTrait;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Router;

class CrudFunctionsTestTraitTest extends TestCase
{
    use ApiTestAssertionsTrait {
        assertAssessableContent as private assertRealAssessableContent;
    }
    use CrudFunctionsTestTrait {
        getCurrentDir as private getOriginalCurrentDir;
    }

    protected const string baseRouteName = 'test_entity';
    protected const string entityClass = 'App\\Entity\\TestEntity';
    protected const string identifier = 'id';
    protected const bool strictComparison = true;
    protected const array assessableFunctions = [
        'assertDateTime',
        'assertDate',
        'assertDateTimeNow',
        'assertFileUrl',
        'assertFileName',
        'assertUUID',
        'assertRegex',
        'assertId',
    ];
    public const string regexp_uuid = '[a-zA-Z0-9]+\\-[a-zA-Z0-9]+\\-[a-zA-Z0-9]+\\-[a-zA-Z0-9]+\\-[a-zA-Z0-9]+';
    public const string regexp_uid = '[a-zA-Z0-9]+';

    protected static array $additionalAssessableFunctions = [];
    protected static string $errorPrefix = '';

    protected static ?Router $router = null;

    private string $temporaryDirectory;

    private static array $getRequests = [];
    private static array $getResponses = [];
    private static array $assessableCalls = [];

    protected function setUp(): void
    {
        $this->temporaryDirectory = sys_get_temp_dir().'/easy-api-tests-crud-'.bin2hex(random_bytes(16));
        if (!mkdir($this->temporaryDirectory, 0777, true) && !is_dir($this->temporaryDirectory)) {
            throw new \RuntimeException("Unable to create temporary directory {$this->temporaryDirectory}");
        }

        self::resetHttp();
        SubsetCrudFunctionsHarness::reset();
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->temporaryDirectory);
        self::resetHttp();
        self::$router = null;
        SubsetCrudFunctionsHarness::reset();
    }

    protected function getCurrentDir(): string
    {
        return $this->temporaryDirectory;
    }

    public function testGetCurrentDir(): void
    {
        $this->assertSame(__DIR__, $this->getOriginalCurrentDir());
    }

    public function testGenerateJson(): void
    {
        $result = static::generateJson(['test' => 'value', 'empty' => new \stdClass()]);

        $this->assertIsString($result);
        $this->assertSame("{\n    \"test\": \"value\",\n    \"empty\": []\n}", $result);
    }

    public function testGetRouteNames(): void
    {
        $this->assertSame('test_entity_get', static::getGetRouteName());
        $this->assertSame('test_entity_list', static::getGetListRouteName());
        $this->assertSame('test_entity_create', static::getCreateRouteName());
        $this->assertSame('test_entity_clone', static::getCloneRouteName());
        $this->assertSame('test_entity_update', static::getUpdateRouteName());
        $this->assertSame('test_entity_delete', static::getDeleteRouteName());
        $this->assertSame('test_entity_download', static::getDownloadRouteName());
        $this->assertSame('test_entity_describe_form', static::getDescribeFormRouteName());
    }

    public function testGenerateRouteParameters(): void
    {
        $params = ['filter' => 'active'];

        $this->assertSame([
            'name' => 'test_entity_get',
            'params' => $params,
        ], static::generateGetRouteParameters($params));
        $this->assertSame([
            'name' => 'test_entity_list',
            'params' => $params,
        ], static::generateGetListRouteParameters($params));
        $this->assertSame([
            'name' => 'test_entity_delete',
            'params' => $params,
        ], static::generateDeleteRouteParameters($params));
    }

    public function testGetDataClassShortName(): void
    {
        $this->assertSame('testEntity', static::getDataClassShortName());
    }

    public function testGetFormClassOfRouteResolvesControllerConstants(): void
    {
        $routes = new RouteCollection();
        $routes->add('test_entity_create', new Route('/create', [
            '_controller' => CrudFunctionsControllerFixture::class.'::create',
        ]));
        $routes->add('test_entity_update', new Route('/update', [
            '_controller' => CrudFunctionsControllerFixture::class.'::update',
        ]));

        $router = $this->createMock(Router::class);
        $router->method('getRouteCollection')->willReturn($routes);
        self::$router = $router;

        $this->assertSame('App\\Form\\EntityCreateType', static::getFormClassOfRoute('Create'));
        $this->assertSame('App\\Form\\EntityUpdateType', static::getFormClassOfRoute('Update'));
    }

    public function testGetDataSentCreatesAndReadsJsonFile(): void
    {
        $defaultContent = ['name' => 'default', 'nested' => ['enabled' => true]];

        $created = $this->getDataSent('entity.json', 'Create', $defaultContent);

        $filePath = $this->temporaryDirectory.'/DataSent/Create/entity.json';
        $this->assertSame($defaultContent, $created);
        $this->assertFileExists($filePath);
        $this->assertSame($defaultContent, json_decode(file_get_contents($filePath), true, 512, JSON_THROW_ON_ERROR));

        $changedContent = ['name' => 'changed'];
        file_put_contents($filePath, json_encode($changedContent, JSON_THROW_ON_ERROR));

        $read = $this->getDataSent('entity.json', 'Create', ['name' => 'replacement']);

        $this->assertSame($changedContent, $read);
        $this->assertSame($changedContent, json_decode(file_get_contents($filePath), true, 512, JSON_THROW_ON_ERROR));
    }

    public function testGetDataSentRejectsInvalidJson(): void
    {
        $directory = $this->temporaryDirectory.'/DataSent/Create';
        mkdir($directory, 0777, true);
        file_put_contents($directory.'/invalid.json', '{invalid json');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid json in file invalid.json');

        $this->getDataSent('invalid.json', 'Create', []);
    }

    public function testGetExpectedResponseCreatesFileWithDateAndUuidProtections(): void
    {
        $result = [
            'id' => '123',
            'uuid' => '6f3c2f34-77f2-4f3d-9f3f-3f0f0a2f31ab',
            'createdAt' => '2024-01-02 03:04:05',
            'updatedAt' => '2024-02-03 04:05:06',
            'name' => 'example',
        ];

        $expected = $this->getExpectedResponse('create.json', 'Create', $result, true);

        $this->assertSame('\\assertUUID()', $expected['uuid']);
        $this->assertSame('\\assertDateTime()', $expected['createdAt']);
        $this->assertSame('\\assertDateTime()', $expected['updatedAt']);
        $this->assertSame('example', $expected['name']);

        $filePath = $this->temporaryDirectory.'/Responses/Create/create.json';
        $this->assertFileExists($filePath);
        $this->assertSame($expected, json_decode(file_get_contents($filePath), true, 512, JSON_THROW_ON_ERROR));
    }

    public function testGetExpectedResponseReadsExistingFileWithoutOverwritingIt(): void
    {
        $original = ['name' => 'original', 'createdAt' => 'original-date'];
        $this->writeExpectedResponse('existing.json', 'Update', $original);

        $result = $this->getExpectedResponse('existing.json', 'Update', [
            'name' => 'replacement',
            'createdAt' => 'new-date',
            'updatedAt' => 'new-update-date',
        ], true);

        $filePath = $this->temporaryDirectory.'/Responses/Update/existing.json';
        $this->assertSame($original, $result);
        $this->assertSame(self::generateJson($original), file_get_contents($filePath));
    }

    public function testGetExpectedResponseAppliesDateProtectionOnlyToSupportedActions(): void
    {
        $update = $this->getExpectedResponse('update.json', 'Update', [
            'createdAt' => '2024-01-02 03:04:05',
            'updatedAt' => '2024-02-03 04:05:06',
            'uuid' => 'leave-this-uuid-unchanged',
        ], true);

        $this->assertSame('\\assertDateTime()', $update['createdAt']);
        $this->assertSame('\\assertDateTime()', $update['updatedAt']);
        $this->assertSame('leave-this-uuid-unchanged', $update['uuid']);

        $clone = $this->getExpectedResponse('clone.json', 'Clone', [
            'updatedAt' => '2024-02-03 04:05:06',
            'uuid' => 'leave-this-uuid-unchanged',
        ], true);

        $this->assertSame('\\assertDateTime()', $clone['updatedAt']);
        $this->assertSame('leave-this-uuid-unchanged', $clone['uuid']);

        $get = $this->getExpectedResponse('get.json', 'Get', [
            'createdAt' => '2024-01-02 03:04:05',
        ], true);

        $this->assertSame('2024-01-02 03:04:05', $get['createdAt']);
    }

    public function testGetExpectedFileResponseCreatesAndReadsFile(): void
    {
        $content = "id,name\n1,example\n";

        $created = $this->getExpectedFileResponse('export.csv', $content);

        $filePath = $this->temporaryDirectory.'/Responses/Download/export.csv';
        $this->assertSame($content, $created);
        $this->assertFileExists($filePath);
        $this->assertSame($content, file_get_contents($filePath));

        file_put_contents($filePath, 'changed content');

        $read = $this->getExpectedFileResponse('export.csv', 'replacement content');

        $this->assertSame('changed content', $read);
        $this->assertSame('changed content', file_get_contents($filePath));
    }

    public function testDoTestGetAfterSaveUsesStrictComparison(): void
    {
        $result = ['id' => '123', 'name' => 'saved'];
        $this->writeExpectedResponse('strict.json', 'Create', $result);
        self::queueGetResponse(Response::HTTP_OK, $result);

        $this->doTestGetAfterSave('123', 'strict.json', 'strict_user');

        $this->assertSame([[
            'route' => ['name' => 'test_entity_get', 'params' => ['id' => '123']],
            'userLogin' => 'strict_user',
        ]], self::$getRequests);
        $this->assertCount(1, self::$assessableCalls);
    }

    public function testDoTestGetAfterSaveStrictComparisonRejectsExtraFields(): void
    {
        $this->writeExpectedResponse('strict-extra.json', 'Create', ['id' => '123', 'name' => 'saved']);
        self::queueGetResponse(Response::HTTP_OK, [
            'id' => '123',
            'name' => 'saved',
            'extra' => 'not expected',
        ]);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Get after saving failed for file strict-extra.json');

        $this->doTestGetAfterSave('123', 'strict-extra.json');
    }

    public function testDoTestGetAfterSaveSubsetComparisonAllowsExtraFields(): void
    {
        $this->writeExpectedResponse('subset.json', 'Create', [
            'id' => '123',
            'meta' => ['name' => 'saved'],
        ]);

        $harness = new SubsetCrudFunctionsHarness($this->temporaryDirectory);
        $harness->queueGetResponse(Response::HTTP_OK, [
            'id' => '123',
            'meta' => ['name' => 'saved', 'internal' => true],
            'extra' => 'allowed',
        ]);

        $harness->getAfterSave('123', 'subset.json', 'subset_user');

        $this->assertSame([[
            'route' => ['name' => 'test_entity_get', 'params' => ['id' => '123']],
            'userLogin' => 'subset_user',
        ]], SubsetCrudFunctionsHarness::requests());
        $this->assertCount(2, SubsetCrudFunctionsHarness::assessableCalls());
    }

    protected static function httpGetWithLogin(array $route, ?string $userLogin): ApiOutput
    {
        self::$getRequests[] = ['route' => $route, 'userLogin' => $userLogin];

        if ([] === self::$getResponses) {
            throw new \LogicException('No mocked GET response queued.');
        }

        return self::createApiOutput(array_shift(self::$getResponses));
    }

    protected static function assertAssessableContent(array &$expected, array &$result): void
    {
        self::$assessableCalls[] = ['expected' => $expected, 'result' => $result];
        self::assertRealAssessableContent($expected, $result);
    }

    private static function queueGetResponse(int $status, array $data): void
    {
        self::$getResponses[] = ['status' => $status, 'data' => $data];
    }

    private static function createApiOutput(array $response): ApiOutput
    {
        return new ApiOutput(new Response(
            json_encode($response['data'], JSON_THROW_ON_ERROR),
            $response['status'],
            ['Content-Type' => 'application/json']
        ), 'application/json');
    }

    private static function resetHttp(): void
    {
        self::$getRequests = [];
        self::$getResponses = [];
        self::$assessableCalls = [];
        self::$additionalAssessableFunctions = [];
    }

    private function writeExpectedResponse(string $filename, string $type, array $data): void
    {
        $directory = $this->temporaryDirectory.'/Responses/'.$type;
        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        file_put_contents($directory.'/'.$filename, self::generateJson($data));
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }

        rmdir($directory);
    }
}

final class SubsetCrudFunctionsHarness extends Assert
{
    use ApiTestAssertionsTrait {
        assertAssessableContent as private assertRealAssessableContent;
    }
    use CrudFunctionsTestTrait;

    protected const string baseRouteName = 'test_entity';
    protected const string entityClass = 'App\\Entity\\TestEntity';
    protected const string identifier = 'id';
    protected const bool strictComparison = false;
    protected const array assessableFunctions = [
        'assertDateTime',
        'assertDate',
        'assertDateTimeNow',
        'assertFileUrl',
        'assertFileName',
        'assertUUID',
        'assertRegex',
        'assertId',
    ];
    public const string regexp_uuid = '[a-zA-Z0-9]+\\-[a-zA-Z0-9]+\\-[a-zA-Z0-9]+\\-[a-zA-Z0-9]+\\-[a-zA-Z0-9]+';
    public const string regexp_uid = '[a-zA-Z0-9]+';

    protected static array $additionalAssessableFunctions = [];
    protected static string $errorPrefix = '';

    private static array $requests = [];
    private static array $responses = [];
    private static array $assessableCalls = [];

    public function __construct(private readonly string $currentDir)
    {
    }

    public function getAfterSave(string $id, string $filename, ?string $userLogin = null): void
    {
        $this->doTestGetAfterSave($id, $filename, $userLogin);
    }

    public function queueGetResponse(int $status, array $data): void
    {
        self::$responses[] = ['status' => $status, 'data' => $data];
    }

    public static function requests(): array
    {
        return self::$requests;
    }

    public static function assessableCalls(): array
    {
        return self::$assessableCalls;
    }

    public static function reset(): void
    {
        self::$requests = [];
        self::$responses = [];
        self::$assessableCalls = [];
        self::$additionalAssessableFunctions = [];
    }

    protected function getCurrentDir(): string
    {
        return $this->currentDir;
    }

    protected static function httpGetWithLogin(array $route, ?string $userLogin): ApiOutput
    {
        self::$requests[] = ['route' => $route, 'userLogin' => $userLogin];

        if ([] === self::$responses) {
            throw new \LogicException('No mocked GET response queued.');
        }

        $response = array_shift(self::$responses);

        return new ApiOutput(new Response(
            json_encode($response['data'], JSON_THROW_ON_ERROR),
            $response['status'],
            ['Content-Type' => 'application/json']
        ), 'application/json');
    }

    protected static function assertAssessableContent(array &$expected, array &$result): void
    {
        self::$assessableCalls[] = ['expected' => $expected, 'result' => $result];
        self::assertRealAssessableContent($expected, $result);
    }
}

final class CrudFunctionsControllerFixture
{
    public const string entityCreateTypeClass = 'App\\Form\\EntityCreateType';
    public const string entityUpdateTypeClass = 'App\\Form\\EntityUpdateType';
}
