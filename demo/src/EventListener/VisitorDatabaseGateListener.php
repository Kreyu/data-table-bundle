<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Controller\PrepareDemoController;
use App\Doctrine\VisitorDatabase;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @invariant Only the app's own controllers are gated; the profiler, toolbar and error pages don't extend AbstractController.
 */
#[AsEventListener]
class VisitorDatabaseGateListener
{
    public function __construct(
        private readonly VisitorDatabase $visitorDatabase,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    public function __invoke(ControllerEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $controller = $event->getController();

        if (!$controller instanceof AbstractController) {
            return;
        }

        if ($controller instanceof PrepareDemoController) {
            return;
        }

        $isPrepared = $this->visitorDatabase->isPrepared();

        if ($isPrepared) {
            return;
        }

        $gateUrl = $this->urlGenerator->generate('demo_prepare', ['target' => $event->getRequest()->getRequestUri()]);

        $event->setController(static fn (): Response => new RedirectResponse($gateUrl, Response::HTTP_SEE_OTHER));
    }
}
