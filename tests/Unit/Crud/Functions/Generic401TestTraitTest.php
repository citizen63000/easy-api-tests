<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Crud\Functions\Generic401TestTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class Generic401TestTraitTest extends TestCase
{
    protected function setUp(): void
    {
        Generic401TraitHarness::reset();
    }

    public function testGet401RequestsRouteWithEmptyParamsAndWithoutAuthentication(): void
    {
        $harness = new Generic401TraitHarness('testGet401');

        $harness->testGet401();

        self::assertSame([[
            'route' => ['name' => 'test_entity_get', 'params' => []],
            'withAuthentication' => false,
        ]], Generic401TraitHarness::$httpGetCalls);
        self::assertSame(Response::HTTP_UNAUTHORIZED, Generic401TraitHarness::$lastApiOutput->getStatusCode());
        self::assertSame(['errors' => ['jwt_not_found']], Generic401TraitHarness::$lastApiOutput->getData());
    }
}

class Generic401TraitHarness extends TestCase
{
    use Generic401TestTrait;

    protected const string routeName = 'test_entity_get';

    public static array $httpGetCalls = [];
    public static ?ApiOutput $lastApiOutput = null;

    public static function reset(): void
    {
        self::$httpGetCalls = [];
        self::$lastApiOutput = null;
    }

    protected static function httpGet(array $route, bool $withAuthentication = true): ApiOutput
    {
        self::$httpGetCalls[] = ['route' => $route, 'withAuthentication' => $withAuthentication];

        $response = new Response(
            json_encode(['errors' => ['jwt_not_found']], JSON_THROW_ON_ERROR),
            Response::HTTP_UNAUTHORIZED
        );
        self::$lastApiOutput = new ApiOutput($response, 'application/json');

        return self::$lastApiOutput;
    }
}
