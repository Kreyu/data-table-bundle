<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Tests\Unit\Action\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Action\Type\FormActionType;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\ValueRowView;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class FormActionTypeTest extends TestCase
{
    public function testRowClosureCsrfTokenIdPutsTokenInView(): void
    {
        $csrfTokenManager = $this->createStub(CsrfTokenManagerInterface::class);
        $csrfTokenManager
            ->method('getToken')
            ->willReturnCallback(static fn (string $id) => new CsrfToken($id, 'token-'.$id))
        ;

        $view = $this->createRowActionView(rowValue: 7);

        $this->buildView(new FormActionType($csrfTokenManager), $view, [
            'method' => 'POST',
            'csrf_token_id' => static fn (int $id) => 'delete-'.$id,
        ]);

        $this->assertSame('token-delete-7', $view->vars['csrf_token']);
    }

    public function testCsrfTokenIdSwitchesDefaultMethodToPost(): void
    {
        $csrfTokenManager = $this->createStub(CsrfTokenManagerInterface::class);
        $csrfTokenManager
            ->method('getToken')
            ->willReturnCallback(static fn (string $id) => new CsrfToken($id, 'token-'.$id))
        ;

        $view = $this->createRowActionView(rowValue: 7);

        $this->buildView(new FormActionType($csrfTokenManager), $view, [
            'csrf_token_id' => 'delete',
        ]);

        $this->assertSame('POST', $view->vars['method']);
    }

    public function testCsrfTokenIdWithExplicitGetMethodThrows(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches('/^Option "csrf_token_id" cannot be used with method "GET"/');

        $csrfTokenManager = $this->createStub(CsrfTokenManagerInterface::class);

        $this->buildView(new FormActionType($csrfTokenManager), $this->createRowActionView(rowValue: 7), [
            'method' => 'GET',
            'csrf_token_id' => 'delete',
        ]);
    }

    public function testCsrfTokenIdWithoutManagerThrows(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches('/^Option "csrf_token_id" requires "symfony\/security-csrf"\./');

        $this->buildView(new FormActionType(), $this->createRowActionView(rowValue: 7), [
            'method' => 'POST',
            'csrf_token_id' => 'delete',
        ]);
    }

    public function testCsrfTokenIdClosureOnGlobalActionThrows(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches(
            '/^Closure used for option "csrf_token_id", but it\'s only available for row actions\.$/',
        );

        $csrfTokenManager = $this->createStub(CsrfTokenManagerInterface::class);

        $this->buildView(new FormActionType($csrfTokenManager), new ActionView($this->createDataTableView()), [
            'csrf_token_id' => static fn () => 'delete',
        ]);
    }

    public function testRouteParameterWithoutAKeyIsReadFromTheRow(): void
    {
        $routes = new RouteCollection();
        $routes->add('product_delete', new Route('/products/{id}/delete'));

        $type = new FormActionType(urlGenerator: new UrlGenerator($routes, new RequestContext()));
        $options = ['route' => 'product_delete', 'route_params' => ['id', 'theme' => 'dark']];

        $view = $this->createRowActionView(rowValue: 'not the row', rowData: ['id' => 7]);
        $view->vars['name'] = 'delete';

        $this->buildView($type, $view, $options);

        $this->assertSame('/products/7/delete?theme=dark', $view->vars['action']);

        $globalActionView = new ActionView($this->createDataTableView());
        $globalActionView->vars['name'] = 'delete';

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches('/^Option "route_params" of the "delete" action reads "id" from the row/');

        $this->buildView($type, $globalActionView, $options);
    }

    private function buildView(FormActionType $type, ActionView $view, array $options): void
    {
        $resolver = new OptionsResolver();
        $type->configureOptions($resolver);

        $action = $this->createStub(ActionInterface::class);
        $action->method('getName')->willReturn('delete');

        $view->vars['identifier'] = 'products--row-action--delete';

        $type->buildView($view, $action, $resolver->resolve($options));
    }

    private function createRowActionView(mixed $rowValue, mixed $rowData = null): ActionView
    {
        $columnValueView = new ColumnValueView(new ValueRowView($this->createDataTableView(), 0, $rowData));
        $columnValueView->value = $rowValue;

        return new ActionView($columnValueView);
    }

    private function createDataTableView(): DataTableView
    {
        $dataTableView = new DataTableView();
        $dataTableView->vars['name'] = 'products';

        return $dataTableView;
    }
}
