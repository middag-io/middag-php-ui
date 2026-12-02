<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      Michael Meneses <michael@middag.io>
 * @copyright   2026 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Action\Contract;

use JsonSerializable;
use Middag\Ui\Action\Action;

/**
 * An action a page, table row or block offers.
 *
 * This is the one marker interface you may implement in your own classes, for
 * example a host-specific action that wraps {@see Action}.
 * An implementation's `jsonSerialize()` must return a payload that is valid
 * against the `Action` shape of the published schema; delegating to an
 * `Action` instance is the simplest way to keep it valid.
 *
 * @api
 */
interface ActionInterface extends JsonSerializable {}
