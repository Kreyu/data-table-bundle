<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\IsSignatureValid;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/export/{file}/{name}', name: 'download_export', methods: [Request::METHOD_GET])]
#[IsSignatureValid]
class DownloadExportController extends AbstractController
{
    public function __construct(
        private readonly Filesystem $filesystem,
    ) {}

    public function __invoke(string $file, string $name): Response
    {
        $path = Path::join(sys_get_temp_dir(), $file);
        $isStored = $this->filesystem->exists($path);

        if (!$isStored) {
            throw $this->createNotFoundException(sprintf('The export "%s" was already downloaded.', $name));
        }

        return $this->file($path, $name)->deleteFileAfterSend();
    }
}
