<?php

namespace EasyApiTests\Tests\Unit\Crud;

use EasyApiTests\Core\ApiOutput;
use EasyApiTests\Core\Format;
use EasyApiTests\Crud\CreateTestTrait;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class CreateTestTraitTest extends TestCase
{
    protected function setUp(): void
    {
        CreateTestTraitHarness::reset();
    }

    public function testCreateAndAuthenticationEntryPointsDelegateWithExactArguments(): void
    {
        $harness = new CreateTestTraitHarness('harness');

        $harness->testCreateWithAllFields();
        $harness->testCreateWithOnlyRequiredFields();
        $harness->testCreateWithoutAuthentication();
        $harness->testCreateWithoutRights();

        $this->assertSame([
            ['doTestCreate', ['createWithAllFields.json']],
            ['doTestCreate', ['createWithOnlyRequiredFields.json']],
            ['doTestCreateWithoutAuthentication', []],
            ['doTestCreateWithoutRight', []],
        ], CreateTestTraitHarness::$calls);
    }

    public function testCreateWithoutRequiredFieldsHandlesNumericAssociativeAndMultipleFields(): void
    {
        CreateTestTraitHarness::$requiredFields = [
            'title',
            'slug' => 'core.error.slug.custom',
            'body',
        ];
        CreateTestTraitHarness::$dataSent = [
            'title' => 'A title',
            'slug' => 'a-slug',
            'body' => 'A body',
            'published' => true,
        ];
        CreateTestTraitHarness::queueJsonResponse(Response::HTTP_UNPROCESSABLE_ENTITY, [
            'errors' => ['core.error.article.title.required'],
        ]);
        CreateTestTraitHarness::queueJsonResponse(Response::HTTP_UNPROCESSABLE_ENTITY, [
            'errors' => ['core.error.slug.custom'],
        ]);
        CreateTestTraitHarness::queueJsonResponse(Response::HTTP_UNPROCESSABLE_ENTITY, [
            'errors' => ['core.error.article.body.required'],
        ]);
        $harness = new CreateTestTraitHarness('harness');

        $harness->testCreateWithoutRequiredFields();

        $this->assertSame([
            ['createWithAllFields.json', 'Create'],
            ['createWithAllFields.json', 'Create'],
            ['createWithAllFields.json', 'Create'],
        ], CreateTestTraitHarness::$dataSentCalls);
        $this->assertSame([
            [
                'route' => ['name' => 'article_create'],
                'content' => ['slug' => 'a-slug', 'body' => 'A body', 'published' => true],
                'withToken' => true,
            ],
            [
                'route' => ['name' => 'article_create'],
                'content' => ['title' => 'A title', 'body' => 'A body', 'published' => true],
                'withToken' => true,
            ],
            [
                'route' => ['name' => 'article_create'],
                'content' => ['title' => 'A title', 'slug' => 'a-slug', 'published' => true],
                'withToken' => true,
            ],
        ], CreateTestTraitHarness::$postCalls);
    }

    public function testCreateWithoutRequiredFieldsSkipsWhenListIsEmpty(): void
    {
        $harness = new CreateTestTraitHarness('harness');

        try {
            $harness->testCreateWithoutRequiredFields();
            $this->fail('The empty required-field list should mark the test as skipped.');
        } catch (AssertionFailedError $exception) {
            $this->assertSame(
                'Cannot be tested : no required fields defined, please set static var requiredFields with required fields if necessary.',
                $exception->getMessage()
            );
        }

        $this->assertSame([], CreateTestTraitHarness::$dataSentCalls);
        $this->assertSame([], CreateTestTraitHarness::$postCalls);
    }

    public function testCreateWithoutRequiredFieldsAssertsTrueWhenConfiguredForEmptyList(): void
    {
        CreateTestTraitHarness::$assertTrueInsteadOfMarkSkipped = true;
        $harness = new CreateTestTraitHarness('harness');
        $initialAssertionCount = Assert::getCount();

        $harness->testCreateWithoutRequiredFields();

        $this->assertSame($initialAssertionCount + 1, Assert::getCount());
        $this->assertSame([], CreateTestTraitHarness::$dataSentCalls);
        $this->assertSame([], CreateTestTraitHarness::$postCalls);
    }
}

class CreateTestTraitHarness extends TestCase
{
    use CreateTestTrait;

    protected const string baseRouteName = 'article';
    protected const string entityClass = 'App\Entity\Article';

    public static array $requiredFields = [];
    public static bool $assertTrueInsteadOfMarkSkipped = false;
    public static string $errorPrefix = 'core.error.';
    public static array $dataSent = [];
    public static array $calls = [];
    public static array $dataSentCalls = [];
    public static array $postCalls = [];
    private static array $responses = [];

    public static function reset(): void
    {
        self::$requiredFields = [];
        self::$assertTrueInsteadOfMarkSkipped = false;
        self::$dataSent = [];
        self::$calls = [];
        self::$dataSentCalls = [];
        self::$postCalls = [];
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

    protected static function getRequiredFields(): array
    {
        return static::$requiredFields;
    }

    protected function getDataSent(string $filename, string $type, ?array $defaultContent = null): array
    {
        self::$dataSentCalls[] = \func_get_args();

        return self::$dataSent;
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

    protected function doTestCreate(string $filename, array $params = [], bool $testGetAfterCreate = true, ?string $userLogin = null): void
    {
        self::$calls[] = [__FUNCTION__, \func_get_args()];
    }

    protected function doTestCreateWithoutAuthentication(array $params = []): void
    {
        self::$calls[] = [__FUNCTION__, \func_get_args()];
    }

    protected function doTestCreateWithoutRight(array $params = [], ?string $userLogin = null): void
    {
        self::$calls[] = [__FUNCTION__, \func_get_args()];
    }
}
