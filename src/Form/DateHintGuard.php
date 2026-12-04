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

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Middag\Ui\Shared\Enum\FormComponent;

/**
 * Checks the HTML5 date hints (`min`, `max`, `step`) of a `date` or `datetime`
 * field, in the format of the native input of the component.
 *
 * - `date`: `min` and `max` are ISO dates (`YYYY-MM-DD`); `step` is a whole
 *   number of days, at least 1.
 * - `datetime`: `min` and `max` are ISO local date-times without a zone
 *   (`YYYY-MM-DDTHH:MM` or `YYYY-MM-DDTHH:MM:SS`); `step` is a number of
 *   seconds greater than 0.
 *
 * The year 0000 is refused, because the native input drops such a bound.
 * `min` must not be after `max`; the two are compared as dates, not as
 * strings, so `T10:00` and `T10:00:00` are the same instant. These are client
 * hints: the server validates the submission on its own terms. Any other
 * component is left untouched.
 *
 * @internal
 */
final class DateHintGuard
{
    private const string DATE_FORMAT = 'Y-m-d';

    /** @var list<string> */
    private const array DATETIME_FORMATS = ['Y-m-d\TH:i:s', 'Y-m-d\TH:i'];

    private function __construct() {}

    /**
     * @param array<string, mixed> $props
     *
     * @throws InvalidArgumentException when a hint is not in the format of the component, or `min` is after `max`
     */
    public static function assert(FormComponent $component, array $props, string $key): void
    {
        if (FormComponent::Date !== $component && FormComponent::DateTime !== $component) {
            return;
        }

        $formats = FormComponent::Date === $component ? [self::DATE_FORMAT] : self::DATETIME_FORMATS;
        $min = self::bound($props, 'min', $formats, $component, $key);
        $max = self::bound($props, 'max', $formats, $component, $key);

        if ($min instanceof DateTimeImmutable && $max instanceof DateTimeImmutable && $min > $max) {
            throw new InvalidArgumentException(\sprintf('Field "%s": props.min must not be after props.max.', $key));
        }

        if (!\array_key_exists('step', $props)) {
            return;
        }

        $step = $props['step'];
        $valid = FormComponent::Date === $component
            ? \is_int($step) && $step >= 1
            : (\is_int($step) || (\is_float($step) && \is_finite($step))) && $step > 0;

        if (!$valid) {
            throw new InvalidArgumentException(\sprintf(
                'Field "%s": props.step of a %s field must be %s.',
                $key,
                $component->value,
                FormComponent::Date === $component ? 'a whole number of days, at least 1' : 'a finite number of seconds greater than 0',
            ));
        }
    }

    /**
     * @param array<string, mixed> $props
     * @param list<string>         $formats
     */
    private static function bound(array $props, string $name, array $formats, FormComponent $component, string $key): ?DateTimeImmutable
    {
        if (!\array_key_exists($name, $props)) {
            return null;
        }

        $value = $props[$name];
        if (\is_string($value)) {
            foreach ($formats as $format) {
                $parsed = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('UTC'));
                // UTC has no DST gap, so every wall-clock time exists. Round-trip rejects an overflowed date such as 2026-02-30.
                // Year 0000 is refused: the native input drops a bound outside 0001-9999.
                if ($parsed instanceof DateTimeImmutable && $parsed->format($format) === $value && !str_starts_with($value, '0000')) {
                    return $parsed;
                }
            }
        }

        throw new InvalidArgumentException(\sprintf(
            'Field "%s": props.%s of a %s field must be %s.',
            $key,
            $name,
            $component->value,
            FormComponent::Date === $component ? 'an ISO date (YYYY-MM-DD)' : 'an ISO local date-time (YYYY-MM-DDTHH:MM or YYYY-MM-DDTHH:MM:SS)',
        ));
    }
}
