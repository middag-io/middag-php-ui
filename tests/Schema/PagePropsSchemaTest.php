<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      Michael Meneses <michael@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Schema;

use Middag\Ui\Page\PageBuilder;
use Middag\Ui\Page\PageProps;
use Middag\Ui\Schema\SchemaRegistry;
use Middag\Ui\Shared\Enum\HttpMethod;
use Middag\Ui\Table\CrudBuilder;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Errors\ValidationError;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The page props (`contract`, `overlay`, `help`, `inspector`,
 * `editablePanel`) are a published schema root: `schema/page-props.json`.
 * The props the library builds with `toProps()` validate against the
 * committed file, and the typed slots stay strict.
 *
 * @internal
 */
#[CoversClass(PageProps::class)]
#[CoversClass(SchemaRegistry::class)]
final class PagePropsSchemaTest extends TestCase
{
    private const string PUBLISHED_SCHEMA = __DIR__ . '/../../schema/page-props.json';

    #[Test]
    public function theRegistryPublishesPagePropsAsARoot(): void
    {
        $bundles = SchemaRegistry::bundles();

        self::assertArrayHasKey('page-props.json', $bundles);
        self::assertSame('#/$defs/PageProps', $bundles['page-props.json']['$ref']);
        self::assertSame(PageProps::class, SchemaRegistry::types()['PageProps'] ?? null);
        self::assertSame(SchemaRegistry::defs(), $bundles['page-props.json']['$defs']);
    }

    #[Test]
    public function theCommittedFileMatchesTheRegistry(): void
    {
        self::assertFileExists(self::PUBLISHED_SCHEMA);
        self::assertSame(
            json_encode(SchemaRegistry::pageProps(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n",
            file_get_contents(self::PUBLISHED_SCHEMA),
        );
    }

    #[Test]
    public function minimalPropsFromThePageBuilderValidate(): void
    {
        $this->assertValid(PageBuilder::page('orders.index')->title('Orders')->toProps());
    }

    #[Test]
    public function propsWithEverySlotFromThePageBuilderValidate(): void
    {
        $props = PageBuilder::page('orders.create')
            ->title('New order')
            ->overlay()
            ->help('Creating an order', 'Fill in the details below.')
            ->inspector('/api/products/{id}', 480)
            ->editablePanel('/orders/{id}/panel', '/orders/{id}', HttpMethod::Patch, 400)
            ->toProps();

        self::assertSame(['contract', 'overlay', 'help', 'inspector', 'editablePanel'], array_keys($props));
        $this->assertValid($props);
    }

    #[Test]
    public function helpWithALearnMoreLinkValidates(): void
    {
        $this->assertValid(PageBuilder::page('p')->help('Title', 'Body', 'https://example.test/docs')->toProps());
    }

    #[Test]
    public function propsFromTheCrudBuilderValidate(): void
    {
        foreach (['index', 'create', 'edit', 'show'] as $action) {
            $this->assertValid(CrudBuilder::for('App\Agent', 'agents')->toProps($action));
        }
    }

    #[Test]
    public function aHostMayMergeItsOwnProps(): void
    {
        $props = PageBuilder::page('p')->toProps() + ['locale' => 'en', 'csrf_token' => 'token'];

        $this->assertValid($props);
    }

    #[Test]
    public function aPageMetaSubclassMayAddKeysToTheMeta(): void
    {
        $contract = json_decode((string) json_encode(PageBuilder::page('p')->title('Users')->build()), true);
        self::assertIsArray($contract);
        self::assertIsArray($contract['page']);
        $contract['page'] += ['icon' => 'user', 'badge' => ['label' => 'New'], 'favoritable' => true];

        $this->assertValid(['contract' => $contract]);

        $contract['page']['title'] = ['not' => 'a label'];
        $this->assertInvalid(['contract' => $contract]);
    }

    #[Test]
    public function theTypedSlotsStayStrict(): void
    {
        $contract = json_decode((string) json_encode(PageBuilder::page('p')->build()), true);

        $this->assertInvalid(['overlay' => true]);
        $this->assertInvalid(['contract' => $contract, 'overlay' => 'yes']);
        $this->assertInvalid(['contract' => $contract, 'help' => ['title' => 'Title']]);
        $this->assertInvalid(['contract' => $contract, 'help' => ['title' => 'Title', 'body' => 'Body', 'extra' => 1]]);
        $this->assertInvalid(['contract' => $contract, 'inspector' => ['width' => 300]]);
        $this->assertInvalid(['contract' => ['version' => '2']]);
    }

    /**
     * @param array<string, mixed> $props
     */
    private function assertValid(array $props): void
    {
        $result = (new Validator())->validate($this->asData($props), $this->publishedSchema());

        if (!$result->isValid()) {
            $error = $result->error();
            $formatted = $error instanceof ValidationError ? (new ErrorFormatter())->format($error) : [];
            self::fail('The props do not validate against schema/page-props.json:' . "\n"
                . json_encode($formatted, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }

        self::assertTrue($result->isValid());
    }

    /**
     * @param array<string, mixed> $props
     */
    private function assertInvalid(array $props): void
    {
        self::assertFalse((new Validator())->validate($this->asData($props), $this->publishedSchema())->isValid());
    }

    private function asData(mixed $value): mixed
    {
        return json_decode((string) json_encode($value));
    }

    private function publishedSchema(): mixed
    {
        return json_decode((string) file_get_contents(self::PUBLISHED_SCHEMA));
    }
}
