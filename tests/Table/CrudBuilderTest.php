<?php

declare(strict_types=1);

/**
 * middag-io/ui — MIDDAG UI contract builders.
 *
 * @author      MIDDAG <opensource@middag.io>
 * @copyright   2027 MIDDAG (https://middag.io)
 * @license     Apache-2.0
 */

namespace Middag\Ui\Tests\Table;

use InvalidArgumentException;
use Middag\Ui\Action\Action;
use Middag\Ui\Action\ActionTarget;
use Middag\Ui\Page\PageContract;
use Middag\Ui\Shared\Enum\ColumnVariant;
use Middag\Ui\Shared\Enum\FilterType;
use Middag\Ui\Shared\ValueObject\Translatable;
use Middag\Ui\Table\CrudBuilder;
use Middag\Ui\Table\FilterDefinition;
use Middag\Ui\Tests\Support\ProvidesUrlSchemeCases;
use Middag\Ui\Tests\Support\ValidatesAgainstSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(CrudBuilder::class)]
final class CrudBuilderTest extends TestCase
{
    use ValidatesAgainstSchema;

    use ProvidesUrlSchemeCases;

    #[Test]
    public function testDerivesSingularSlugByDefault(): void
    {
        // The basename is a singular noun; the library never fabricates a plural.
        self::assertSame('invoice', CrudBuilder::for('App\Entity\Invoice')->getSlug());
    }

    #[Test]
    public function testExplicitSlugOverride(): void
    {
        self::assertSame('invoices', CrudBuilder::for('App\Entity\Invoice', 'invoices')->getSlug());
    }

    #[Test]
    public function testBuildIndexDefault(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');
        $contract = $crud->build('index');

        self::assertInstanceOf(PageContract::class, $contract);
        self::assertSame('invoice.index', $contract->page->key);
        self::assertSame('stack', $contract->layout->template);

        $blocks = $contract->layout->regions['content'] ?? [];
        self::assertCount(1, $blocks);
        self::assertSame('dense_table', $blocks[0]->jsonSerialize()['type']);
    }

    #[Test]
    public function testBuildIndexWithData(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');
        $rows = [['name' => 'INV-001']];
        $pagination = ['page' => 2, 'perPage' => 10, 'total' => 50, 'lastPage' => 5];

        $contract = $crud->build('index', ['rows' => $rows, 'pagination' => $pagination]);

        $block = $contract->layout->regions['content'][0];
        $data = $block->jsonSerialize()['data'];

        self::assertSame($rows, $data['rows']);
        self::assertSame($pagination, $data['pagination']);
    }

    #[Test]
    public function testWithoutRemovesAction(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');
        $crud->without('show');

        self::assertFalse($crud->hasAction('show'));
        self::assertTrue($crud->hasAction('index'));
    }

    #[Test]
    public function testCustomColumns(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');
        $crud->columns(['a', 'b']);

        $contract = $crud->build('index');

        $block = $contract->layout->regions['content'][0];
        $columns = $block->jsonSerialize()['data']['columns'];

        self::assertCount(2, $columns);
        self::assertSame('a', $columns[0]['key']);
        self::assertSame('b', $columns[1]['key']);
    }

    #[Test]
    public function testColumnConfigurator(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');
        $crud->columns(['status']);
        $crud->column('status', function (array &$c): void {
            $c['options'] = ['variant' => 'badge'];
        });

        $contract = $crud->build('index');

        $block = $contract->layout->regions['content'][0];
        $columns = $block->jsonSerialize()['data']['columns'];

        self::assertSame(['variant' => 'badge'], $columns[0]['options']);
    }

    #[Test]
    public function testPerPage(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');
        $crud->perPage(50);

        $contract = $crud->build('index');

        $block = $contract->layout->regions['content'][0];
        $pagination = $block->jsonSerialize()['data']['pagination'];

        self::assertSame(50, $pagination['perPage']);
    }

    #[Test]
    public function testSort(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');
        $crud->sort('name', 'asc');

        $contract = $crud->build('index');

        $block = $contract->layout->regions['content'][0];
        $options = $block->jsonSerialize()['data']['options'];

        self::assertSame('name', $options['sortColumn']);
        self::assertSame('asc', $options['sortDirection']);
    }

    #[Test]
    public function testIndexEmitsTheDefaultSortAsTheActiveSort(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');
        $crud->sort('name', 'asc');

        $data = $crud->build('index')->layout->regions['content'][0]->jsonSerialize()['data'];

        self::assertSame(['column' => 'name', 'direction' => 'asc'], $data['sort']);
    }

    #[Test]
    public function testIndexEmitsTheRequestSortAsTheActiveSort(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');
        $crud->sort('name', 'asc');

        $data = $crud->build('index', ['sort' => ['column' => 'name', 'direction' => 'desc']])
            ->layout->regions['content'][0]->jsonSerialize()['data'];

        self::assertSame(['column' => 'name', 'direction' => 'desc'], $data['sort']);
    }

    #[Test]
    public function testIndexFallsBackToTheDefaultSortOnAnInvalidRequestSort(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');

        $data = $crud->build('index', ['sort' => ['column' => 'name', 'direction' => 'sideways']])
            ->layout->regions['content'][0]->jsonSerialize()['data'];

        self::assertSame(['column' => 'created_at', 'direction' => 'desc'], $data['sort']);
    }

    /** @param array{column: mixed, direction: string} $asked */
    #[Test]
    #[DataProvider('askedSorts')]
    public function theActiveSortIsOneThatTheTableDeclares(array $asked, string $column, string $direction): void
    {
        $data = CrudBuilder::for('App\Entity\Invoice')
            ->columns(['name', 'amount', 'total', 'notes'])
            ->column('amount', static function (array &$column): void { $column['sortable'] = true; })
            ->sort('due_date', 'asc')
            ->build('index', ['sort' => $asked])
            ->layout->regions['content'][0]->jsonSerialize()['data'];

        self::assertSame(['column' => $column, 'direction' => $direction], $data['sort']);
    }

    /** @return iterable<string, array{array{column: mixed, direction: string}, string, string}> */
    public static function askedSorts(): iterable
    {
        yield 'a column that sorts by convention' => [['column' => 'name', 'direction' => 'desc'], 'name', 'desc'];

        yield 'a column declared as sortable' => [['column' => 'amount', 'direction' => 'desc'], 'amount', 'desc'];

        yield 'the default, which is not a column, the other way' => [['column' => 'due_date', 'direction' => 'desc'], 'due_date', 'desc'];

        yield 'a column that does not sort' => [['column' => 'notes', 'direction' => 'desc'], 'due_date', 'asc'];

        yield 'a column that is not of the table' => [['column' => 'password_hash', 'direction' => 'desc'], 'due_date', 'asc'];

        yield 'a name that sorts by convention and is not of the table' => [['column' => 'status', 'direction' => 'desc'], 'due_date', 'asc'];

        yield 'not a text' => [['column' => ['name'], 'direction' => 'desc'], 'due_date', 'asc'];
    }

    #[Test]
    public function testBuildCreate(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');
        $contract = $crud->build('create');

        self::assertInstanceOf(PageContract::class, $contract);
        self::assertSame('invoice.create', $contract->page->key);

        $block = $contract->layout->regions['content'][0];
        $data = $block->jsonSerialize()['data'];

        self::assertSame('form_panel', $block->jsonSerialize()['type']);
        self::assertSame('/invoice', $data['action']);
        self::assertSame('post', $data['method']);
    }

    #[Test]
    public function testBuildEdit(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');
        $contract = $crud->build('edit', ['id' => 42]);

        self::assertInstanceOf(PageContract::class, $contract);
        self::assertSame('invoice.edit', $contract->page->key);

        $block = $contract->layout->regions['content'][0];
        $data = $block->jsonSerialize()['data'];

        self::assertSame('form_panel', $block->jsonSerialize()['type']);
        self::assertSame('put', $data['method']);
        self::assertStringContainsString('42', $data['action']);
    }

    #[Test]
    public function testSortNormalizesAndRejectsTheDirection(): void
    {
        $contract = CrudBuilder::for('App\Entity\Invoice')->sort('name', 'ASC')->build('index');

        self::assertSame(['column' => 'name', 'direction' => 'asc'], $contract->layout->regions['content'][0]->jsonSerialize()['data']['sort']);

        $this->expectException(InvalidArgumentException::class);

        CrudBuilder::for('App\Entity\Invoice')->sort('name', 'sideways');
    }

    #[Test]
    public function testBuildShow(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');
        $contract = $crud->build('show');

        self::assertInstanceOf(PageContract::class, $contract);
        self::assertSame('invoice.show', $contract->page->key);
        self::assertSame('sidebar', $contract->layout->template);

        $content = $contract->layout->regions['main'] ?? [];
        $aside = $contract->layout->regions['aside'] ?? [];

        self::assertCount(1, $content);
        self::assertSame('detail_panel', $content[0]->jsonSerialize()['type']);

        self::assertCount(1, $aside);
        self::assertSame('activity_timeline', $aside[0]->jsonSerialize()['type']);
    }

    #[Test]
    public function testInvalidActionThrows(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');

        $this->expectException(InvalidArgumentException::class);

        $crud->build('invalid');
    }

    #[Test]
    public function testOverrideSettersAreFluentAndBuildable(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice');

        $result = $crud
            ->rowActions(['edit'])
            ->bulkActions(['delete'])
            ->pageActions([])
            ->filters([])
            ->searchable(false)
            ->label('Fatura', 'Faturas')
            ->layout('custom-shell')
            ->capability('app/invoice:manage');

        self::assertSame($crud, $result);
        self::assertInstanceOf(PageContract::class, $crud->build('index'));
    }

    #[Test]
    public function testDefaultTitlesAreSingularNounWithoutVerb(): void
    {
        // No i18n, no label: literal singular noun for every action; no English verb.
        $crud = CrudBuilder::for('App\Entity\Invoice');

        self::assertSame('Invoice', $crud->build('index')->page->title);
        self::assertSame('Invoice', $crud->build('show')->page->title);
        self::assertSame('Invoice', $crud->build('create')->page->title);
        self::assertSame('Invoice', $crud->build('edit', ['id' => 1])->page->title);
    }

    #[Test]
    public function testSingularTitleDoesNotMangleSEndingNouns(): void
    {
        // 'Status' previously became 'Statu' (rtrim) and slug 'statuss' (naive +s).
        $crud = CrudBuilder::for('App\Entity\Status');

        self::assertSame('status', $crud->getSlug());
        self::assertSame('Status', $crud->build('create')->page->title);
        self::assertSame('Status', $crud->build('show')->page->title);
    }

    #[Test]
    public function testExplicitLabelDrivesSingularAndPlural(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice')->label('Invoice', 'Invoices');

        self::assertSame('Invoices', $crud->build('index')->page->title);
        self::assertSame('Invoice', $crud->build('show')->page->title);
        self::assertSame('Invoice', $crud->build('create')->page->title);
    }

    #[Test]
    public function testI18nEmitsEntityNounIntents(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice')->i18n('local_x');

        $show = $crud->build('show')->page->title;
        self::assertInstanceOf(Translatable::class, $show);
        self::assertSame('invoice', $show->key);
        self::assertSame('local_x', $show->domain);

        $index = $crud->build('index')->page->title;
        self::assertInstanceOf(Translatable::class, $index);
        self::assertSame('invoice_plural', $index->key);
        self::assertSame('local_x', $index->domain);
    }

    #[Test]
    public function testI18nCreateEditEmitVerbIntentInVerbDomain(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice')->i18n('local_x');

        $create = $crud->build('create')->page->title;
        self::assertInstanceOf(Translatable::class, $create);
        self::assertSame('crud_create', $create->key);
        self::assertSame('ui', $create->domain);

        $entity = $create->params['entity'];
        self::assertInstanceOf(Translatable::class, $entity);
        self::assertSame('invoice', $entity->key);
        self::assertSame('local_x', $entity->domain);

        $edit = $crud->build('edit', ['id' => 1])->page->title;
        self::assertInstanceOf(Translatable::class, $edit);
        self::assertSame('crud_edit', $edit->key);
    }

    #[Test]
    public function testVerbDomainIsOverridable(): void
    {
        $create = CrudBuilder::for('App\Entity\Invoice')->i18n('local_x', verbs: 'core')->build('create')->page->title;

        self::assertInstanceOf(Translatable::class, $create);
        self::assertSame('core', $create->domain);
    }

    #[Test]
    public function testTranslatableLabelDerivesPluralAndVerb(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice')->label(Translatable::of('inv', 'dom'));

        $index = $crud->build('index')->page->title;
        self::assertInstanceOf(Translatable::class, $index);
        self::assertSame('inv_plural', $index->key);
        self::assertSame('dom', $index->domain);

        $create = $crud->build('create')->page->title;
        self::assertInstanceOf(Translatable::class, $create);
        self::assertSame('crud_create', $create->key);
        self::assertSame('inv', $create->params['entity']->key);
    }

    #[Test]
    public function testRowActionsEmitTypedActionTargets(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice')->rowActions(['show', 'edit', 'delete']);

        $data = $crud->build('index')->layout->regions['content'][0]->jsonSerialize()['data'];
        [$show, $edit, $delete] = $data['rowActions'];

        // show -> link to entity
        self::assertSame('link', $show['target']['kind']);
        self::assertSame('/invoice/{id}', $show['target']['href']);

        // edit -> link to /{slug}/{id}/edit (default branch)
        self::assertSame('link', $edit['target']['kind']);
        self::assertSame('/invoice/{id}/edit', $edit['target']['href']);

        // delete -> DELETE request, danger, with confirmation
        self::assertSame('request', $delete['target']['kind']);
        self::assertSame('delete', $delete['target']['method']);
        self::assertSame('danger', $delete['intent']);
        self::assertArrayHasKey('confirmation', $delete);
        self::assertSame('danger', $delete['confirmation']['intent']);
        self::assertArrayNotHasKey('variant', $delete['confirmation']);
    }

    #[Test]
    public function testBulkActionsEmitTypedActionTargets(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice')->bulkActions(['archive', 'delete']);

        $data = $crud->build('index')->layout->regions['content'][0]->jsonSerialize()['data'];
        [$archive, $delete] = $data['bulkActions'];

        // non-delete bulk -> POST request, secondary, no confirmation
        self::assertSame('request', $archive['target']['kind']);
        self::assertSame('post', $archive['target']['method']);
        self::assertSame('/invoice/bulk/archive', $archive['target']['endpoint']);
        self::assertSame('secondary', $archive['intent']);
        self::assertArrayNotHasKey('confirmation', $archive);

        // delete bulk -> danger + confirmation
        self::assertSame('danger', $delete['intent']);
        self::assertArrayHasKey('confirmation', $delete);
        self::assertSame('danger', $delete['confirmation']['intent']);
        self::assertArrayNotHasKey('variant', $delete['confirmation']);
    }

    #[Test]
    public function testFiltersEmitFilterDefinitions(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice')->filters([
            new FilterDefinition(key: 'status', label: 'Status', type: FilterType::Select),
        ]);

        $data = $crud->build('index')->layout->regions['content'][0]->jsonSerialize()['data'];

        self::assertArrayHasKey('filters', $data);
        self::assertCount(1, $data['filters']['available']);
        self::assertSame('status', $data['filters']['available'][0]['key']);
        self::assertSame('select', $data['filters']['available'][0]['type']);
        self::assertSame([], $data['filters']['applied']);
    }

    #[Test]
    public function testAppliedFiltersComeFromTheBuildData(): void
    {
        $data = CrudBuilder::for('App\Entity\Invoice')->filters([
            new FilterDefinition(key: 'status', label: 'Status', type: FilterType::Select, options: [['value' => 'open', 'label' => 'Open']]),
            new FilterDefinition(key: 'period', label: 'Period', type: FilterType::DateRange, placeholder: 'Any'),
        ])->build('index', ['filters' => ['status' => ['open', 'paid'], 'period' => '2026-12']])
            ->layout->regions['content'][0]->jsonSerialize()['data'];

        self::assertSame(['status' => ['open', 'paid'], 'period' => '2026-12'], $data['filters']['applied']);
        self::assertArrayNotHasKey('placeholder', $data['filters']['available'][1]);
    }

    #[Test]
    public function testAFilterTypeADenseTableDoesNotTakeIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('a dense_table filter is select or date_range');

        CrudBuilder::for('App\Entity\Invoice')->filters([
            new FilterDefinition(key: 'q', label: 'Search', type: FilterType::Text),
        ]);
    }

    #[Test]
    public function testAppliedValuesFromTheRequestAreFilteredNotRefused(): void
    {
        // Query data the user controls: unknown keys, int keys and values of
        // the wrong shape are dropped, never a 500.
        $data = CrudBuilder::for('App\Entity\Invoice')->filters([
            new FilterDefinition(key: 'status', label: 'Status', type: FilterType::Select),
            new FilterDefinition(key: 'period', label: 'Period', type: FilterType::DateRange),
        ])->build('index', ['filters' => ['status' => ['x' => '1'], 'period' => 3, 0 => 'open', 'other' => 'y']])
            ->layout->regions['content'][0]->jsonSerialize()['data'];

        self::assertSame([], $data['filters']['applied']);
    }

    #[Test]
    public function testTheDeleteQuestionNamesTheRow(): void
    {
        $crud = static fn (): CrudBuilder => CrudBuilder::for('App\Entity\Invoice');

        self::assertSame(['title' => 'Delete', 'message' => 'Delete "{name}"?', 'intent' => 'danger', 'confirmLabel' => 'Delete'], self::deleteQuestion($crud()));
        self::assertSame('Delete Invoice {id}?', self::deleteQuestion($crud()->columns(['number', 'total']))['message']);
        self::assertSame('Delete the selected items?', self::deleteQuestion($crud()->bulkActions(['delete']), 'bulkActions')['message']);
    }

    #[Test]
    public function testTheDeleteQuestionNamesARowWhoseNameIsALink(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice')->column('name', static function (array &$column): void {
            $column['variant'] = ColumnVariant::Link;
        });

        self::assertSame('Delete "{name}"?', self::deleteQuestion($crud)['message']);
    }

    #[Test]
    public function testTheDeleteQuestionUsesTheIdWhenTheNameIsNotPlainText(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice')->column('name', static function (array &$column): void {
            $column['variant'] = ColumnVariant::Annotated;
        });

        self::assertSame('Delete Invoice {id}?', self::deleteQuestion($crud)['message']);
    }

    #[Test]
    public function testTheDeleteQuestionIsAnIntentWithI18n(): void
    {
        $crud = static fn (): CrudBuilder => CrudBuilder::for('App\Entity\Invoice')->i18n('billing', 'verbs');
        $delete = ['key' => 'crud_delete', 'domain' => 'verbs'];

        self::assertSame(
            ['title' => $delete, 'message' => ['key' => 'crud_delete_message', 'domain' => 'verbs', 'params' => ['name' => '{name}']], 'intent' => 'danger', 'confirmLabel' => $delete],
            json_decode((string) json_encode(self::deleteQuestion($crud())), true),
        );
        self::assertSame(['name' => '{id}'], json_decode((string) json_encode(self::deleteQuestion($crud()->columns(['number']))['message']['params']), true));
        self::assertSame('crud_delete_selected', self::deleteQuestion($crud()->bulkActions(['delete']), 'bulkActions')['message']['key']);
    }

    #[Test]
    public function testAFilterAndItsOptionsTakeTranslatableLabels(): void
    {
        $data = CrudBuilder::for('App\Entity\Invoice')->filters([
            new FilterDefinition(key: 'status', label: new Translatable('status', 'local_x'), type: FilterType::Select, options: [
                ['value' => 'paid', 'label' => new Translatable('paid', 'local_x')],
            ]),
        ])->build('index')->layout->regions['content'][0]->jsonSerialize()['data'];

        self::assertSame([[
            'key' => 'status',
            'label' => ['key' => 'status', 'domain' => 'local_x'],
            'type' => 'select',
            'options' => [['value' => 'paid', 'label' => ['key' => 'paid', 'domain' => 'local_x']]],
        ]], $data['filters']['available']);
        self::assertValidAgainst('DenseTableBlockData', json_decode((string) json_encode($data), true));
    }

    #[Test]
    public function testScalarOptionValuesAreWrittenAsStringsInAList(): void
    {
        $data = CrudBuilder::for('App\Entity\Invoice')->filters([
            new FilterDefinition(key: 'status', label: 'Status', type: FilterType::Select, options: [3 => ['value' => 7, 'label' => 'Paid']]),
        ])->build('index')->layout->regions['content'][0]->jsonSerialize()['data'];

        self::assertSame([['value' => '7', 'label' => 'Paid']], $data['filters']['available'][0]['options']);
    }

    #[Test]
    public function testNoFiltersOmitsFiltersKey(): void
    {
        $data = CrudBuilder::for('App\Entity\Invoice')
            ->build('index')->layout->regions['content'][0]->jsonSerialize()['data'];

        self::assertArrayNotHasKey('filters', $data);
    }

    #[Test]
    public function testDefaultIndexIsNotSearchable(): void
    {
        $options = CrudBuilder::for('App\Entity\Invoice')
            ->build('index')->layout->regions['content'][0]->jsonSerialize()['data']['options'];

        self::assertFalse($options['searchable']);
    }

    #[Test]
    public function testSearchableFlagSetsOption(): void
    {
        $options = CrudBuilder::for('App\Entity\Invoice')->searchable()
            ->build('index')->layout->regions['content'][0]->jsonSerialize()['data']['options'];

        self::assertTrue($options['searchable']);
    }

    #[Test]
    public function testCapabilityStampsGeneratedActions(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice')
            ->rowActions(['edit', 'delete'])
            ->bulkActions(['delete'])
            ->capability('app/invoice:manage');

        $contract = $crud->build('index');
        $page = $contract->page->actions[0]->jsonSerialize();
        $data = $contract->layout->regions['content'][0]->jsonSerialize()['data'];

        self::assertSame('app/invoice:manage', $page['capability']);
        self::assertSame('app/invoice:manage', $data['rowActions'][0]['capability']);
        self::assertSame('app/invoice:manage', $data['bulkActions'][0]['capability']);
    }

    #[Test]
    public function testGeneratedActionsOmitCapabilityByDefault(): void
    {
        $data = CrudBuilder::for('App\Entity\Invoice')->rowActions(['edit'])
            ->build('index')->layout->regions['content'][0]->jsonSerialize()['data'];

        self::assertArrayNotHasKey('capability', $data['rowActions'][0]);
    }

    #[Test]
    public function testSearchableColumnImpliesSearchableTable(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice')->columns(['name']);
        $crud->column('name', static function (array &$c): void {
            $c['searchable'] = true;
        });

        $data = $crud->build('index')->layout->regions['content'][0]->jsonSerialize()['data'];

        self::assertTrue($data['columns'][0]['searchable']);
        self::assertTrue($data['options']['searchable']);
    }

    #[Test]
    #[DataProvider('unsafeUrls')]
    public function testRejectsARowHrefWithAnUnsafeScheme(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);

        CrudBuilder::for('App\Entity\Invoice')->rowHref($url);
    }

    #[Test]
    #[DataProvider('safeUrls')]
    public function testAcceptsARowHrefWithASafeUrl(string $url): void
    {
        $contract = CrudBuilder::for('App\Entity\Invoice')->rowHref($url)->build('index');

        self::assertSame($url, $contract->layout->regions['content'][0]->jsonSerialize()['data']['rowHref']);
    }

    #[Test]
    public function testEntitiesEmitTheRouteMapOnEveryAction(): void
    {
        $map = ['user' => '/users/{id}'];
        $crud = CrudBuilder::for('App\Entity\Invoice');

        self::assertSame($crud, $crud->entities($map));

        foreach (['index', 'create', 'edit', 'show'] as $action) {
            self::assertSame($map, $crud->build($action)->jsonSerialize()['entities'], $action);
        }
    }

    #[Test]
    public function testEntitiesAreOmittedWhenNotSet(): void
    {
        self::assertArrayNotHasKey('entities', CrudBuilder::for('App\Entity\Invoice')->build('index')->jsonSerialize());
    }

    #[Test]
    public function testPageConfiguratorMayReplaceTheEntities(): void
    {
        $contract = CrudBuilder::for('App\Entity\Invoice')
            ->entities(['user' => '/users/{id}'])
            ->page(static function ($page): void {
                $page->entities(['team' => '/teams/{id}']);
            })
            ->build('index');

        self::assertSame(['team' => '/teams/{id}'], $contract->entities);
    }

    #[Test]
    public function testEntitiesRejectAnUnsafeScheme(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CrudBuilder::for('App\Entity\Invoice')->entities(['user' => 'data:text/html,x']);
    }

    #[Test]
    public function testEntitiesRejectAMapWithoutStringKeys(): void
    {
        /** @var array<string, string> $list a list the caller took for a map */
        $list = ['/users/{id}'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('entities must be a map with string keys');

        CrudBuilder::for('App\Entity\Invoice')->entities($list);
    }

    #[Test]
    public function testRemovingAnActionRemovesItsButtonAndItsPage(): void
    {
        $crud = CrudBuilder::for('App\Entity\Invoice')->without('create', 'edit');
        $index = $crud->build('index');

        self::assertSame([], $index->page->actions);
        self::assertSame(['delete'], array_column($index->layout->regions['content'][0]->jsonSerialize()['data']['rowActions'], 'id'));
        self::assertArrayNotHasKey('rowActions', $crud->without('delete')->build('index')->layout->regions['content'][0]->jsonSerialize()['data']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"edit" was removed');

        $crud->build('edit', ['id' => 1]);
    }

    #[Test]
    public function testAnActionTheCallerGivesStays(): void
    {
        $create = new Action('new', 'New', ActionTarget::link('/wizard'));
        $index = CrudBuilder::for('App\Entity\Invoice')->without('create', 'edit')->pageActions([$create])->rowActions(['edit'])->build('index');

        self::assertSame([$create], $index->page->actions);
        self::assertSame(['edit'], array_column($index->layout->regions['content'][0]->jsonSerialize()['data']['rowActions'], 'id'));
    }

    /** @return array<string, mixed> */
    private static function deleteQuestion(CrudBuilder $crud, string $list = 'rowActions'): array
    {
        $data = $crud->build('index')->layout->regions['content'][0]->jsonSerialize()['data'];

        return array_column($data[$list], null, 'id')['delete']['confirmation'];
    }
}
