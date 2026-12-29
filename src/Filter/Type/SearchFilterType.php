<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Filter\Type;

use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Kreyu\Bundle\DataTableBundle\Filter\FilterBuilderInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterData;
use Kreyu\Bundle\DataTableBundle\Filter\FilterHandlerInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;
use Kreyu\Bundle\DataTableBundle\Filter\FilterView;
use Kreyu\Bundle\DataTableBundle\Query\CallbackProxyQuery;
use Kreyu\Bundle\DataTableBundle\Query\ProxyQueryInterface;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * @see https://data-table-bundle.swroblewski.pl/reference/types/filter/search
 */
class SearchFilterType extends AbstractFilterType implements SearchFilterTypeInterface, FilterHandlerInterface
{
    public function buildFilter(FilterBuilderInterface $builder, array $options): void
    {
        $builder->setHandler($this);
    }

    public function buildView(FilterView $view, FilterInterface $filter, FilterData $data, array $options): void
    {
        $this->ensureSearchable($filter, $filter->getDataTable()->getQuery());
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'form_type' => SearchType::class,
                'label' => false,
                'handler' => null,
            ])
            ->setAllowedTypes('handler', ['null', 'callable'])
            ->addNormalizer('form_options', static function (Options $options, array $value): array {
                /** @var array<string, mixed> $value */
                /** @var array<string, mixed> $attributes */
                $attributes = $value['attr'] ?? [];

                return [...$value, 'attr' => $attributes + ['placeholder' => self::getPlaceholder($value)]];
            })
        ;
    }

    public function handle(ProxyQueryInterface $query, FilterData $data, FilterInterface $filter): void
    {
        $this->ensureSearchable($filter, $query);

        $search = (string) $data->getValue();

        /** @var (callable(ProxyQueryInterface, string, FilterInterface): mixed)|null $handler */
        $handler = $filter->getConfig()->getOption('handler');

        if ($handler !== null) {
            $handler($query, $search, $filter);
        } elseif ($query instanceof CallbackProxyQuery) {
            $query->search($search);
        }
    }

    /**
     * @throws LogicException when nothing would receive the searched text
     */
    private function ensureSearchable(FilterInterface $filter, ProxyQueryInterface $query): void
    {
        $hasHandler = $filter->getConfig()->getOption('handler') !== null;

        if (!$hasHandler && !$query instanceof CallbackProxyQuery) {
            throw new LogicException(sprintf(
                'Search filter "%s" needs the "handler" option, unless the data of the table is a closure.',
                $filter->getName(),
            ));
        }
    }

    /**
     * @invariant Symfony's form themes fail on a translatable placeholder in fields without translations
     *            or with parameters for their attributes, so these get plain text.
     *
     * @param array<string, mixed> $formOptions
     */
    private static function getPlaceholder(array $formOptions): string|TranslatableMessage
    {
        $placeholder = 'Search...';
        $isTranslationDisabled = ($formOptions['translation_domain'] ?? null) === false;
        $hasAttributeParameters = ($formOptions['attr_translation_parameters'] ?? []) !== [];

        if ($isTranslationDisabled || $hasAttributeParameters) {
            return $placeholder;
        }

        return new TranslatableMessage($placeholder, domain: 'KreyuDataTable');
    }
}
