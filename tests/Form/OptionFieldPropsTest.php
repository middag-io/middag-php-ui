<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Form;

use Middag\Ui\Form\OptionFieldProps;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @internal
 */
#[CoversClass(OptionFieldProps::class)]
final class OptionFieldPropsTest extends TestCase
{
    use ValidatesAgainstSchema;

    #[Test]
    public function testIsSchemaOnlyWithPrivateConstructor(): void
    {
        $ctor = (new ReflectionClass(OptionFieldProps::class))->getConstructor();

        self::assertNotNull($ctor);
        self::assertTrue($ctor->isPrivate());

        // Invoke the (empty) private constructor via reflection purely to prove
        // it is inert; instances are never used at runtime — this is a
        // schema-only value shape.
        $instance = (new ReflectionClass(OptionFieldProps::class))->newInstanceWithoutConstructor();
        $ctor->invoke($instance);
        self::assertInstanceOf(OptionFieldProps::class, $instance);
    }

    #[Test]
    public function testAcceptsTheBasePropsPlusAnOptionsList(): void
    {
        $this->assertValidAgainst('OptionFieldProps', [
            'label' => 'Type',
            'options' => [
                ['value' => 'a', 'label' => 'Option A'],
                ['value' => 'b', 'label' => 'Option B'],
            ],
        ]);
    }

    #[Test]
    public function testAnOptionMaySayThatItCannotBeChosenAnyMore(): void
    {
        $props = static fn (mixed $allowed): array => ['label' => 'School', 'options' => [['value' => '7', 'label' => 'Closed school', 'allowed' => $allowed]]];

        foreach ([true, false] as $allowed) {
            $this->assertValidAgainst('OptionFieldProps', $props($allowed));

            foreach (['select', 'native_select', 'multiselect', 'radio', 'entity_picker', 'autocomplete'] as $component) {
                $this->assertValidAgainst('FormFieldNode', ['kind' => 'field', 'key' => 'school', 'component' => $component, 'props' => $props($allowed)]);
            }
        }

        $this->assertInvalidAgainst('OptionFieldProps', $props('no'));
    }

    #[Test]
    public function testRejectsPropsMissingTheLabelInheritedFromTheBase(): void
    {
        // The allOf intersection inherits FieldPropsBase's required `label`.
        $this->assertInvalidAgainst('OptionFieldProps', [
            'options' => [['value' => 'a', 'label' => 'Option A']],
        ]);
    }

    #[Test]
    public function testRejectsAMalformedOptionMissingItsLabel(): void
    {
        $this->assertInvalidAgainst('OptionFieldProps', [
            'label' => 'Type',
            'options' => [['value' => 'a']],
        ]);
    }
}
