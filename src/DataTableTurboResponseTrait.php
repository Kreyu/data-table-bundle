<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle;

use Kreyu\Bundle\DataTableBundle\Exception\LogicException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Service\Attribute\Required;
use Twig\Environment;

/**
 * @see https://data-table-bundle.swroblewski.pl/docs/features/asynchronicity
 */
trait DataTableTurboResponseTrait
{
    protected ?Environment $twig = null;

    #[Required]
    public function setTwig(?Environment $twig): void
    {
        $this->twig = $twig;
    }

    public function createDataTableTurboResponse(
        DataTableInterface $dataTable,
    ): Response {
        if ($this->twig === null) {
            throw new LogicException(sprintf(
                'You cannot use "%s::createDataTableTurboResponse()" on a controller without Twig.',
                static::class,
            ));
        }

        return new Response(
            $this->twig
                ->createTemplate('{{ data_table(dataTableContent) }}')
                ->render([
                    'dataTableContent' => $dataTable->createView(),
                ]),
        );
    }
}
