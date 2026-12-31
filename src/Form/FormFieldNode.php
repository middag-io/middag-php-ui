<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Form;

use InvalidArgumentException;
use Middag\Ui\Form\Contract\FormSchemaNodeInterface;
use Middag\Ui\Schema\EnumPolicy;
use Middag\Ui\Shared\Enum\FormComponent;
use Middag\Ui\Shared\RecordAddresses;
use Middag\Ui\Shared\UrlSchemeGuard;
use Middag\Ui\Shared\ValueObject\Label;
use Middag\Ui\Shared\WireLists;

/**
 * A single field node in a form schema tree, discriminated by `component`.
 *
 * Wire shape: `{ kind: 'field', key, component, props }`. The `key` is the
 * field identity (the values/errors map key); `props` is the per-component
 * props bag whose shape is constrained by {@see self::jsonSchema()} — a oneOf
 * over the component catalog, mirroring @middag-io/react's `FormFieldNode`
 * union exactly.
 *
 * `props` is kept as an associative array (not a typed sub-VO per component):
 * producers build it as a map and the schema validates it per branch. The base
 * props live in {@see FieldPropsBase}; option fields add {@see OptionFieldProps}.
 *
 * @api
 */
final readonly class FormFieldNode implements FormSchemaNodeInterface
{
    /**
     * A day of the calendar, `YYYY-MM-DD`: the days of each month, 29 February
     * only in a leap year, and no year 0000. The same days that
     * {@see CalendarDate} reads, in the subset common to ECMAScript and PCRE.
     */
    private const string DAY = '(?!0000)(?:[0-9]{4}-(?:(?:0[13578]|1[02])-(?:0[1-9]|[12][0-9]|3[01])|(?:0[469]|11)-(?:0[1-9]|[12][0-9]|30)|02-(?:0[1-9]|1[0-9]|2[0-8]))|(?:[0-9]{2}(?:0[48]|[2468][048]|[13579][26])|(?:[02468][048]|[13579][26])00)-02-29)';

    /** `$` of PCRE also matches before a final line break, so the pattern refuses it by name. */
    private const string END = '$(?!\n)';

    private const string DATE_PATTERN = '^' . self::DAY . self::END;

    private const string DATE_TIME_PATTERN = '^' . self::DAY . 'T(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?' . self::END;

    /** @var array<string, mixed> */
    public array $props;

    /**
     * @param array<string, mixed> $props
     *
     * @throws InvalidArgumentException when a URL field of `$props` (such as `autocompleteHref`)
     *                                  uses a javascript:, data: or vbscript: scheme, or when
     *                                  the `min`, `max` or `step` hint of a `date` or `datetime`
     *                                  field is not in the format of the component (see {@see DateHintGuard}),
     *                                  or when there is something else in the place of a list (such as
     *                                  `options`), or the label is not a text or a translation, or is missing or
     *                                  empty. `hidden` and `static` may go without one, and send an empty text
     */
    public function __construct(
        public string $key,
        public FormComponent $component,
        array $props = [],
    ) {
        /** @var array<string, mixed> $props the keys are the ones that came in */
        $props = WireLists::read('@field', $props, sprintf('Form field "%s"', $key));
        UrlSchemeGuard::assertTree($props, 'FormFieldNode props');
        DateHintGuard::assert($component, $props, $key);
        $this->props = self::withLabel($component, $props, $key);
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'kind' => 'field',
            'key' => $this->key,
            'component' => $this->component->value,
            // The renderer always reads props as an object.
            'props' => (object) $this->props,
        ];
    }

    /**
     * Discriminated union on `component`: one closed branch per field
     * interface, mirroring @middag-io/react's `FormFieldNode` union. The
     * component literals partition the FormComponent catalog; a dedicated
     * schema test asserts the partition stays exhaustive and disjoint.
     *
     * @return array<string, mixed>
     *
     * @api
     */
    public static function jsonSchema(): array
    {
        $str = ['type' => 'string'];
        $int = ['type' => 'integer'];
        $num = ['type' => 'number'];
        $bool = ['type' => 'boolean'];

        return [
            'oneOf' => [
                // text | email | url | password | color — base props only.
                self::branch(['text', 'email', 'url', 'password', 'color'], self::base()),
                // textarea — base + rows.
                self::branch('textarea', self::baseWith(['rows' => $int])),
                // otp — base + segmented-input props.
                self::branch('otp', self::baseWith([
                    'maxLength' => $int,
                    'pattern' => ['enum' => ['digits', 'alphanumeric']] + EnumPolicy::inline('FormFieldNode.props.pattern'),
                    'groupSize' => $int,
                ])),
                // int | float — base + numeric bounds.
                self::branch(['int', 'float'], self::baseWith(['min' => $num, 'max' => $num, 'step' => $num])),
                // slider — base + numeric bounds + range toggle.
                self::branch('slider', self::baseWith([
                    'min' => $num,
                    'max' => $num,
                    'step' => $num,
                    'multiple' => $bool,
                ])),
                // select | radio — option props.
                self::branch(['select', 'radio'], self::option()),
                // multiselect — option props.
                self::branch('multiselect', self::option()),
                // native_select — option props.
                self::branch('native_select', self::option()),
                // checkbox | switch — base props only.
                self::branch(['checkbox', 'switch'], self::base()),
                // date | datetime — base + the hints of the native input, in the format DateHintGuard checks.
                self::branch('date', self::baseWith([
                    'min' => self::dateBound(self::DATE_PATTERN, 'ISO date (YYYY-MM-DD) that exists in the calendar, year 0001 to 9999.'),
                    'max' => self::dateBound(self::DATE_PATTERN, 'ISO date (YYYY-MM-DD) that exists in the calendar, year 0001 to 9999. Not before `min`: the producer (FormFieldNode) refuses it, and the schema cannot compare the two.'),
                    'step' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Step of the native input: a whole number of days, at least 1.'],
                ])),
                self::branch('datetime', self::baseWith([
                    'min' => self::dateBound(self::DATE_TIME_PATTERN, 'ISO local date-time without a zone (YYYY-MM-DDTHH:MM or YYYY-MM-DDTHH:MM:SS) that exists in the calendar, year 0001 to 9999.'),
                    'max' => self::dateBound(self::DATE_TIME_PATTERN, 'ISO local date-time without a zone (YYYY-MM-DDTHH:MM or YYYY-MM-DDTHH:MM:SS) that exists in the calendar, year 0001 to 9999. Not before `min`: the producer (FormFieldNode) refuses it, and the schema cannot compare the two.'),
                    'step' => ['type' => 'number', 'exclusiveMinimum' => 0, 'description' => 'Step of the native input: a number of seconds greater than 0.'],
                ])),
                // richtext | time — base props only.
                self::branch(
                    ['richtext', 'time'],
                    self::base(),
                    "Value. richtext: an HTML fragment string, '' when empty; the client never injects the received HTML and the host sanitizes it when it stores it and when it outputs it. time: a 24-hour HH:mm string (a producer may send HH:mm:ss), '' when empty; no date, no time zone.",
                ),
                // duration — base + unit sizes in seconds.
                self::branch('duration', self::baseWith([
                    'units' => ['type' => 'array', 'items' => ['type' => 'integer', 'minimum' => 1], 'minItems' => 1],
                    'defaultUnit' => ['type' => 'integer', 'minimum' => 1],
                ]), 'Value: whole seconds (integer >= 0), or null when empty; props.units and props.defaultUnit are unit sizes in seconds.'),
                // file — base + upload constraints.
                self::branch('file', self::baseWith([
                    'accept' => $str,
                    'multiple' => $bool,
                    'maxFiles' => $int,
                    'maxSize' => $int,
                ])),
                // autocomplete — option props (options folded in by the host mapper).
                self::branch(
                    'autocomplete',
                    self::option(),
                    "Value: one string, the value of one of props.options; '' when empty. No free text and no remote search (that is entity_picker); a value outside options is kept and shown as is.",
                ),
                // entity_picker — option props + async search props.
                self::branch('entity_picker', self::optionWith([
                    'autocompleteHref' => $str,
                    'autocompleteMinChars' => $int,
                    'entityDisplayField' => $str,
                    'entitySubtitleField' => $str,
                    'entityAvatarField' => $str,
                ])),
                // phone — base + country props.
                self::branch('phone', self::baseWith(['defaultCountry' => $str, 'fixedCountry' => $bool])),
                // document — base + national-document props.
                self::branch('document', self::baseWith([
                    'documentType' => $str,
                    'documentScope' => ['enum' => ['person', 'company', 'any']] + EnumPolicy::inline('FormFieldNode.props.documentScope'),
                    'documentMasks' => [
                        'type' => 'object',
                        'additionalProperties' => ['$ref' => '#/$defs/FormFieldDocumentMask'],
                    ],
                ])),
                // currency — base + currency props.
                self::branch('currency', self::baseWith(['currency' => $str, 'currencyLocale' => $str])),
                // slug — base + source/prefix props.
                self::branch('slug', self::baseWith(['sourceField' => $str, 'prefix' => $str])),
                // tags — base + max tags.
                self::branch('tags', self::baseWith(['maxTags' => $int])),
                // rating — base + max rating.
                self::branch('rating', self::baseWith(['maxRating' => $int])),
                // date_range — base + operator preset.
                self::branch(
                    'date_range',
                    self::baseWith(['operator' => ['type' => 'string', 'description' => 'Preset of the field: which operator the selector opens with. The operator the user then chose travels in the value, as DateRangeValue.operator; the two are not the same key.']]),
                    'Value: a DateRangeValue — period, operator and the parts of the unit picked (startDate and endDate as calendar days YYYY-MM-DD for `day`; year plus month, quarter or halfYear, or rangeStart and rangeEnd, for the other units). An absent part is an omitted key, never null and never an empty string. props.operator is the field preset, not the chosen operator.',
                ),
                // hidden — base props only.
                self::branch('hidden', self::base()),
                // static — base props only.
                self::branch('static', self::base()),
                // header — label only (no base props).
                self::branch('header', [
                    'type' => 'object',
                    'required' => ['label'],
                    'properties' => ['label' => ['$ref' => '#/$defs/Label']],
                    'additionalProperties' => false,
                ]),
            ],
        ];
    }

    /**
     * The props with the label that the schema asks of every field.
     *
     * A field that a person fills in has a name on the screen, and a program that
     * reads the screen aloud says it. `hidden` is not drawn, and `static` is a
     * text: with no label, they send an empty one.
     *
     * @param array<string, mixed> $props
     *
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException
     */
    private static function withLabel(FormComponent $component, array $props, string $key): array
    {
        $given = $props['label'] ?? '';
        $label = RecordAddresses::onTheWire($given);

        // A Translatable is already the object it is on the wire.
        if (!is_string($label) && !is_array($label)) {
            throw new InvalidArgumentException(sprintf('Form field "%s" label is a text or a Translatable, %s given.', $key, get_debug_type($given)));
        }

        if (is_array($label) && (!is_string($label['key'] ?? null) || trim($label['key']) === '' || !is_string($label['domain'] ?? null) || array_diff_key($label, ['key' => 1, 'domain' => 1, 'params' => 1]) !== [])) {
            throw new InvalidArgumentException(sprintf('Form field "%s" label is a translation with a "key" that is not empty, a "domain" and, when it needs them, "params", and nothing else.', $key));
        }

        if ($component === FormComponent::Hidden || $component === FormComponent::Static) {
            return array_replace($props, ['label' => $given]);
        }

        if (is_string($label)) {
            Label::assertFilled($label, sprintf('Form field "%s" label', $key));
        }

        return $props;
    }

    /**
     * Build one closed field branch.
     *
     * @param list<string>|string  $component   literal(s) for the `component` discriminant
     * @param array<string, mixed> $props       schema for the branch's `props`
     * @param null|string          $description value format of the branch's component(s), emitted as `description`
     *
     * @return array<string, mixed>
     */
    private static function branch(array|string $component, array $props, ?string $description = null): array
    {
        $branch = [
            'type' => 'object',
            'required' => ['kind', 'key', 'component', 'props'],
            'properties' => [
                'kind' => ['const' => 'field'],
                'key' => ['type' => 'string'],
                'component' => is_array($component) ? ['enum' => $component] + EnumPolicy::inline('FormFieldNode.component') : ['const' => $component],
                'props' => $props,
            ],
            'additionalProperties' => false,
        ];

        if (null !== $description) {
            $branch['description'] = $description;
        }

        return $branch;
    }

    /** @return array<string, mixed> */
    private static function dateBound(string $pattern, string $description): array
    {
        return ['type' => 'string', 'pattern' => $pattern, 'description' => $description];
    }

    /** @return array<string, mixed> */
    private static function base(): array
    {
        return ['$ref' => '#/$defs/FieldPropsBase'];
    }

    /**
     * Base props intersected with component-specific props (kept open under
     * `allOf` — see {@see FieldPropsBase} on the additionalProperties pitfall).
     *
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    private static function baseWith(array $extra): array
    {
        return ['allOf' => [['$ref' => '#/$defs/FieldPropsBase'], ['type' => 'object', 'properties' => $extra]]];
    }

    /** @return array<string, mixed> */
    private static function option(): array
    {
        return ['$ref' => '#/$defs/OptionFieldProps'];
    }

    /**
     * Option props intersected with component-specific props.
     *
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    private static function optionWith(array $extra): array
    {
        return ['allOf' => [['$ref' => '#/$defs/OptionFieldProps'], ['type' => 'object', 'properties' => $extra]]];
    }
}
