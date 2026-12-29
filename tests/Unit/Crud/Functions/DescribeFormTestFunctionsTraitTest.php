<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Core\ApiTestAssertionsTrait;
use EasyApiTests\Crud\Functions\DescribeFormTestFunctionsTrait;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class DescribeFormTestFunctionsTraitTest extends TestCase
{
    protected function setUp(): void
    {
        DescribeFormTraitHarness::reset();
    }

    public function testPostAndPutAddMethodToParamsAndUseDefaultFilenames(): void
    {
        $harness = new DescribeFormTraitHarness('doTestGetDescribeFormForPost');
        DescribeFormTraitHarness::$responseData = ['fields' => ['name' => ['type' => 'text']]];

        $harness->doTestGetDescribeFormForPost(['entity' => 'Article']);
        $harness->doTestGetDescribeFormForPut(['id' => 7], 'editor');

        self::assertSame([
            [
                'route' => [
                    'name' => 'test_entity_describe_form',
                    'params' => ['entity' => 'Article', 'method' => 'POST'],
                ],
                'userLogin' => null,
            ],
            [
                'route' => [
                    'name' => 'test_entity_describe_form',
                    'params' => ['id' => 7, 'method' => 'PUT'],
                ],
                'userLogin' => 'editor',
            ],
        ], DescribeFormTraitHarness::$httpGetWithLoginCalls);
        self::assertSame(['post.json', 'put.json'], array_column(DescribeFormTraitHarness::$expectedResponseCalls, 'filename'));
        self::assertSame(['DescribeForm', 'DescribeForm'], array_column(DescribeFormTraitHarness::$expectedResponseCalls, 'type'));
        self::assertCount(2, DescribeFormTraitHarness::$assessableContentCalls);
        self::assertSame([], DescribeFormTraitHarness::$containsSubsetCalls);
    }

    public function testDoGetTestUsesCustomFilename(): void
    {
        $harness = new DescribeFormTraitHarness('doTestGetDescribeFormForPost');
        DescribeFormTraitHarness::$responseData = ['fields' => []];

        $harness->getDescribeForm('POST', ['locale' => 'fr'], 'admin', 'custom-form.json');

        self::assertSame([[
            'filename' => 'custom-form.json',
            'type' => 'DescribeForm',
            'result' => ['fields' => []],
        ]], DescribeFormTraitHarness::$expectedResponseCalls);
        self::assertSame([
            'name' => 'test_entity_describe_form',
            'params' => ['locale' => 'fr', 'method' => 'POST'],
        ], DescribeFormTraitHarness::$httpGetWithLoginCalls[0]['route']);
        self::assertSame('admin', DescribeFormTraitHarness::$httpGetWithLoginCalls[0]['userLogin']);
    }

    public function testStrictComparisonRejectsAdditionalResultFields(): void
    {
        $harness = new DescribeFormTraitHarness('doTestGetDescribeFormForPost');
        DescribeFormTraitHarness::$responseData = ['name' => 'Article', 'extra' => true];
        DescribeFormTraitHarness::$expectedResponse = ['name' => 'Article'];

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Get for DescribeForm failed for file post.json');

        $harness->doTestGetDescribeFormForPost();
    }

    public function testSubsetComparisonAllowsAdditionalResultFields(): void
    {
        $harness = new DescribeFormSubsetTraitHarness('doTestGetDescribeFormForPost');
        DescribeFormTraitHarness::$responseData = ['name' => 'Article', 'extra' => true];
        DescribeFormTraitHarness::$expectedResponse = ['name' => 'Article'];

        $harness->doTestGetDescribeFormForPost();

        self::assertSame([[
            'expected' => ['name' => 'Article'],
            'actual' => ['name' => 'Article', 'extra' => true],
            'message' => 'Get for DescribeForm failed for file post.json',
        ]], DescribeFormTraitHarness::$containsSubsetCalls);
        self::assertSame(['name' => 'Article', 'extra' => true], DescribeFormTraitHarness::$lastApiOutput->getData());
    }

    public function testWithoutAuthenticationRequestsRouteWithoutAuthenticationAndChecks401(): void
    {
        $harness = new DescribeFormTraitHarness('doTestGetDescribeFormForPost');
        DescribeFormTraitHarness::$responseStatus = Response::HTTP_UNAUTHORIZED;
        DescribeFormTraitHarness::$responseData = ['errors' => ['jwt_not_found']];

        $harness->doTestGetDescribeFormWithoutAuthentication(['id' => 3]);

        self::assertSame([[
            'route' => [
                'name' => 'test_entity_describe_form',
                'params' => ['id' => 3],
            ],
            'withAuthentication' => false,
        ]], DescribeFormTraitHarness::$httpGetCalls);
        self::assertSame(Response::HTTP_UNAUTHORIZED, DescribeFormTraitHarness::$lastApiOutput->getStatusCode());
        self::assertSame([], DescribeFormTraitHarness::$httpGetWithLoginCalls);
    }

    public function testWithoutRightUsesDefaultAndCustomLoginsAndChecks403(): void
    {
        $harness = new DescribeFormTraitHarness('doTestGetDescribeFormForPost');
        DescribeFormTraitHarness::$responseStatus = Response::HTTP_FORBIDDEN;
        DescribeFormTraitHarness::$responseData = ['errors' => ['restricted_access']];

        $harness->doTestGetDescribeFormWithoutRight();
        $harness->doTestGetDescribeFormWithoutRight('auditor', ['id' => 9]);

        self::assertSame(
            [DescribeFormTraitHarness::USER_NORULES_TEST_USERNAME, 'auditor'],
            array_column(DescribeFormTraitHarness::$httpGetWithLoginCalls, 'userLogin')
        );
        self::assertSame([], DescribeFormTraitHarness::$httpGetWithLoginCalls[0]['route']['params']);
        self::assertSame(['id' => 9], DescribeFormTraitHarness::$httpGetWithLoginCalls[1]['route']['params']);
        self::assertSame([
            ['statusCode' => Response::HTTP_FORBIDDEN, 'errors' => ['restricted_access']],
            ['statusCode' => Response::HTTP_FORBIDDEN, 'errors' => ['restricted_access']],
        ], DescribeFormTraitHarness::$apiProblemErrorCalls);
        self::assertSame(Response::HTTP_FORBIDDEN, DescribeFormTraitHarness::$lastApiOutput->getStatusCode());
    }

    public function testSetUpBeforeClassDisablesSetupOnAllTests(): void
    {
        DescribeFormTraitHarness::setExecuteSetupOnAllTest(true);

        DescribeFormTraitHarness::setUpBeforeClass();

        self::assertFalse(DescribeFormTraitHarness::executeSetupOnAllTest());
    }
}

class DescribeFormTraitHarness extends TestCase
{
    use DescribeFormTestFunctionsTrait;
    use ApiTestAssertionsTrait {
        assertAssessableContent as private assertAssessableContentImplementation;
        assertContainsSubset as private assertContainsSubsetImplementation;
        assertApiProblemError as private assertApiProblemErrorImplementation;
    }

    protected const string baseRouteName = 'test_entity';
    protected const array assessableFunctions = [];
    protected const bool strictComparison = true;
    public const string USER_NORULES_TEST_USERNAME = 'no-rules';

    protected static ?bool $executeSetupOnAllTest = true;
    protected static array $additionalAssessableFunctions = [];
    protected static string $errorPrefix = '';
    private static int $assessableContentDepth = 0;

    public static array $httpGetWithLoginCalls = [];
    public static array $httpGetCalls = [];
    public static array $expectedResponseCalls = [];
    public static array $assessableContentCalls = [];
    public static array $containsSubsetCalls = [];
    public static array $apiProblemErrorCalls = [];
    public static array $responseData = [];
    public static ?array $expectedResponse = null;
    public static int $responseStatus = Response::HTTP_OK;
    public static ?ApiOutput $lastApiOutput = null;

    public static function reset(): void
    {
        self::$httpGetWithLoginCalls = [];
        self::$httpGetCalls = [];
        self::$expectedResponseCalls = [];
        self::$assessableContentCalls = [];
        self::$containsSubsetCalls = [];
        self::$apiProblemErrorCalls = [];
        self::$responseData = ['name' => 'Article'];
        self::$expectedResponse = null;
        self::$responseStatus = Response::HTTP_OK;
        self::$lastApiOutput = null;
        self::$assessableContentDepth = 0;
        self::$executeSetupOnAllTest = true;
        self::$additionalAssessableFunctions = [];
    }

    public static function setExecuteSetupOnAllTest(bool $executeSetupOnAllTest): void
    {
        self::$executeSetupOnAllTest = $executeSetupOnAllTest;
    }

    public static function executeSetupOnAllTest(): ?bool
    {
        return self::$executeSetupOnAllTest;
    }

    public function getDescribeForm(string $method, array $params = [], ?string $userLogin = null, ?string $filename = null): void
    {
        $this->doGetTest($method, $params, $userLogin, $filename);
    }

    protected static function httpGetWithLogin(array $route, ?string $userLogin): ApiOutput
    {
        self::$httpGetWithLoginCalls[] = ['route' => $route, 'userLogin' => $userLogin];

        return self::createApiOutput();
    }

    protected static function httpGet(array $route, bool $withAuthentication = true): ApiOutput
    {
        self::$httpGetCalls[] = ['route' => $route, 'withAuthentication' => $withAuthentication];

        return self::createApiOutput();
    }

    private static function createApiOutput(): ApiOutput
    {
        $response = new Response(
            json_encode(self::$responseData, JSON_THROW_ON_ERROR),
            self::$responseStatus
        );
        self::$lastApiOutput = new ApiOutput($response, 'application/json');

        return self::$lastApiOutput;
    }

    protected function getExpectedResponse(string $filename, string $type, array $result, bool $dateProtection = false): array
    {
        self::$expectedResponseCalls[] = ['filename' => $filename, 'type' => $type, 'result' => $result];

        return self::$expectedResponse ?? $result;
    }

    protected static function assertAssessableContent(array &$expected, array &$result): void
    {
        if (0 === self::$assessableContentDepth) {
            self::$assessableContentCalls[] = ['expected' => $expected, 'actual' => $result];
        }

        ++self::$assessableContentDepth;
        try {
            self::assertAssessableContentImplementation($expected, $result);
        } finally {
            --self::$assessableContentDepth;
        }
    }

    public static function assertContainsSubset(array $expected, array $actual, string $message = ''): void
    {
        self::$containsSubsetCalls[] = ['expected' => $expected, 'actual' => $actual, 'message' => $message];
        self::assertContainsSubsetImplementation($expected, $actual, $message);
    }

    protected static function assertApiProblemError(ApiOutput $apiOutput, int $expectedStatus, array $messages): void
    {
        self::$apiProblemErrorCalls[] = ['statusCode' => $expectedStatus, 'errors' => $messages];
        self::assertApiProblemErrorImplementation($apiOutput, $expectedStatus, $messages);
    }

    protected static function getErrorMessageRestrictedAccess(): string
    {
        return 'restricted_access';
    }
}

class DescribeFormSubsetTraitHarness extends DescribeFormTraitHarness
{
    protected const bool strictComparison = false;
}
