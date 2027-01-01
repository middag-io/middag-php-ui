<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Schema;

use Middag\Ui\Block\DenseTableBlockData;
use Middag\Ui\Block\DenseTableFilterDef;
use Middag\Ui\Block\FormPanelBlockData;
use Middag\Ui\Form\Contract\FormInterface;
use Middag\Ui\Form\FieldConstraints;
use Middag\Ui\Form\FieldMessage;
use Middag\Ui\Form\FormFieldNode;
use Middag\Ui\Form\FormFieldValidation;
use Middag\Ui\Shared\ValueObject\Translatable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

/**
 * The wire rules that live in prose (pattern format, params keys, constraint
 * semantics, empty-field submission) are also carried by the schema
 * `description` of the field they govern.
 *
 * @internal
 */
final class WireRuleDescriptionTest extends TestCase
{
    #[Test]
    public function formFieldValidationPatternDescribesTheFormat(): void
    {
        $description = FormFieldValidation::jsonSchema()['properties']['pattern']['description'];

        self::assertStringContainsString('without delimiters or flags', $description);
        self::assertStringContainsString('read as the `v` flag reads it', $description);
        self::assertStringContainsString('`matches` condition operator', $description);
        self::assertStringContainsString('against the whole field value', $description);
    }

    #[Test]
    public function fieldConstraintsPatternDescribesTheFormat(): void
    {
        $description = FieldConstraints::jsonSchema()['oneOf'][0]['properties']['pattern']['description'];

        self::assertStringContainsString('without delimiters or flags', $description);
        self::assertStringContainsString('read as the `v` flag reads it', $description);
        self::assertStringContainsString('`matches` condition operator', $description);
        self::assertStringContainsString('against the whole field value', $description);
    }

    #[Test]
    public function translatableParamsAreNameKeyedWithoutDelimiter(): void
    {
        $description = Translatable::jsonSchema()['properties']['params']['description'];

        self::assertStringContainsString('name-keyed, without delimiter', $description);
        self::assertStringContainsString("'count', not '%count%' or '{{ count }}'", $description);
    }

    #[Test]
    public function fieldMessageParamsAreNameKeyedWithoutDelimiter(): void
    {
        $description = FieldMessage::jsonSchema()['properties']['params']['description'];

        self::assertStringContainsString('name-keyed, without delimiter', $description);
        self::assertStringContainsString("'count', not '%count%' or '{{ count }}'", $description);
    }

    #[Test]
    public function fieldConstraintsAreDescribedAsClientHints(): void
    {
        $description = FieldConstraints::jsonSchema()['description'];

        self::assertStringContainsString('HTML5-style client hints', $description);
        self::assertStringContainsString('not a mapping of server-side validator constraints', $description);
        self::assertStringContainsString('the ui validates nothing', $description);
    }

    #[Test]
    public function formPanelDescribesTheEmptyFieldSubmissionRule(): void
    {
        $description = FormPanelBlockData::jsonSchema()['description'];

        self::assertStringContainsString('optional empty field is sent as null or omitted', $description);
    }

    #[Test]
    public function dateRangeBranchDescribesTheValueAndTheOperatorPreset(): void
    {
        $branch = self::dateRangeBranch();

        self::assertStringContainsString('Value: a DateRangeValue', $branch['description']);
        self::assertStringContainsString('calendar days YYYY-MM-DD', $branch['description']);
        self::assertStringContainsString('omitted key, never null and never an empty string', $branch['description']);
        self::assertStringContainsString('props.operator is the field preset', $branch['description']);
    }

    #[Test]
    public function dateRangePropsOperatorIsDescribedAsThePreset(): void
    {
        $props = self::dateRangeBranch()['properties']['props'];
        $description = $props['allOf'][1]['properties']['operator']['description'];

        self::assertStringContainsString('Preset of the field', $description);
        self::assertStringContainsString('DateRangeValue.operator', $description);
    }

    #[Test]
    public function theDateRangeFilterIsDescribedAsAPositionalPair(): void
    {
        $applied = DenseTableBlockData::jsonSchema()['properties']['filters']['anyOf'][0]['properties']['applied'];
        $type = DenseTableFilterDef::jsonSchema()['properties']['type'];

        self::assertStringContainsString('positional [from, to] pair', $applied['description']);
        self::assertStringContainsString('empty string when the user left it open', $applied['description']);
        self::assertStringContainsString('not a DateRangeValue', $applied['description']);
        self::assertStringContainsString('positional [from, to] pair', $type['description']);
    }

    #[Test]
    public function formInterfaceDocblocksFixTheContractRules(): void
    {
        $interface = (string) (new ReflectionClass(FormInterface::class))->getDocComment();
        $validated = (string) (new ReflectionMethod(FormInterface::class, 'validated'))->getDocComment();

        self::assertStringContainsString('optional empty field is sent as null or omitted', $interface);
        self::assertStringContainsString('only the keys declared by the schema', $validated);
    }

    /** @return array<string, mixed> */
    private static function dateRangeBranch(): array
    {
        foreach (FormFieldNode::jsonSchema()['oneOf'] as $branch) {
            if (($branch['properties']['component']['const'] ?? null) === 'date_range') {
                return $branch;
            }
        }

        self::fail('the date_range branch is missing from FormFieldNode');
    }
}
