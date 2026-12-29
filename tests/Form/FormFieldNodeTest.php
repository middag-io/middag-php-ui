<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Form;

use InvalidArgumentException;
use Middag\Ui\Form\Contract\FormSchemaNodeInterface;
use Middag\Ui\Form\FormFieldNode;
use Middag\Ui\Shared\Enum\FormComponent;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;

/**
 * @internal
 */
#[CoversClass(FormFieldNode::class)]
final class FormFieldNodeTest extends TestCase
{
    use ValidatesAgainstSchema;

    #[Test]
    public function testIsReadonlyNode(): void
    {
        $ref = new ReflectionClass(FormFieldNode::class);

        self::assertTrue($ref->isReadOnly());
        self::assertTrue($ref->implementsInterface(FormSchemaNodeInterface::class));
    }

    #[Test]
    public function testSerializesNodeShape(): void
    {
        $payload = (new FormFieldNode('email', FormComponent::Email, [
            'label' => 'Email',
            'required' => true,
        ]))->jsonSerialize();

        self::assertSame('field', $payload['kind']);
        self::assertSame('email', $payload['key']);
        self::assertSame('email', $payload['component']);
        self::assertEquals((object) ['label' => 'Email', 'required' => true], $payload['props']);
    }

    #[Test]
    public function testExistingShapeIsByteIdentical(): void
    {
        $json = json_encode(new FormFieldNode('email', FormComponent::Email, ['label' => 'Email', 'required' => true]), JSON_THROW_ON_ERROR);

        self::assertSame('{"kind":"field","key":"email","component":"email","props":{"label":"Email","required":true}}', $json);
    }

    #[Test]
    public function testRichtextTimeAndAutocompleteSerializeAndValidate(): void
    {
        $nodes = [
            new FormFieldNode('body', FormComponent::Richtext, ['label' => 'Body', 'required' => false]),
            new FormFieldNode('at', FormComponent::Time, ['label' => 'At', 'required' => false]),
            new FormFieldNode('city', FormComponent::Autocomplete, [
                'label' => 'City',
                'required' => false,
                'options' => [['value' => 'a', 'label' => 'A']],
            ]),
        ];

        foreach ($nodes as $node) {
            $payload = $node->jsonSerialize();
            self::assertSame($node->component->value, $payload['component']);
            $this->assertValidAgainst('FormFieldNode', $node);
        }
    }

    #[Test]
    public function testDurationAcceptsUnitsAndDefaultUnit(): void
    {
        $this->assertValidAgainst('FormFieldNode', new FormFieldNode('timeout', FormComponent::Duration, [
            'label' => 'Timeout',
            'required' => false,
        ]));
        $this->assertValidAgainst('FormFieldNode', new FormFieldNode('timeout', FormComponent::Duration, [
            'label' => 'Timeout',
            'required' => false,
            'units' => [60, 3600, 86400],
            'defaultUnit' => 3600,
        ]));
    }

    #[Test]
    public function testDurationRejectsEmptyOrNonPositiveUnits(): void
    {
        $this->assertInvalidAgainst('FormFieldNode', new FormFieldNode('timeout', FormComponent::Duration, [
            'label' => 'Timeout',
            'units' => [],
        ]));
        $this->assertInvalidAgainst('FormFieldNode', new FormFieldNode('timeout', FormComponent::Duration, [
            'label' => 'Timeout',
            'units' => [0],
        ]));
        $this->assertInvalidAgainst('FormFieldNode', new FormFieldNode('timeout', FormComponent::Duration, [
            'label' => 'Timeout',
            'defaultUnit' => 0,
        ]));
    }

    #[Test]
    public function testUsesEnumValueForComponent(): void
    {
        $payload = (new FormFieldNode('range', FormComponent::DateRange, ['label' => 'When']))->jsonSerialize();

        self::assertSame('date_range', $payload['component']);
    }

    /** @param array<string, mixed> $props */
    #[Test]
    #[DataProvider('propsWithNoLabel')]
    public function aFieldWithNoLabelIsRefusedByItsKey(array $props): void
    {
        foreach (FormComponent::cases() as $component) {
            if ($component === FormComponent::Hidden || $component === FormComponent::Static) {
                continue;
            }

            try {
                new FormFieldNode('tax_id', $component, $props);
                self::fail(sprintf('A field "%s" with no label was accepted.', $component->value));
            } catch (InvalidArgumentException $exception) {
                self::assertStringStartsWith('Form field "tax_id" label is empty.', $exception->getMessage());
            }
        }
    }

    /** @param array<string, mixed> $props */
    #[Test]
    #[DataProvider('propsWithNoLabel')]
    public function aHiddenOrAStaticFieldMayGoWithoutALabelAndPassesTheSchema(array $props): void
    {
        foreach ([FormComponent::Hidden, FormComponent::Static] as $component) {
            $node = new FormFieldNode('tax_id', $component, $props);

            self::assertValidAgainst('FormFieldNode', $node);
            self::assertSame(['label' => $props['label'] ?? ''], $node->props);
        }
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function propsWithNoLabel(): iterable
    {
        yield 'no label' => [[]];

        yield 'null' => [['label' => null]];

        yield 'empty' => [['label' => '']];

        yield 'blank' => [['label' => " \n"]];
    }

    #[Test]
    #[DataProvider('labelsOfAnotherKind')]
    public function aLabelThatIsNotATextOrATranslationIsRefused(mixed $label, string $message): void
    {
        foreach (FormComponent::cases() as $component) {
            try {
                new FormFieldNode('tax_id', $component, ['label' => $label]);
                self::fail(sprintf('The label was accepted in "%s".', $component->value));
            } catch (InvalidArgumentException $exception) {
                self::assertStringStartsWith('Form field "tax_id" label is ' . $message, $exception->getMessage());
            }
        }
    }

    /** @return iterable<string, array{mixed, string}> */
    public static function labelsOfAnotherKind(): iterable
    {
        yield 'false' => [false, 'a text or a Translatable, bool given.'];

        yield 'zero' => [0, 'a text or a Translatable, int given.'];

        yield 'an object' => [new stdClass(), 'a text or a Translatable, stdClass given.'];

        $translation = 'a translation with a "key" that is not empty';

        yield 'an empty list' => [[], $translation];

        yield 'a translation with no domain' => [['key' => 'tax_id'], $translation];

        yield 'a translation with an empty key' => [['key' => ' ', 'domain' => 'orders'], $translation];

        yield 'a translation with one member more' => [['key' => 'tax_id', 'domain' => 'orders', 'component' => 'orders'], $translation];
    }

    #[Test]
    public function aFieldTakesATranslationAsItsLabel(): void
    {
        $label = new Translatable('tax_id', 'orders');

        foreach ([$label, $label->jsonSerialize(), ['key' => 'tax_id', 'domain' => '', 'params' => ['name' => 'Ada']]] as $given) {
            $node = new FormFieldNode('tax_id', FormComponent::Text, ['label' => $given]);

            self::assertValidAgainst('FormFieldNode', $node);
            self::assertSame($given, $node->props['label']);
        }
    }

    #[Test]
    public function testJsonSchemaIsADiscriminatedUnion(): void
    {
        $schema = FormFieldNode::jsonSchema();

        self::assertArrayHasKey('oneOf', $schema);
        self::assertIsArray($schema['oneOf']);
        // 23 closed branches mirroring the @middag-io/react field interfaces.
        self::assertCount(25, $schema['oneOf']);
    }

    #[Test]
    public function testValueFormatBranchesCarryADescription(): void
    {
        $described = [];
        foreach (FormFieldNode::jsonSchema()['oneOf'] as $branch) {
            if (!isset($branch['description'])) {
                continue;
            }

            self::assertIsString($branch['description']);
            self::assertNotSame('', $branch['description']);
            $component = $branch['properties']['component'];
            $described[] = $component['const'] ?? implode('|', $component['enum']);
        }

        self::assertSame(['duration', 'date_range', 'richtext|time', 'autocomplete'], $described);
    }

    #[Test]
    public function testNumericBranchesKeepAllOfAndDateBranchKeepsRef(): void
    {
        $props = [];
        foreach (FormFieldNode::jsonSchema()['oneOf'] as $branch) {
            $component = $branch['properties']['component'];
            $props[implode('|', $component['enum'] ?? [$component['const']])] = $branch['properties']['props'];
        }

        // int, float and slider keep the allOf shape published in 2.0.0-rc.7.
        foreach (['int|float', 'slider'] as $name) {
            self::assertSame(['$ref' => '#/$defs/FieldPropsBase'], $props[$name]['allOf'][0]);
        }

        // date|datetime keep the published `$ref` and add the hints beside it (schema compat gate).
        self::assertSame('#/$defs/FieldPropsBase', $props['date|datetime']['$ref']);
        self::assertArrayNotHasKey('allOf', $props['date|datetime']);
        self::assertSame(['min', 'max', 'step'], array_keys($props['date|datetime']['properties']));
    }
}
