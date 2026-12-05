<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action\Type;

use Kreyu\Bundle\DataTableBundle\Action\ActionInterface;
use Kreyu\Bundle\DataTableBundle\Action\ActionView;
use Kreyu\Bundle\DataTableBundle\Column\ColumnValueView;
use Kreyu\Bundle\DataTableBundle\DataTableView;
use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class FormActionType extends AbstractActionType
{
    use ResolvesActionUrlTrait;

    public function __construct(
        private readonly ?CsrfTokenManagerInterface $csrfTokenManager = null,
        ?UrlGeneratorInterface $urlGenerator = null,
    ) {
        $this->urlGenerator = $urlGenerator;
    }

    public function buildView(ActionView $view, ActionInterface $action, array $options): void
    {
        $actionUrl = $this->resolveActionUrl($view, $options, 'action');
        $columnValueView = $view->parent;

        if ($columnValueView instanceof ColumnValueView) {
            $options = $this->resolveRowActionClosures(
                $options,
                ['method', 'button_attr', 'csrf_token_id'],
                $columnValueView,
            );
        }

        if ($options['csrf_token_id'] instanceof \Closure) {
            throw new LogicException(
                'Closure used for option "csrf_token_id", but it\'s only available for row actions.',
            );
        }

        /** @var string $methodOption */
        $methodOption = $options['method'];

        $method = strtoupper($methodOption);
        $htmlFriendlyMethod = $method;

        if (!in_array($method, ['GET', 'POST'], strict: true)) {
            $htmlFriendlyMethod = 'POST';
        }

        $hasCsrfTokenId = $options['csrf_token_id'] !== null;

        if ($hasCsrfTokenId && $method === 'GET') {
            throw new LogicException(
                'Option "csrf_token_id" cannot be used with method "GET", because the token would be sent in the URL. Remove the "method" option, or set it to "POST".',
            );
        }

        $view->vars = array_replace($view->vars, [
            'method' => $method,
            'html_friendly_method' => $htmlFriendlyMethod,
            'action' => $actionUrl ?? '#',
            'button_attr' => $options['button_attr'],
            'form_id' => $this->getFormId($view, $action),
            'csrf_token' => $this->getCsrfToken($options['csrf_token_id']),
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'method' => static fn (Options $options): string => $options['csrf_token_id'] === null ? 'GET' : 'POST',
                'action' => null,
                'button_attr' => [],
                'csrf_token_id' => null,
            ])
            ->setAllowedTypes('method', ['string', \Closure::class])
            ->setAllowedTypes('action', ['null', 'string', \Closure::class])
            ->setAllowedTypes('button_attr', ['array', \Closure::class])
            ->setAllowedTypes('csrf_token_id', ['null', 'string', \Closure::class])
        ;

        $this->defineRouteOptions($resolver);
    }

    private function getCsrfToken(mixed $csrfTokenId): ?string
    {
        if ($csrfTokenId === null) {
            return null;
        }

        $isString = is_string($csrfTokenId);

        if (!$isString) {
            throw new LogicException(sprintf(
                'Option "csrf_token_id" must resolve to a string or null, "%s" given.',
                get_debug_type($csrfTokenId),
            ));
        }

        if ($this->csrfTokenManager === null) {
            throw new LogicException(
                'Option "csrf_token_id" requires "symfony/security-csrf". Run "composer require symfony/security-csrf" and enable "framework.csrf_protection".',
            );
        }

        return $this->csrfTokenManager->getToken($csrfTokenId)->getValue();
    }

    private function getFormId(ActionView $view, ActionInterface $action): string
    {
        /** @var DataTableView $dataTable */
        $dataTable = $view->vars['data_table'];

        /** @var string $dataTableName */
        $dataTableName = $dataTable->vars['name'];

        $formId = $dataTableName.'-action-'.$action->getName().'-form';

        if ($view->parent instanceof ColumnValueView) {
            $formId .= '-'.$view->parent->parent->index;
        }

        return $formId;
    }
}
