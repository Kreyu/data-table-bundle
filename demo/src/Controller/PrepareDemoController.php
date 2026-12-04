<?php

declare(strict_types=1);

namespace App\Controller;

use App\DataTable\Feature;
use App\DataTable\Theme;
use App\Doctrine\VisitorDatabase;
use App\Form\PrepareDemo;
use App\Form\PrepareDemoType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/prepare', name: 'demo_prepare', methods: [Request::METHOD_GET, Request::METHOD_POST])]
class PrepareDemoController extends AbstractController
{
    /**
     * @invariant Rejects "//host", "/\host" and control characters: browsers read all three as another host.
     */
    private const string LOCAL_PATH_PATTERN = '#^/(?![/\\\\])[\x21-\x5B\x5D-\x7E]*$#';

    public function __construct(
        private readonly VisitorDatabase $visitorDatabase,
    ) {}

    public function __invoke(Request $request, #[MapQueryParameter] string $target = '/'): Response
    {
        $prepareDemo = new PrepareDemo($target);
        $form = $this->createForm(PrepareDemoType::class, $prepareDemo);
        $form->handleRequest($request);
        $isPrepareRequested = $form->isSubmitted() && $form->isValid();

        if ($isPrepareRequested) {
            $this->visitorDatabase->prepare();

            return $this->redirect($this->resolveRedirectTarget($prepareDemo->getTarget()), Response::HTTP_SEE_OTHER);
        }

        return $this->render('prepare_demo.html.twig', [
            'form' => $form,
            'idleMinutes' => VisitorDatabase::IDLE_LIFETIME_MINUTES,
            'theme' => null,
            'themes' => Theme::cases(),
            'feature' => null,
            'features' => Feature::cases(),
        ]);
    }

    private function resolveRedirectTarget(string $target): string
    {
        $isLocalPath = preg_match(self::LOCAL_PATH_PATTERN, $target) === 1;

        if ($isLocalPath) {
            return $target;
        }

        return $this->generateUrl('index');
    }
}
