<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Block;

use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\Region\Contract\RegionBuilderInterface;
use Middag\Ui\Region\RegionBuilder;
use Middag\Ui\Shared\Enum\ChartType;
use Middag\Ui\Shared\ValueObject\Translatable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;

/**
 * The optional `$title` of every block method: same name, same last position
 * and same type in BlockBuilder, RegionBuilder and RegionBuilderInterface, and
 * no other parameter moved or renamed since the last published tag.
 *
 * @internal
 */
#[CoversClass(BlockBuilder::class)]
#[CoversClass(RegionBuilder::class)]
final class BlockTitleParameterTest extends TestCase
{
    /**
     * Parameter lists of the block methods at the last published tag (the region builder and its
     * interface carried the same lists). `emptyState` already ended with `$title`. The label of
     * `metricCard` and the texts of `emptyState` have since been widened to take a Translatable.
     */
    private const array PREVIOUS_PARAMETERS = [
        'denseTable' => 'string $key, array $columns, array $rows = [], array $data = [], array $meta = []',
        'formPanel' => "string \$key, string \$action, string \$method = 'POST', array \$schema = [], array \$values = [], ?array \$steps = null, array \$data = []",
        'detailPanel' => 'string $key, array $sections, array $data = []',
        'metricCard' => 'string $key, mixed $value, Translatable|string $label, ?string $delta = null, ?string $icon = null, ?string $href = null, ?string $deltaDirection = null',
        'emptyState' => "string \$key, string \$variant = 'first_use', Translatable|string|null \$description = null, Translatable|string|null \$cta = null, ?string \$icon = null, ?string \$ctaHref = null, ?array \$ctaSecondary = null, Translatable|string|null \$title = null",
        'statusStrip' => 'string $key, array $items, ?Tone $tone = null, float|int|null $score = null',
        'activityTimeline' => 'string $key, array $groups, bool $hasMore = false, ?string $loadMoreHref = null, ?int $limit = null',
        'markdownPanel' => 'string $key, string $content, ?int $maxHeight = null',
        'cardGrid' => 'string $key, array $columns, array $rows = [], ?string $variant = null, array $data = []',
        'actionGrid' => 'string $key, array $items, ?array $flash = null',
        'linkList' => 'string $key, array $items',
        'chart' => 'string $key, ChartType $type, array $series, string $categoryKey, array $data, array $options = []',
        'tabs' => 'string $key, array $tabs, ?string $defaultTab = null',
    ];

    #[Test]
    public function testTheCaseListCoversEveryBlockMethod(): void
    {
        self::assertSame(array_keys(self::PREVIOUS_PARAMETERS), array_keys(self::blockMethods()));

        // Every public static factory of BlockBuilder is a block method.
        $factories = array_map(
            static fn (ReflectionMethod $m): string => $m->getName(),
            (new ReflectionClass(BlockBuilder::class))->getMethods(ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_STATIC),
        );
        self::assertEqualsCanonicalizing(array_keys(self::PREVIOUS_PARAMETERS), $factories);
        self::assertCount(13, $factories);
    }

    #[Test]
    #[DataProvider('blockMethodNames')]
    public function testTitleIsTheLastOptionalParameterInAllThreeSurfaces(string $method): void
    {
        foreach ([BlockBuilder::class, RegionBuilder::class, RegionBuilderInterface::class] as $class) {
            $parameters = (new ReflectionMethod($class, $method))->getParameters();
            $last = end($parameters);

            self::assertNotFalse($last, sprintf('%s::%s() has no parameters.', $class, $method));
            self::assertSame('title', $last->getName(), sprintf('%s::%s() must end with $title.', $class, $method));
            self::assertTrue($last->isOptional(), sprintf('%s::%s() $title must be optional.', $class, $method));
            self::assertNull($last->getDefaultValue(), sprintf('%s::%s() $title must default to null.', $class, $method));
            self::assertSame([Translatable::class, 'null', 'string'], $this->typeNames($last->getType()), sprintf('%s::%s() $title must be string|Translatable|null.', $class, $method));
        }
    }

    #[Test]
    #[DataProvider('blockMethodNames')]
    public function testOtherParametersMatchThePreviousSignature(string $method): void
    {
        foreach ([BlockBuilder::class, RegionBuilder::class, RegionBuilderInterface::class] as $class) {
            $parameters = (new ReflectionMethod($class, $method))->getParameters();

            // The only addition since that tag is the trailing $title (emptyState already had it).
            $expected = self::PREVIOUS_PARAMETERS[$method];
            if (!str_contains($expected, '$title')) {
                $expected .= ($expected === '' ? '' : ', ') . 'Translatable|string|null $title = null';
            }

            $rendered = array_map($this->renderParameter(...), $parameters);

            self::assertSame($expected, implode(', ', $rendered), sprintf('%s::%s() parameters moved or were renamed.', $class, $method));
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function blockMethodNames(): array
    {
        return array_map(static fn (array $case): array => [$case[0]], self::blockMethods());
    }

    /**
     * @param list<mixed> $arguments
     */
    #[Test]
    #[DataProvider('blockMethods')]
    public function testBlockBuilderSerializesTheTitle(string $method, array $arguments, string $type): void
    {
        $this->assertTitleSerialization(BlockBuilder::$method(...$arguments), BlockBuilder::$method(...$arguments, title: 'Heading'), BlockBuilder::$method(...$arguments, title: Translatable::of('heading', 'plugin', ['n' => 3])), $method, $type);
    }

    /**
     * @param list<mixed> $arguments
     */
    #[Test]
    #[DataProvider('blockMethods')]
    public function testRegionBuilderSerializesTheTitle(string $method, array $arguments, string $type): void
    {
        $block = static fn (string|Translatable|null $title): BlockDescriptor => self::firstBlock((new RegionBuilder())->{$method}(...$arguments, title: $title));

        $this->assertTitleSerialization($block(null), $block('Heading'), $block(Translatable::of('heading', 'plugin', ['n' => 3])), $method, $type);
    }

    /**
     * Minimal valid arguments (before `$title`) per block method.
     *
     * @return array<string, array{string, list<mixed>, string}>
     */
    public static function blockMethods(): array
    {
        return [
            'denseTable' => ['denseTable', ['t', [['key' => 'name']], [['name' => 'a']]], 'dense_table'],
            'formPanel' => ['formPanel', ['f', '/save'], 'form_panel'],
            'detailPanel' => ['detailPanel', ['d', []], 'detail_panel'],
            'metricCard' => ['metricCard', ['m', 5, 'Users'], 'metric_card'],
            'emptyState' => ['emptyState', ['e'], 'empty_state'],
            'statusStrip' => ['statusStrip', ['s', []], 'status_strip'],
            'activityTimeline' => ['activityTimeline', ['a', []], 'activity_timeline'],
            'markdownPanel' => ['markdownPanel', ['md', '# Hi'], 'markdown_panel'],
            'cardGrid' => ['cardGrid', ['c', [], []], 'card_grid'],
            'actionGrid' => ['actionGrid', ['ag', []], 'action_grid'],
            'linkList' => ['linkList', ['l', []], 'link_list'],
            'chart' => ['chart', ['ch', ChartType::Line, [], 'x', []], 'chart'],
            'tabs' => ['tabs', ['tb', []], 'tabs'],
        ];
    }

    #[Test]
    public function testRegionBuilderKeepsPositionalArgumentsWorking(): void
    {
        $block = self::firstBlock((new RegionBuilder())->metricCard('m', 5, 'Users', '+1', 'users', '/users', 'positive', 'Heading'));

        self::assertSame('Heading', $block->jsonSerialize()['title']);
        self::assertSame('/users', $block->data['href']);
    }

    private static function firstBlock(RegionBuilder $region): BlockDescriptor
    {
        $block = $region->all()[0];
        self::assertInstanceOf(BlockDescriptor::class, $block);

        return $block;
    }

    private function assertTitleSerialization(BlockDescriptor $without, BlockDescriptor $withText, BlockDescriptor $withTranslatable, string $method, string $type): void
    {
        self::assertSame($type, $without->type, $method);

        self::assertArrayNotHasKey('title', $without->jsonSerialize(), sprintf('%s() without a title must omit the key.', $method));
        self::assertSame('Heading', $withText->jsonSerialize()['title'], $method);
        self::assertSame(
            ['key' => 'heading', 'domain' => 'plugin', 'params' => ['n' => 3]],
            $withTranslatable->jsonSerialize()['title'],
            $method,
        );

        // The title does not leak into the payload.
        self::assertEquals($without->data, $withText->data, $method);
        self::assertSame($without->meta, $withText->meta, $method);
    }

    /**
     * @return list<string>
     */
    private function typeNames(?ReflectionType $type): array
    {
        $names = $type instanceof ReflectionUnionType
            ? array_map(static fn (ReflectionNamedType $t): string => $t->getName(), $type->getTypes())
            : ($type instanceof ReflectionNamedType ? [$type->getName()] : []);
        sort($names);

        return $names;
    }

    private function renderParameter(ReflectionParameter $parameter): string
    {
        $type = $parameter->getType();
        $rendered = $type instanceof ReflectionType ? $this->renderType($type) . ' ' : '';
        $rendered .= '$' . $parameter->getName();

        if ($parameter->isDefaultValueAvailable()) {
            $default = $parameter->getDefaultValue();
            $rendered .= ' = ' . match (true) {
                $default === [] => '[]',
                $default === null => 'null',
                is_bool($default) => $default ? 'true' : 'false',
                default => var_export($default, true),
            };
        }

        return $rendered;
    }

    private function renderType(ReflectionType $type): string
    {
        if ($type instanceof ReflectionUnionType) {
            // Reflection does not keep the declared order of a union: sort the
            // members, `null` last, so the literal above stays readable.
            $names = array_map(
                static fn (ReflectionNamedType $t): string => $t->isBuiltin() ? $t->getName() : substr(strrchr($t->getName(), '\\') ?: '\\' . $t->getName(), 1),
                $type->getTypes(),
            );
            usort($names, static fn (string $a, string $b): int => [$a === 'null', $a] <=> [$b === 'null', $b]);

            return implode('|', $names);
        }

        \assert($type instanceof ReflectionNamedType);
        $name = $type->isBuiltin() ? $type->getName() : substr(strrchr($type->getName(), '\\') ?: '\\' . $type->getName(), 1);

        return ($type->allowsNull() && $name !== 'mixed' && $name !== 'null' ? '?' : '') . $name;
    }
}
