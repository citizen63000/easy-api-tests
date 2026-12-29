<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Core\Format;
use EasyApiTests\Crud\AuthenticationTestTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class AuthenticationTestTraitTest extends TestCase
{
    protected function setUp(): void
    {
        AuthenticationTestTraitHarness::reset();
    }

    public function testGoodCredentialsPostToAuthenticationRouteAndCheckResponse(): void
    {
        $data = ['token' => 'good-token', 'refreshToken' => 'refresh-token'];
        AuthenticationTestTraitHarness::queueJsonResponse(Response::HTTP_OK, $data);
        $harness = new AuthenticationTestTraitHarness('harness');

        $harness->testAuthenticateWithGoodCredentials();

        $this->assertSame([
            [
                'route' => ['name' => 'fos_user_security_check'],
                'content' => ['username' => 'good-user', 'password' => 'good-password'],
                'withToken' => false,
            ],
        ], AuthenticationTestTraitHarness::$postCalls);
        $this->assertSame([$data], AuthenticationTestTraitHarness::$checkedResponses);
    }

    public function testBadCredentialsPostToAuthenticationRouteAndAssertError(): void
    {
        AuthenticationTestTraitHarness::queueJsonResponse(Response::HTTP_UNAUTHORIZED, [
            'errors' => ['core.error.bad_credentials'],
        ]);
        $harness = new AuthenticationTestTraitHarness('harness');

        $harness->testAuthenticateWithBadCredentials();

        $this->assertSame([
            [
                'route' => ['name' => 'fos_user_security_check'],
                'content' => ['username' => 'thisusernotexist', 'password' => 'thisusernotexist'],
                'withToken' => false,
            ],
        ], AuthenticationTestTraitHarness::$postCalls);
        $this->assertSame([], AuthenticationTestTraitHarness::$checkedResponses);
    }

    public function testRefreshTokenChainsAuthenticationAndRefreshRoutes(): void
    {
        AuthenticationTestTraitHarness::queueJsonResponse(Response::HTTP_OK, [
            'token' => 'initial-token',
            'refreshToken' => 'refresh-123',
        ]);
        $refreshedData = ['token' => 'new-token', 'refreshToken' => 'refresh-456'];
        AuthenticationTestTraitHarness::queueJsonResponse(Response::HTTP_OK, $refreshedData);
        $harness = new AuthenticationTestTraitHarness('harness');

        $harness->testRefreshToken();

        $this->assertSame([
            [
                'route' => ['name' => 'fos_user_security_check'],
                'content' => ['username' => 'good-user', 'password' => 'good-password'],
                'withToken' => false,
            ],
            [
                'route' => ['name' => 'gesdinet_jwt_refresh_token'],
                'content' => ['refreshToken' => 'refresh-123'],
                'withToken' => false,
            ],
        ], AuthenticationTestTraitHarness::$postCalls);
        $this->assertSame([$refreshedData], AuthenticationTestTraitHarness::$checkedResponses);
    }

    public function testBadRefreshTokenPostsToRefreshRouteAndAssertsError(): void
    {
        AuthenticationTestTraitHarness::queueJsonResponse(Response::HTTP_UNAUTHORIZED, [
            'errors' => ['core.error.bad_credentials'],
        ]);
        $harness = new AuthenticationTestTraitHarness('harness');

        $harness->testRefreshTokenWithBadRefreshToken();

        $this->assertSame([
            [
                'route' => ['name' => 'gesdinet_jwt_refresh_token'],
                'content' => ['refreshToken' => 'imfakerefreshtoken'],
                'withToken' => false,
            ],
        ], AuthenticationTestTraitHarness::$postCalls);
    }

    public function testLogoutPostsToLogoutRouteWithToken(): void
    {
        AuthenticationTestTraitHarness::queueEmptyResponse(Response::HTTP_NO_CONTENT);
        $harness = new AuthenticationTestTraitHarness('harness');

        $harness->testLogout();

        $this->assertSame([
            [
                'route' => ['name' => 'api_logout'],
                'content' => [],
                'withToken' => true,
            ],
        ], AuthenticationTestTraitHarness::$postCalls);
    }

    public function testInitExecuteSetupOnAllTestDisablesSetup(): void
    {
        AuthenticationTestTraitHarness::$executeSetupOnAllTest = true;

        AuthenticationTestTraitHarness::proxyInitExecuteSetupOnAllTest();

        $this->assertFalse(AuthenticationTestTraitHarness::$executeSetupOnAllTest);
    }
}

class AuthenticationTestTraitHarness extends TestCase
{
    use AuthenticationTestTrait;

    public const string USER_TEST_USERNAME = 'good-user';
    public const string USER_TEST_PASSWORD = 'good-password';

    public static ?bool $executeSetupOnAllTest = null;
    public static string $errorPrefix = 'core.error.';
    public static array $postCalls = [];
    public static array $checkedResponses = [];
    private static array $responses = [];

    public static function reset(): void
    {
        self::$executeSetupOnAllTest = null;
        self::$postCalls = [];
        self::$checkedResponses = [];
        self::$responses = [];
    }

    public static function queueJsonResponse(int $statusCode, array $data): void
    {
        $response = new Response(
            json_encode($data, JSON_THROW_ON_ERROR),
            $statusCode,
            ['Content-Type' => Format::JSON]
        );
        self::$responses[] = new ApiOutput($response, Format::JSON);
    }

    public static function queueEmptyResponse(int $statusCode): void
    {
        self::$responses[] = new ApiOutput(new Response('', $statusCode));
    }

    public static function httpPost(
        array|string $route,
        mixed $content = [],
        bool $withToken = true,
        string $formatIn = Format::JSON,
        string $formatOut = Format::JSON,
        array $extraHttpHeaders = [],
    ): ApiOutput {
        self::$postCalls[] = [
            'route' => $route,
            'content' => $content,
            'withToken' => $withToken,
        ];

        $response = array_shift(self::$responses);
        if (!$response instanceof ApiOutput) {
            throw new \RuntimeException('No API response queued for HTTP POST.');
        }

        return $response;
    }

    protected function checkAuthenticateResponse(array $response): void
    {
        self::$checkedResponses[] = $response;
    }

    public static function proxyInitExecuteSetupOnAllTest(): void
    {
        static::initExecuteSetupOnAllTest();
    }
}
