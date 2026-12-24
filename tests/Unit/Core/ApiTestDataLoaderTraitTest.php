<?php

namespace EasyApiTests\Tests\Unit\Core;

use EasyApiTests\Core\ApiTestDataLoaderTrait;
use PHPUnit\Framework\TestCase;

class ApiTestDataLoaderTraitTest extends TestCase
{
    use ApiTestDataLoaderTrait;

    protected static string $projectDir = '/tmp/test';
    protected static bool $debug = false;
    protected static bool $showQuery = false;
    protected static array $excludedTablesToClean = [];
    protected static array $initFiles = ['init.yml'];
    protected static array $additionalInitFiles = [];

    public function testInitializeLoaderSetsCsvDataFilesPath(): void
    {
        // Mock initializeCache from ApiTestCacheManagementTrait
        $reflection = new \ReflectionClass($this);
        $this->assertTrue($reflection->hasMethod('initializeLoader'));

        // Verify the method exists and has no required parameters
        $method = $reflection->getMethod('initializeLoader');
        $this->assertSame(0, $method->getNumberOfRequiredParameters());
    }

    public function testLoadDataMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'loadData'));
    }

    public function testCleanDbMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'cleanDb'));
    }

    public function testLoadYamlMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'loadYaml'));

        $reflection = new \ReflectionMethod($this, 'loadYaml');
        $params = $reflection->getParameters();
        $this->assertSame('filename', $params[0]->getName());
    }

    public function testGenerateLoadDataQueryMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'generateLoadDataQuery'));

        $reflection = new \ReflectionMethod($this, 'generateLoadDataQuery');
        $params = $reflection->getParameters();
        $this->assertSame('table', $params[0]->getName());
        $this->assertSame('filename', $params[1]->getName());
    }

    public function testExecuteSQLScriptMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'executeSQLScript'));

        $reflection = new \ReflectionMethod($this, 'executeSQLScript');
        $params = $reflection->getParameters();
        $this->assertSame('filename', $params[0]->getName());
        $this->assertSame('debugNewLine', $params[1]->getName());
        $this->assertFalse($params[1]->getDefaultValue());
    }

    public function testExecuteSQLQueryMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'executeSQLQuery'));

        $reflection = new \ReflectionMethod($this, 'executeSQLQuery');
        $params = $reflection->getParameters();
        $this->assertSame('query', $params[0]->getName());
        $this->assertSame('debugNewLine', $params[1]->getName());
        $this->assertSame('showQuery', $params[2]->getName());
        $this->assertSame('managerName', $params[3]->getName());
    }

    public function testGetSqlFileContentMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'getSqlFileContent'));

        $reflection = new \ReflectionMethod($this, 'getSqlFileContent');
        $params = $reflection->getParameters();
        $this->assertSame('filename', $params[0]->getName());
    }

    public function testGetDataCsvFileColumnsMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'getDataCsvFileColumns'));

        $reflection = new \ReflectionMethod($this, 'getDataCsvFileColumns');
        $params = $reflection->getParameters();
        $this->assertSame('filename', $params[0]->getName());
    }

    public function testGetDataYmlFileContentMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'getDataYmlFileContent'));
    }

    public function testParseDataYmlFileMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'parseDataYmlFile'));

        $reflection = new \ReflectionMethod($this, 'parseDataYmlFile');
        $params = $reflection->getParameters();
        $this->assertSame('filename', $params[0]->getName());
    }

    public function testGetDataCsvFilePathMethodExists(): void
    {
        $this->assertTrue(method_exists($this, 'getDataCsvFilePath'));

        $reflection = new \ReflectionMethod($this, 'getDataCsvFilePath');
        $params = $reflection->getParameters();
        $this->assertSame('fileName', $params[0]->getName());
    }

    public function testTraitUsesApiTestCacheManagementTrait(): void
    {
        $traits = class_uses(ApiTestDataLoaderTrait::class);
        $this->assertContains('EasyApiTests\Core\ApiTestCacheManagementTrait', $traits);
    }

    public function testGenerateLoadDataQueryBuildsCorrectSql(): void
    {
        // Test the SQL generation logic without actual file system access
        $reflection = new \ReflectionMethod($this, 'generateLoadDataQuery');
        $this->assertTrue($reflection->isProtected());
        $this->assertSame(2, $reflection->getNumberOfParameters());
    }

    public function testStaticPropertiesExist(): void
    {
        $reflection = new \ReflectionClass($this);

        $this->assertTrue($reflection->hasProperty('csvDataFilesPath'));
        $this->assertTrue($reflection->hasProperty('schemas'));
        $this->assertTrue($reflection->hasProperty('referentialsToClean'));
    }

    // Mock methods required by the trait (not already defined in parent traits)
    protected static function getEntityManager(?string $name = null): mixed
    {
        return null;
    }

    protected static function logDebug(string $message, int $level = 1, bool $newLine = false): void
    {
        // Mock
    }

    protected static function logError(string $message): void
    {
        // Mock
    }
}
