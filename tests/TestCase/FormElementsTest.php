<?php
declare(strict_types=1);

namespace Uikit\Test\TestCase;

use App\Application;
use ArrayIterator;
use Cake\Datasource\Paging\PaginatedResultSet;
use Cake\Http\ServerRequest;
use PHPUnit\Framework\TestCase;
use Uikit\View\AppView;

class FormElementsTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        $app = new Application(CONFIG);
        $app->bootstrap();
        $app->pluginBootstrap();
    }

    public function testCheckboxRendersLabelAndCheckedState(): void
    {
        $view = new AppView(new ServerRequest());
        $html = $view->element('Uikit.checkbox', [
            'field' => 'active',
            'label' => 'Active',
            'options' => ['checked' => true],
        ]);
        self::assertStringContainsString('uk-checkbox uk-margin-small-right', $html);
        self::assertStringContainsString('checked="checked"', $html);
        self::assertStringContainsString('Active</label>', $html);
    }

    public function testPreviousNextRetainsQueryParameters(): void
    {
        $request = new ServerRequest(['url' => '/items', 'query' => ['search' => 'example', 'page' => '2']]);
        $view = new AppView($request);
        $results = new PaginatedResultSet(new ArrayIterator([]), [
            'currentPage' => 2,
            'hasPrevPage' => true,
            'hasNextPage' => true,
        ]);
        $html = $view->element('Uikit.prev_next_paginator', ['results' => $results]);
        self::assertStringContainsString('search=example', $html);
        self::assertStringContainsString('page=3', $html);
        self::assertStringContainsString('Previous', $html);
        self::assertStringContainsString('Next', $html);
    }
}
