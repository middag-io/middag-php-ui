<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Schema;

use Middag\Ui\Block\BlockBuilder;
use Middag\Ui\Block\ChartSeries;
use Middag\Ui\Block\EmptyStateBlockData;
use Middag\Ui\Block\LinkGroupItem;
use Middag\Ui\Block\LinkStatusItem;
use Middag\Ui\Block\MetricCardBlockData;
use Middag\Ui\Form\FormHeaderNode;
use Middag\Ui\Page\PageBuilder;
use Middag\Ui\Schema\SchemaRegistry;
use Middag\Ui\Shared\Enum\ChartType;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * A text that the author of the page writes takes a translation key wherever
 * it is: the schema has no label that is only a string.
 *
 * @internal
 */
#[CoversClass(ChartSeries::class)]
#[CoversClass(EmptyStateBlockData::class)]
#[CoversClass(FormHeaderNode::class)]
#[CoversClass(LinkGroupItem::class)]
#[CoversClass(LinkStatusItem::class)]
#[CoversClass(MetricCardBlockData::class)]
final class LabelTest extends TestCase
{
    use ValidatesAgainstSchema;

    /** The keys that hold a text written by the author of the page. */
    private const array LABEL_KEYS = ['label', 'title', 'description', 'placeholder', 'searchPlaceholder', 'helpText', 'tooltip', 'patternMessage', 'body', 'confirmLabel', 'cancelLabel', 'message'];

    /** The ones that are a string on purpose, each with its reason. */
    private const array ONLY_STRINGS = [
        '$defs/FieldMessage/message' => 'the resolved text of a message that carries its own key and domain',
        '$defs/FormFieldDocumentMask/placeholder' => 'a mask, not a sentence',
        '$defs/ActionGridBlockData/flash/message' => 'the result of a request, already resolved by the server',
    ];

    #[Test]
    public function everyLabelOfTheSchemaTakesATranslation(): void
    {
        $strings = [];
        $walk = static function (array $node, string $path) use (&$walk, &$strings): void {
            foreach ($node as $key => $value) {
                if (!is_array($value)) {
                    continue;
                }

                $transparent = is_int($key) || in_array($key, ['properties', 'oneOf', 'anyOf', 'allOf', 'items'], true);
                $here = $transparent ? $path : $path . '/' . $key;

                if (in_array($key, self::LABEL_KEYS, true) && in_array('string', (array) ($value['type'] ?? []), true)) {
                    $strings[ltrim($here, '/')] = true;
                }

                $walk($value, $here);
            }
        };
        $walk(SchemaRegistry::pageProps(), '');

        self::assertSame(array_keys(self::ONLY_STRINGS), array_keys($strings));
    }

    #[Test]
    public function theBuildersKeepTheTranslationOfEachLabel(): void
    {
        $label = new Translatable('orders', 'local_x');
        $wire = ['key' => 'orders', 'domain' => 'local_x'];

        $page = PageBuilder::page('home')
            ->help($label, $label)
            ->region('content', [
                BlockBuilder::metricCard('m', 3, $label),
                BlockBuilder::emptyState('e', description: $label, cta: $label, ctaHref: '/new', ctaSecondary: ['label' => $label, 'href' => '/help']),
                BlockBuilder::linkList('l', [['label' => $label, 'href' => '/a', 'description' => $label]]),
                BlockBuilder::chart('c', ChartType::Bar, [new ChartSeries('n', $label)], 'month', [['month' => 'Jan', 'n' => 1]]),
                BlockBuilder::denseTable('t', [['key' => 'courses', 'label' => $label, 'variant' => 'link_status']], [
                    ['courses' => [['label' => $label, 'status' => ['label' => $label, 'tone' => 'neutral']]]],
                ]),
            ])
            ->build();

        $payload = json_decode((string) json_encode($page), true);
        [$metric, $empty, $links, $chart, $table] = $payload['layout']['regions']['content'];

        self::assertValidAgainst('PageContract', $payload);
        self::assertSame(['title' => $wire, 'body' => $wire], $payload['help']);
        self::assertSame($wire, $metric['data']['label']);
        self::assertSame([$wire, $wire, $wire], [$empty['data']['description'], $empty['data']['cta']['label'], $empty['data']['ctaSecondary']['label']]);
        self::assertSame([$wire, $wire], [$links['data']['items'][0]['label'], $links['data']['items'][0]['description']]);
        self::assertSame($wire, $chart['data']['series'][0]['label']);
        self::assertSame($wire, $table['data']['columns'][0]['label']);
        self::assertSame($wire, $table['data']['rows'][0]['courses'][0]['status']['label']);
        self::assertSame($wire, (new FormHeaderNode($label))->jsonSerialize()['label']);
    }
}
