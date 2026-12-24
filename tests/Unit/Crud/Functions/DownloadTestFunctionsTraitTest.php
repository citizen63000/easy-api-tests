<?php

namespace EasyApiTests\Tests\Unit\Crud\Functions;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Crud\Functions\DownloadTestFunctionsTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class DownloadTestFunctionsTraitTest extends TestCase
{
    use DownloadTestFunctionsTrait;

    protected const string baseRouteName = 'test_entity';
    protected const string entityClass = 'App\Entity\TestEntity';
    protected const string identifier = 'id';
    protected const string defaultEntityId = '1';

    public function testDoTestDownloadMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'doTestDownload'));
    }

    public function testDoTestGenericDownloadMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'doTestGenericDownload'));
    }

    public function testGetDownloadRouteName(): void
    {
        $this->assertSame('test_entity_download', static::getDownloadRouteName());
    }

    public function testDoTestDownloadMethodSignature(): void
    {
        $reflection = new \ReflectionMethod($this, 'doTestDownload');
        $params = $reflection->getParameters();

        $this->assertSame('id', $params[0]->getName());
        $this->assertSame('filename', $params[1]->getName());
        $this->assertSame('folder', $params[2]->getName());
        $this->assertSame('userLogin', $params[3]->getName());

        $this->assertTrue($params[0]->isDefaultValueAvailable());
        $this->assertNull($params[0]->getDefaultValue());
    }

    public function testDoTestGenericDownloadMethodSignature(): void
    {
        $reflection = new \ReflectionMethod($this, 'doTestGenericDownload');
        $params = $reflection->getParameters();

        $this->assertSame('params', $params[0]->getName());
        $this->assertSame('filename', $params[1]->getName());
        $this->assertSame('folder', $params[2]->getName());
        $this->assertSame('userLogin', $params[3]->getName());

        $this->assertSame([], $params[0]->getDefaultValue());
    }

    public function testTraitUsesCrudFunctionsTestTrait(): void
    {
        $traits = class_uses(DownloadTestFunctionsTrait::class);
        $this->assertContains('EasyApiTests\Crud\Functions\CrudFunctionsTestTrait', $traits);
    }

    // Mock methods
    protected static function httpGetWithLogin(array $route, ?string $userLogin): ApiOutput
    {
        $response = new Response('file content', Response::HTTP_OK);
        $response->headers->set('Content-Transfer-Encoding', 'binary');
        $response->headers->set('Content-Disposition', 'attachment; filename="test.pdf"');
        return new ApiOutput($response);
    }

    protected static function getDownloadRouteName(): string
    {
        return static::baseRouteName.'_download';
    }
}
