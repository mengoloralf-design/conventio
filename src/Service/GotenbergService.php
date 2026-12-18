<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class GotenbergService
{
    public function __construct(
        private readonly HttpClientInterface $client,
        #[Autowire(param: 'gotenberg.base_url')]
        private readonly string $gotenbergBaseUrl,
    ) {}

    /**
     * Convertit un fichier DOCX (ou tout format supporté par LibreOffice) en PDF.
     *
     * @param string $filePath Chemin vers le fichier source (.docx, .odt, .xlsx, .pptx...)
     *
     * @return string Le contenu binaire du PDF généré
     */
    public function convertToPdf(string $filePath): string
    {
        if (!is_file($filePath)) {
            throw new \InvalidArgumentException(sprintf('Le fichier "%s" n\'existe pas.', $filePath));
        }

        $formData = new FormDataPart([
            // Le nom du fichier détermine le format d'entrée détecté par Gotenberg
            'files' => DataPart::fromPath($filePath, basename($filePath)),
        ]);

        $response = $this->client->request(
            'POST',
            sprintf('%s/forms/libreoffice/convert', $this->gotenbergBaseUrl),
            [
                'headers' => $formData->getPreparedHeaders()->toArray(),
                'body' => $formData->bodyToIterable(),
            ]
        );

        $contentType = $response->getHeaders()['content-type'][0] ?? '';
        if (!str_contains($contentType, 'application/pdf')) {
            throw new \RuntimeException(sprintf(
                'Gotenberg n\'a pas renvoyé de PDF (content-type: %s).',
                $contentType ?: 'inconnu'
            ));
        }

        return $response->getContent();
    }

    /**
     * Convertit un fichier DOCX en PDF et l'écrit sur le disque.
     *
     * @return string Le chemin du fichier PDF généré
     */
    public function convertToPdfFile(string $filePath, string $outputPath): string
    {
        $pdfContent = $this->convertToPdf($filePath);

        $directory = dirname($outputPath);
        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        file_put_contents($outputPath, $pdfContent);

        return $outputPath;
    }

    /**
     * Vérifie que le service Gotenberg est joignable.
     */
    public function isHealthy(): bool
    {
        try {
            $response = $this->client->request('GET', sprintf('%s/health', $this->gotenbergBaseUrl));

            return $response->getStatusCode() === 200;
        } catch (\Throwable) {
            return false;
        }
    }
}
