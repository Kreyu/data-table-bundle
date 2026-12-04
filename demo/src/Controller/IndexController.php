<?php

declare(strict_types=1);

namespace App\Controller;

use App\DataTable\Feature;
use App\DataTable\Theme;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/', name: 'index')]
class IndexController extends AbstractController
{
    public function __invoke(): Response
    {
        return $this->render('index.html.twig', [
            'theme' => null,
            'themes' => Theme::cases(),
            'feature' => null,
            'features' => Feature::cases(),
        ]);
    }
}
