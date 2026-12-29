<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiCore\Util\ApiProblem;
use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Core\ApiTestAssertionsTrait;
use EasyApiTests\Crud\Functions\CloneTestFunctionsTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class CloneTestFunctionsTraitTest extends TestCase
{
    use ApiTestAssertionsTrait {
        assertAssessableContent as private assertRealAssessableContent;
    }
    use CloneTestFunctionsTrait;

    protected const string baseRouteName = 'test_entity';
    protected const string identifier = 'id';
    protected const string defaultEntityId = '123';
    protected const string USER_NORULES_TEST_USERNAME = 'test_user_no_rules';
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

    private string $temporaryDirectory;

    private static array $postRequests = [];
    private static array $postWithLoginRequests = [];
    private static array $getRequests = [];
    private static array $postResponses = [];
    private static array $postWithLoginResponses = [];
    private static array $getResponses = [];
    private static array $assessableCalls = [];

    protected function setUp(): void
    {
        $this->temporaryDirectory = sys_get_temp_dir().'/easy-api-tests-clone-'.bin2hex(random_bytes(16));
        if (!mkdir($this->temporaryDirectory, 0777, true) && !is_dir($this->temporaryDirectory)) {
            throw new \RuntimeException("Unable to create temporary directory {$this->temporaryDirectory}");
        }

        self::resetHttp();
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->temporaryDirectory);
        self::resetHttp();
    }

    protected function getCurrentDir(): string
    {
        return $this->temporaryDirectory;
    }

    public function testDoTestCloneWithDefaultsPerformsFollowUpGet(): void
    {
        $result = ['id' => 'cloned-123', 'name' => 'Cloned entity'];
        $this->writeExpectedResponse('clone.json', 'Clone', $result);
        $this->writeExpectedResponse('clone.json', 'Create', $result);
        self::queuePostWithLoginResponse(Response::HTTP_CREATED, $result);
        self::queueGetResponse(Response::HTTP_OK, $result);

        $this->doTestClone();

        $this->assertSame([[
            'route' => [
                'name' => 'test_entity_clone',
                'params' => ['id' => '123'],
            ],
            'userLogin' => null,
            'data' => [],
        ]], self::$postWithLoginRequests);
        $this->assertSame([[
            'route' => [
                'name' => 'test_entity_get',
                'params' => ['id' => 'cloned-123'],
            ],
            'userLogin' => null,
        ]], self::$getRequests);
        $this->assertFileExists($this->temporaryDirectory.'/Responses/Clone/clone.json');
        $this->assertFileExists($this->temporaryDirectory.'/Responses/Create/clone.json');
        $this->assertCount(2, self::$assessableCalls);
    }

    public function testDoTestCloneWithCustomIdAndLoginCanSkipFollowUpGet(): void
    {
        $result = ['id' => 'cloned-456', 'name' => 'Custom clone'];
        self::queuePostWithLoginResponse(Response::HTTP_CREATED, $result);

        $this->doTestClone('456', 'custom-clone.json', ['filter' => 'active'], false, 'custom_user');

        $this->assertSame([[
            'route' => [
                'name' => 'test_entity_clone',
                'params' => ['filter' => 'active', 'id' => '456'],
            ],
            'userLogin' => 'custom_user',
            'data' => [],
        ]], self::$postWithLoginRequests);
        $this->assertSame([], self::$getRequests);
        $this->assertFileExists($this->temporaryDirectory.'/Responses/Clone/custom-clone.json');
        $this->assertCount(1, self::$assessableCalls);
    }

    public function testDoTestClonePassesCustomLoginToFollowUpGet(): void
    {
        $result = ['id' => 'cloned-789', 'name' => 'Custom follow-up'];
        self::queuePostWithLoginResponse(Response::HTTP_CREATED, $result);
        self::queueGetResponse(Response::HTTP_OK, $result);

        $this->doTestClone('789', 'custom-follow-up.json', [], true, 'custom_user');

        $this->assertSame('custom_user', self::$postWithLoginRequests[0]['userLogin']);
        $this->assertSame([[
            'route' => [
                'name' => 'test_entity_get',
                'params' => ['id' => 'cloned-789'],
            ],
            'userLogin' => 'custom_user',
        ]], self::$getRequests);
    }

    public function testDoTestCloneUsesCapturedIntegerIdAfterAssessableContent(): void
    {
        $result = ['id' => 901, 'name' => 'Integer clone'];
        $expected = ['id' => '\\assertId()', 'name' => 'Integer clone'];
        $this->writeExpectedResponse('integer-id.json', 'Clone', $expected);
        $this->writeExpectedResponse('integer-id.json', 'Create', $expected);
        self::queuePostWithLoginResponse(Response::HTTP_CREATED, $result);
        self::queueGetResponse(Response::HTTP_OK, $result);

        $this->doTestClone(null, 'integer-id.json');

        $this->assertSame([[
            'route' => [
                'name' => 'test_entity_get',
                'params' => ['id' => '901'],
            ],
            'userLogin' => null,
        ]], self::$getRequests);
        $this->assertCount(2, self::$assessableCalls);
        foreach (self::$assessableCalls as $call) {
            $this->assertSame('\\assertId()', $call['expected']['id']);
            $this->assertSame(901, $call['result']['id']);
        }
    }

    public function testDoTestCloneWithoutAuthenticationUsesRealUnauthorizedResponses(): void
    {
        self::queuePostResponse(Response::HTTP_UNAUTHORIZED, ['errors' => [ApiProblem::JWT_NOT_FOUND]]);
        self::queuePostResponse(Response::HTTP_UNAUTHORIZED, ['errors' => [ApiProblem::JWT_NOT_FOUND]]);

        $this->doTestCloneWithoutAuthentication('456', ['filter' => 'value']);
        $this->doTestCloneWithoutAuthentication();

        $this->assertSame([
            [
                'route' => [
                    'name' => 'test_entity_clone',
                    'params' => ['filter' => 'value', 'id' => '456'],
                ],
                'data' => [],
                'withAuthentication' => false,
            ],
            [
                'route' => [
                    'name' => 'test_entity_clone',
                    'params' => ['id' => '123'],
                ],
                'data' => [],
                'withAuthentication' => false,
            ],
        ], self::$postRequests);
        $this->assertSame([], self::$postWithLoginRequests);
    }

    public function testDoTestCloneWithoutRightUsesRealForbiddenResponsesAndDefaultLogin(): void
    {
        self::queuePostWithLoginResponse(Response::HTTP_FORBIDDEN, ['errors' => [ApiProblem::RESTRICTED_ACCESS]]);
        self::queuePostWithLoginResponse(Response::HTTP_FORBIDDEN, ['errors' => [ApiProblem::RESTRICTED_ACCESS]]);

        $this->doTestCloneWithoutRight('456', ['filter' => 'value'], 'custom_user');
        $this->doTestCloneWithoutRight();

        $this->assertSame([
            [
                'route' => [
                    'name' => 'test_entity_clone',
                    'params' => ['filter' => 'value', 'id' => '456'],
                ],
                'userLogin' => 'custom_user',
                'data' => [],
            ],
            [
                'route' => [
                    'name' => 'test_entity_clone',
                    'params' => ['id' => '123'],
                ],
                'userLogin' => 'test_user_no_rules',
                'data' => [],
            ],
        ], self::$postWithLoginRequests);
    }

    public function testDoTestCloneForbiddenActionUsesDefaultIdMessagesAndErrorCode(): void
    {
        self::queuePostWithLoginResponse(Response::HTTP_UNPROCESSABLE_ENTITY, ['errors' => [ApiProblem::RESTRICTED_ACCESS]]);

        $this->doTestCloneForbiddenAction();

        $this->assertSame([[
            'route' => [
                'name' => 'test_entity_clone',
                'params' => ['id' => '123'],
            ],
            'userLogin' => null,
            'data' => [],
        ]], self::$postWithLoginRequests);
    }

    public function testDoTestCloneForbiddenActionAcceptsCustomIdLoginMessagesAndErrorCode(): void
    {
        self::queuePostWithLoginResponse(Response::HTTP_CONFLICT, ['errors' => ['Clone is disabled']]);

        $this->doTestCloneForbiddenAction(
            '456',
            ['filter' => 'value'],
            'custom_user',
            ['Clone is disabled'],
            Response::HTTP_CONFLICT
        );

        $this->assertSame([[
            'route' => [
                'name' => 'test_entity_clone',
                'params' => ['filter' => 'value', 'id' => '456'],
            ],
            'userLogin' => 'custom_user',
            'data' => [],
        ]], self::$postWithLoginRequests);
    }

    protected static function httpPost(array $route, array $data = [], bool $withAuthentication = true): ApiOutput
    {
        self::$postRequests[] = [
            'route' => $route,
            'data' => $data,
            'withAuthentication' => $withAuthentication,
        ];

        if ([] === self::$postResponses) {
            throw new \LogicException('No mocked POST response queued.');
        }

        return self::createApiOutput(array_shift(self::$postResponses));
    }

    protected static function httpPostWithLogin(array $route, ?string $userLogin, array $data = []): ApiOutput
    {
        self::$postWithLoginRequests[] = [
            'route' => $route,
            'userLogin' => $userLogin,
            'data' => $data,
        ];

        if ([] === self::$postWithLoginResponses) {
            throw new \LogicException('No mocked POST-with-login response queued.');
        }

        return self::createApiOutput(array_shift(self::$postWithLoginResponses));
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

    private static function queuePostResponse(int $status, array $data): void
    {
        self::$postResponses[] = ['status' => $status, 'data' => $data];
    }

    private static function queuePostWithLoginResponse(int $status, array $data): void
    {
        self::$postWithLoginResponses[] = ['status' => $status, 'data' => $data];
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
        self::$postRequests = [];
        self::$postWithLoginRequests = [];
        self::$getRequests = [];
        self::$postResponses = [];
        self::$postWithLoginResponses = [];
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
