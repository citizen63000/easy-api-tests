<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Crud\Functions\AuthenticationTestFunctionsTrait;
use Namshi\JOSE\JWS;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ContainerInterface;

class AuthenticationTestFunctionsTraitTest extends TestCase
{
    use AuthenticationTestFunctionsTrait;

    private const int TOKEN_TTL = 3600;
    private const string SIGNING_KEY = 'easy-api-tests-authentication-secret';

    protected static function getContainer(): ContainerInterface
    {
        static $container = null;

        if (null === $container) {
            $container = new Container();
            $container->setParameter('jwt_token_ttl', self::TOKEN_TTL);
        }

        return $container;
    }

    public function testCheckAuthenticateResponseAcceptsValidSignedJws(): void
    {
        $issuedAt = 1700000000;
        $payload = [
            'iat' => $issuedAt,
            'exp' => $issuedAt + self::TOKEN_TTL,
            'sub' => 'user-123',
        ];
        $token = self::createSignedJws($payload);

        $loadedJws = JWS::load($token);
        $this->assertTrue($loadedJws->verify(self::SIGNING_KEY, 'HS256'));

        $this->checkAuthenticateResponse([
            'token' => $token,
            'refreshToken' => 'refresh-token-value',
        ]);

        $this->assertSame($payload, $loadedJws->getPayload());
        $this->assertSame(self::TOKEN_TTL, $payload['exp'] - $payload['iat']);
    }

    public function testCheckAuthenticateResponseRequiresToken(): void
    {
        $this->expectException(AssertionFailedError::class);

        $this->checkAuthenticateResponse([
            'refreshToken' => 'refresh-token-value',
        ]);
    }

    public function testCheckAuthenticateResponseRequiresRefreshToken(): void
    {
        $issuedAt = 1700000000;

        $this->expectException(AssertionFailedError::class);

        $this->checkAuthenticateResponse([
            'token' => self::createSignedJws([
                'iat' => $issuedAt,
                'exp' => $issuedAt + self::TOKEN_TTL,
            ]),
        ]);
    }

    public function testCheckAuthenticateResponseRejectsInvalidToken(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('is an invalid JWS');

        $this->checkAuthenticateResponse([
            'token' => 'not-a-valid-jws',
            'refreshToken' => 'refresh-token-value',
        ]);
    }

    public function testCheckPayloadContentValidatesRealTtl(): void
    {
        $issuedAt = 1700000000;
        $payload = [
            'iat' => $issuedAt,
            'exp' => $issuedAt + self::TOKEN_TTL,
        ];

        $this->checkPayloadContent($payload);

        $this->assertSame(self::TOKEN_TTL, $payload['exp'] - $payload['iat']);
    }

    public function testCheckPayloadContentRequiresIat(): void
    {
        $this->expectException(AssertionFailedError::class);

        $this->checkPayloadContent([
            'exp' => 1700000000 + self::TOKEN_TTL,
        ]);
    }

    public function testCheckPayloadContentRequiresExp(): void
    {
        $this->expectException(AssertionFailedError::class);

        $this->checkPayloadContent([
            'iat' => 1700000000,
        ]);
    }

    public function testCheckPayloadContentRejectsWrongExpiration(): void
    {
        $this->expectException(AssertionFailedError::class);

        $this->checkPayloadContent([
            'iat' => 1700000000,
            'exp' => 1700000000 + (2 * self::TOKEN_TTL),
        ]);
    }

    private static function createSignedJws(array $payload): string
    {
        $jws = new JWS(['typ' => 'JWT', 'alg' => 'HS256']);
        $jws->setPayload($payload);
        $jws->sign(self::SIGNING_KEY);

        return $jws->getTokenString();
    }
}
