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

use JsonSerializable;
use Middag\Ui\Action\Action;
use Middag\Ui\Action\ActionResult;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Action\Confirmation;
use Middag\Ui\Block\BlockDescriptor;
use Middag\Ui\Block\ChartSeries;
use Middag\Ui\Block\LayoutDescriptor;
use Middag\Ui\Form\FieldConstraints;
use Middag\Ui\Form\FieldMessage;
use Middag\Ui\Form\FileValue;
use Middag\Ui\Form\FormErrorBags;
use Middag\Ui\Form\FormErrors;
use Middag\Ui\Form\FormStep;
use Middag\Ui\Inspector\InspectorDescriptor;
use Middag\Ui\Navigation\Breadcrumb;
use Middag\Ui\Navigation\NavigationNode;
use Middag\Ui\Navigation\NavigationTree;
use Middag\Ui\Page\PageContract;
use Middag\Ui\Page\PageMeta;
use Middag\Ui\Page\Tab;
use Middag\Ui\Region\Fragment;
use Middag\Ui\Region\PollConfig;
use Middag\Ui\Region\RegionUpdate;
use Middag\Ui\Schema\SchemaRegistry;
use Middag\Ui\Shared\Enum\ActionIntent;
use Middag\Ui\Shared\Enum\Emphasis;
use Middag\Ui\Shared\Enum\HttpMethod;
use Middag\Ui\Shared\Enum\NotificationLevel;
use Middag\Ui\Shared\Enum\ThemeMode;
use Middag\Ui\Shared\Enum\Tone;
use Middag\Ui\Shared\Enum\ValueFormat;
use Middag\Ui\Shared\ValueObject\FlashMessages;
use Middag\Ui\Shared\ValueObject\Identity;
use Middag\Ui\Shared\ValueObject\Notification;
use Middag\Ui\Shared\ValueObject\SharedAuth;
use Middag\Ui\Shared\ValueObject\SharedProps;
use Middag\Ui\Shared\ValueObject\SharedTheme;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Table\Column;
use Middag\Ui\Table\FilterDefinition;
use Middag\Ui\Table\Pagination;
use Middag\Ui\Table\TableConfig;
use Middag\Ui\Table\TableDisplayOptions;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Errors\ValidationError;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Proves the hand-authored jsonSchema() of each VO accepts the real
 * jsonSerialize() output — so the schema (the codegen source of truth) can never
 * drift from the wire. Validates with opis/json-schema (draft 2020-12).
 *
 * @internal
 */
#[CoversClass(SchemaRegistry::class)]
final class SchemaRoundtripTest extends TestCase
{
    // ── Wire keys ────────────────────────────────────────────────────────────

    /** @var array<string, string> old snake_case key => camelCase key */
    private const array RENAMED_KEYS = [
        'csrf_token' => 'csrfToken',
        'visible_when' => 'visibleWhen',
        'hidden_when' => 'hiddenWhen',
        'required_when' => 'requiredWhen',
        'disabled_when' => 'disabledWhen',
        'loading_when' => 'loadingWhen',
        'disabled_reason_field' => 'disabledReasonField',
    ];

    // ── ActionTarget — the discriminated union ───────────────────────────────

    #[Test]
    public function testActionTargetLink(): void
    {
        $this->assertValidAgainst('ActionTarget', ActionTarget::link('/x', external: true));
        $this->assertValidAgainst('ActionTarget', ActionTarget::link('/x'));
    }

    #[Test]
    public function testActionTargetRoute(): void
    {
        $this->assertValidAgainst('ActionTarget', ActionTarget::route('x.show', ['id' => 7]));
        $this->assertValidAgainst('ActionTarget', ActionTarget::route('x.index'));
    }

    #[Test]
    public function testActionTargetRequest(): void
    {
        $this->assertValidAgainst('ActionTarget', ActionTarget::request('/x/{id}', HttpMethod::Delete));
    }

    // ── Action — minimal and maximal ─────────────────────────────────────────

    #[Test]
    public function testActionMinimal(): void
    {
        $this->assertValidAgainst('Action', new Action(id: 'a', label: 'A', target: ActionTarget::route('x.index')));
    }

    #[Test]
    public function testActionMaximal(): void
    {
        $this->assertValidAgainst('Action', new Action(
            id: 'del',
            label: Translatable::of('btn_delete', 'local_x', ['name' => 'Item']),
            target: ActionTarget::request('/x/{id}', HttpMethod::Delete),
            intent: ActionIntent::Danger,
            icon: 'trash',
            confirmation: new Confirmation(title: 'Delete?', message: Translatable::of('confirm', 'local_x'), intent: ActionIntent::Danger),
            capability: 'manage_x',
            disabled: true,
            loading: true,
        ));
    }

    // ── Label union (both branches) ──────────────────────────────────────────

    #[Test]
    public function testBreadcrumbLabelBranches(): void
    {
        $this->assertValidAgainst('Breadcrumb', new Breadcrumb('Home', '/', external: true));
        $this->assertValidAgainst('Breadcrumb', new Breadcrumb(Translatable::of('home', 'core')));
    }

    // ── NavigationNode — bool-only-when-true + recursion ─────────────────────

    #[Test]
    public function testNavigationNodeFlagsAndChildren(): void
    {
        $child = new NavigationNode(key: 'leaf', label: 'Leaf', href: '/leaf', active: true);
        $node = new NavigationNode(
            key: 'group',
            label: Translatable::of('grp', 'core'),
            icon: 'folder',
            badge: '3',
            drilldown: true,
            collapsible: true,
            defaultOpen: true,
            children: [$child],
        );
        $this->assertValidAgainst('NavigationNode', $node);
    }

    // ── FieldConstraints — empty {} and full ─────────────────────────────────

    #[Test]
    public function testFieldConstraintsEmptyAndFull(): void
    {
        $this->assertValidAgainst('FieldConstraints', new FieldConstraints());
        $this->assertValidAgainst('FieldConstraints', new FieldConstraints(
            required: true,
            min: 1,
            max: 9,
            minLength: 2,
            maxLength: 8,
            pattern: '\d+',
            step: '0.5',
        ));
    }

    // ── FileValue — url shorthand + full metadata ────────────────────────────

    #[Test]
    public function testFileValue(): void
    {
        $this->assertValidAgainst('FileValue', new FileValue('/files/x.pdf'));
        $this->assertValidAgainst('FileValue', new FileValue(
            url: '/files/report.pdf',
            name: 'report.pdf',
            size: 10240,
            type: 'application/pdf',
            id: 'f-7',
            uploadToken: '99887766',
        ));
    }

    // ── FormErrors — field, list and form-level (_) keys ─────────────────────

    #[Test]
    public function testFormErrors(): void
    {
        // The empty set serializes to {} and is covered by the shared props tests.
        $this->assertValidAgainst('FormErrors', new FormErrors([
            'email' => 'Required',
            'tags' => ['Too few', 'Invalid value'],
            'address.zip' => 'Bad ZIP',
            FormErrors::FORM_LEVEL_KEY => 'The form could not be saved.',
        ]));
        // Structured messages, alone and mixed with strings in a list.
        $this->assertValidAgainst('FormErrors', new FormErrors([
            'email' => new FieldMessage('Invalid email.', 'validation.email', 'validators'),
            'tags' => ['Too many tags', new FieldMessage('Unique.', 'validation.unique', 'validators', ['limit' => 3])],
        ]));
        $this->assertInvalidAgainst('FormErrors', ['tags' => ['ok', 7]]);
    }

    // ── Notification + enum ──────────────────────────────────────────────────

    #[Test]
    public function testNotification(): void
    {
        $this->assertValidAgainst('Notification', new Notification(
            level: NotificationLevel::Error,
            message: Translatable::of('failed', 'core'),
            title: 'Oops',
            timeout: 5000,
            action: new Action(id: 'retry', label: 'Retry', target: ActionTarget::request('/retry')),
        ));
    }

    // ── Tables ───────────────────────────────────────────────────────────────

    #[Test]
    public function testTableConfig(): void
    {
        $table = new TableConfig(
            columns: [new Column(key: 'name', label: 'Name', sortable: true, format: ValueFormat::Text)],
            filters: [new FilterDefinition(key: 'status', label: 'Status')],
            rowActions: [new Action(id: 'edit', label: 'Edit', target: ActionTarget::link('/x/1/edit'))],
            options: new TableDisplayOptions(perPage: 50, sortColumn: 'name', selectable: true),
        );
        $this->assertValidAgainst('TableConfig', $table);
        $this->assertValidAgainst('Pagination', new Pagination(1, 25, 100, 4));
    }

    #[Test]
    public function testConditionalActionRejectsTheSnakeCaseKeysAndAcceptsTheCamelCaseOnes(): void
    {
        $action = (new Action(id: 'a', label: 'A', target: ActionTarget::link('/x')))->jsonSerialize();
        $condition = ['field' => 'f', 'operator' => 'equals', 'value' => 'v'];

        foreach (['visible_when', 'disabled_when', 'loading_when', 'disabled_reason_field'] as $old) {
            $value = $old === 'disabled_reason_field' ? 'col' : $condition;
            self::assertInvalidAgainst('ConditionalAction', [...$action, $old => $value]);
            self::assertValidAgainst('ConditionalAction', [...$action, self::RENAMED_KEYS[$old] => $value]);
        }
    }

    #[Test]
    public function testOpenObjectsDeclareTheCamelCaseKeysAndNoSnakeCaseOne(): void
    {
        $declared = [
            'SharedProps' => ['csrf_token'],
            'FieldPropsBase' => ['visible_when', 'hidden_when', 'required_when', 'disabled_when'],
        ];

        foreach ($declared as $def => $olds) {
            $properties = SchemaRegistry::defs()[$def]['properties'];
            foreach ($olds as $old) {
                self::assertArrayNotHasKey($old, $properties, $def);
                self::assertArrayHasKey(self::RENAMED_KEYS[$old], $properties, $def);
            }
        }
    }

    #[Test]
    public function testOpenObjectsRejectEachOldSnakeCaseKey(): void
    {
        $this->assertInvalidAgainst('SharedProps', ['csrf_token' => 't']);
        $this->assertValidAgainst('SharedProps', ['csrfToken' => 't']);

        foreach (['visible_when', 'hidden_when', 'required_when', 'disabled_when'] as $old) {
            $condition = ['field' => 'f', 'operator' => 'equals', 'value' => 'v'];
            $this->assertInvalidAgainst('FieldPropsBase', ['label' => 'L', $old => $condition]);
            $this->assertValidAgainst('FieldPropsBase', ['label' => 'L', self::RENAMED_KEYS[$old] => $condition]);
        }
    }

    // ── Shared props ─────────────────────────────────────────────────────────

    #[Test]
    public function testSharedPropsSlots(): void
    {
        $this->assertValidAgainst('NavigationTree', new NavigationTree(
            tree: [new NavigationNode(key: 'a', label: 'A', entityType: 'course', badgeEmphasis: Emphasis::Subtle, tone: Tone::Danger, target: '_blank')],
            activeKey: 'a',
        ));
        $this->assertValidAgainst('SharedAuth', new SharedAuth(new Identity(id: '1', name: 'Ana', roles: ['admin']), ['x:view'], '/out'));
        $this->assertValidAgainst('SharedTheme', new SharedTheme(ThemeMode::Dark, ['k' => 'v']));
        $this->assertValidAgainst('FlashMessages', new FlashMessages(error: ['Nope']));
        $this->assertValidAgainst('SharedProps', new SharedProps(
            auth: new SharedAuth(new Identity(id: '1', name: 'Ana')),
            errors: new FormErrors(),
            navigation: new NavigationTree(),
        ));
        $this->assertValidAgainst('SharedProps', new SharedProps(
            errors: new FormErrorBags(['login' => new FormErrors(['email' => 'Required'])]),
        ));
    }

    // ── Server-push slices ───────────────────────────────────────────────────

    #[Test]
    public function testFragmentAndRegionUpdate(): void
    {
        $block = new BlockDescriptor(type: 'metric_card', key: 'm1', data: ['value' => 42, 'label' => 'Total']);
        $this->assertValidAgainst('Fragment', Fragment::block($block));
        $this->assertValidAgainst('Fragment', Fragment::custom('toast', new Pagination(1, 1, 1, 1)));
        $this->assertValidAgainst('RegionUpdate', RegionUpdate::replace('content', $block));
        $this->assertValidAgainst('RegionUpdate', RegionUpdate::remove('content', 'm1', 'm2'));
    }

    #[Test]
    public function testActionResult(): void
    {
        $this->assertValidAgainst('ActionResult', new ActionResult(
            success: false,
            notifications: [new Notification(level: NotificationLevel::Warning, message: 'Heads up')],
            redirect: '/x',
            refreshBlocks: ['m1', 'm2'],
            errors: ['name' => 'required', 'tags' => ['too few', 'invalid']],
        ));
    }

    // ── Misc leaf VOs ────────────────────────────────────────────────────────

    #[Test]
    public function testMiscLeaves(): void
    {
        $this->assertValidAgainst('ChartSeries', new ChartSeries('revenue', 'Revenue', 'var(--chart-1)'));
        $this->assertValidAgainst('PollConfig', new PollConfig(endpoint: '/poll', intervalMs: 5000, stopAfterMs: 60000));
        $this->assertValidAgainst('InspectorDescriptor', new InspectorDescriptor(endpoint: '/inspect/{id}', width: 480, poll: new PollConfig('/p', 1000)));
        $this->assertValidAgainst('FormStep', new FormStep(id: 's1', label: 'Step', fields: ['name', 'email'], help: Translatable::of('help', 'core')));
        $this->assertValidAgainst('Tab', new Tab(id: 't1', label: 'Tab', blocks: []));
    }

    // ── The whole tree: a realistic PageContract ─────────────────────────────

    #[Test]
    public function testFullPageContract(): void
    {
        $table = new BlockDescriptor(
            type: 'dense_table',
            key: 'courses',
            data: ['columns' => [['key' => 'name', 'label' => 'Name']], 'rows' => [['id' => 1, 'name' => 'Math']]],
            title: Translatable::of('courses', 'local_x'),
            actions: [
                new Action(id: 'new', label: 'New', target: ActionTarget::link('/courses/new')),
                new Action(id: 'sync', label: Translatable::of('sync', 'local_x'), target: ActionTarget::request('/sync', HttpMethod::Post), intent: ActionIntent::Primary),
            ],
            poll: new PollConfig(endpoint: '/courses/poll', intervalMs: 10000),
        );

        $page = new PageContract(
            shell: 'product',
            page: new PageMeta(
                key: 'courses.index',
                title: Translatable::of('courses_title', 'local_x'),
                subtitle: 'Manage courses',
                breadcrumbs: [new Breadcrumb('Home', '/'), new Breadcrumb(Translatable::of('courses', 'local_x'))],
                actions: [new Action(id: 'help', label: 'Help', target: ActionTarget::route('help.show'))],
            ),
            layout: new LayoutDescriptor(template: 'stack', regions: ['content' => [$table]], meta: ['gap' => 4]),
            notifications: [new Notification(level: NotificationLevel::Info, message: 'Loaded')],
            entities: ['course' => '/courses/{id}', 'user' => '/users/{id}'],
        );

        $this->assertValidAgainst('PageContract', $page);
    }

    // ── Empty-array serialization branches (the [] vs {} gotcha) ─────────────

    #[Test]
    public function testEmptyArraySerializationBranches(): void
    {
        // A data-less block (divider/spacer) serializes `data` to [] — must validate.
        $this->assertValidAgainst('BlockDescriptor', new BlockDescriptor(type: 'divider', key: 'd1', data: []));
        // A layout with no regions — or only empty ones (array_filter drops them) —
        // serializes `regions` to [].
        $this->assertValidAgainst('LayoutDescriptor', new LayoutDescriptor(template: 'blank', regions: []));
        $this->assertValidAgainst('LayoutDescriptor', new LayoutDescriptor(template: 'stack', regions: ['content' => []]));
    }

    // ── Negative: required[] enforced (roundtrip alone is forward-only) ──────

    #[Test]
    public function testRequiredKeysAreEnforced(): void
    {
        // Action without `target` must FAIL — pins a required[] invariant an
        // always-populated happy-path roundtrip cannot catch (it would still pass
        // if `target` were wrongly dropped from required[]).
        $this->assertInvalidAgainst('Action', ['id' => 'a', 'label' => 'A', 'intent' => 'primary']);
        // PageContract without `version`.
        $this->assertInvalidAgainst('PageContract', [
            'shell' => 'product',
            'page' => ['key' => 'k', 'title' => 'T'],
            'layout' => ['template' => 'stack', 'regions' => []],
        ]);
    }

    // ── Negative: discriminated-union + additionalProperties:false strictness ──

    #[Test]
    public function testActionTargetDiscriminatorAndStrictnessAreEnforced(): void
    {
        // Sanity: a well-formed link target validates, so the rejections below
        // are meaningful (not an all-reject schema).
        $this->assertValidAgainst('ActionTarget', ['kind' => 'link', 'href' => '/x']);

        // Foreign branch key: `route` belongs to the route branch, not link; the
        // closed link branch (additionalProperties:false) must REJECT it. Guards
        // against a branch's required[]/additionalProperties silently regressing
        // and widening what the React/framework codegen accepts.
        $this->assertInvalidAgainst('ActionTarget', ['kind' => 'link', 'route' => 'x']);
        // Unknown discriminator: no oneOf branch has a `kind` const of 'bogus'.
        $this->assertInvalidAgainst('ActionTarget', ['kind' => 'bogus']);
        // additionalProperties:false bites: a valid link carrying an extra key.
        $this->assertInvalidAgainst('ActionTarget', ['kind' => 'link', 'href' => '/x', 'evil' => 1]);
    }

    /**
     * Each emitted bundle is itself a well-formed schema opis can compile and
     * use (a malformed $def would throw here).
     */
    #[Test]
    #[DataProvider('emittedBundleProvider')]
    public function testBundleCompiles(string $method): void
    {
        $bundle = json_decode(json_encode(SchemaRegistry::{$method}()) ?: 'null');
        // Validating an empty object against the bundle forces opis to compile the
        // whole schema graph; a structurally broken $def raises a SchemaException.
        $result = (new Validator())->validate(new stdClass(), $bundle);
        self::assertNotNull($result);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function emittedBundleProvider(): array
    {
        return ['page-contract.json' => ['pageContract'], 'page-props.json' => ['pageProps'], 'fragment.json' => ['fragment'], 'shared-props.json' => ['sharedProps']];
    }

    /**
     * Validate a serialized value against one registered $def, with the full
     * registry available so internal $refs resolve.
     */
    private function assertValidAgainst(string $defName, array|JsonSerializable $value): void
    {
        $serialized = $value instanceof JsonSerializable ? $value->jsonSerialize() : $value;

        // json_decode(json_encode(...)) gives the exact wire JSON (empty [] vs {}).
        $data = json_decode(json_encode($serialized) ?: 'null');
        $schema = json_decode(json_encode([
            '$ref' => '#/$defs/' . $defName,
            '$defs' => SchemaRegistry::defs(),
        ]) ?: 'null');

        $result = (new Validator())->validate($data, $schema);

        if (!$result->isValid()) {
            $error = $result->error();
            $formatted = $error instanceof ValidationError ? (new ErrorFormatter())->format($error) : [];
            self::fail($defName . ' serialize() did not validate against its jsonSchema():
'
                . json_encode($formatted, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }

        self::assertTrue($result->isValid());
    }

    /**
     * Assert a raw payload is REJECTED by a registered $def — guards required[]
     * against silent over-loosening, which a forward-only roundtrip cannot.
     *
     * @param array<string, mixed> $value
     */
    private function assertInvalidAgainst(string $defName, array $value): void
    {
        $data = json_decode(json_encode($value) ?: 'null');
        $schema = json_decode(json_encode([
            '$ref' => '#/$defs/' . $defName,
            '$defs' => SchemaRegistry::defs(),
        ]) ?: 'null');

        $result = (new Validator())->validate($data, $schema);

        self::assertFalse(
            $result->isValid(),
            $defName . ' must reject a payload missing a required key (required[] over-loosened?).',
        );
    }
}
