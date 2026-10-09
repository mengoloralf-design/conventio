<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\Mime\Part\DataPart;


class YouTrustService
{
    public function __construct(
        private readonly HttpClientInterface $client,
        #[Autowire(env: 'YOUTRUST_API_BASE_URL')]
        private readonly string $yousignApiUrl,
        #[Autowire(env: 'YOUTRUST_API_KEY')]
        private readonly string $yousignApiKey,
    ) {}

    private function getHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->yousignApiKey,
        ];
    }

    /**
     * 1. Initier une Signature Request
     */
    public function initiateSignatureRequest(array $config): array
    {
        $payload = [
            'delivery_mode' => 'email',
            'reminder_settings' => [
                'interval_in_days' => $config['reminder_interval'] ?? 1,
                'max_occurrences' => $config['max_occurrences'] ?? 5,
            ],
            'email_notification' => [
                'sender' => [
                    'type' => 'custom',
                    'custom_name' => $config['custom_name'],
                ],
                'custom_text' => [
                    'request_subject' => $config['request_subject'],
                    'request_body' => $config['request_body'],
                    'reminder_subject' => $config['reminder_subject'],
                    'reminder_body' => $config['reminder_body'],
                ],
            ],
            'name' => $config['name'],
            'ordered_signers' => true,
            'smart_anchors_resolution' => 'on_activation',
            'timezone' => 'Europe/Paris',
            'external_id' => $config['external_id'],
            'audit_trail_locale' => 'fr',
            'signers_allowed_to_decline' => false,
        ];

        $response = $this->client->request('POST', $this->yousignApiUrl . '/signature_requests', [
            'headers' => $this->getHeaders(),
            'json' => $payload,
        ]);

        return $response->toArray();
    }

    /**
     * 2. Lister les Signature Requests
     */
    public function listSignatureRequests(): array
    {
        $response = $this->client->request('GET', $this->yousignApiUrl . '/signature_requests', [
            'headers' => $this->getHeaders(),
        ]);

        return $response->toArray();
    }

    /**
     * 3. Annuler une Signature Request
     */
    public function cancelSignatureRequest(string $signatureRequestId, string $reason = 'custom_reason'): array
    {
        $response = $this->client->request('POST', sprintf('%s/signature_requests/%s/cancel', $this->yousignApiUrl, $signatureRequestId), [
            'headers' => $this->getHeaders(),
            'json' => ['reason' => $reason],
        ]);

        return $response->toArray();
    }

    /**
     * 4. Upload un Document
     */
    public function uploadDocument(string $signatureRequestId, string $filePath, string $nature = 'signable_document', bool $parseAnchors = true): array
    {
        $formData = new FormDataPart([
            'nature' => $nature,
            'parse_anchors' => $parseAnchors ? 'true' : 'false',
            'file' => DataPart::fromPath($filePath),
        ]);

        // On fusionne l'auth/accept avec les headers générés par FormDataPart (qui incluent le bon Content-Type + boundary)
        $headers = array_merge(
            $this->getHeaders(),
            $formData->getPreparedHeaders()->toArray()
        );

        $response = $this->client->request('POST', sprintf('%s/signature_requests/%s/documents', $this->yousignApiUrl, $signatureRequestId), [
            'headers' => $headers,
            'body' => $formData->bodyToIterable(),
        ]);

        return $response->toArray();
    }
    /**
     * 5. Lister les documents
     */
    public function listDocuments(string $signatureRequestId): array
    {
        $response = $this->client->request('GET', sprintf('%s/signature_requests/%s/documents', $this->yousignApiUrl, $signatureRequestId), [
            'headers' => $this->getHeaders(),
        ]);

        return $response->toArray();
    }

    /**
     * 6. Supprimer un document
     */
    public function deleteDocument(string $signatureRequestId, string $documentId): void
    {
        $this->client->request('DELETE', sprintf('%s/signature_requests/%s/documents/%s', $this->yousignApiUrl, $signatureRequestId, $documentId), [
            'headers' => $this->getHeaders(),
        ]);
    }

    /**
     * 7. Créer un signataire
     */
    public function createSigner(
        string $signatureRequestId,
        string $firstName,
        string $lastName,
        string $email,
        string $phone,
        string $locale = 'fr',
        string $signatureLevel = 'electronic_signature',
        string $deliveryMode = 'email',
        string $authMode = 'otp_sms'
    ): array {
        $payload = [
            'info' => [
                'locale' => $locale,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'phone_number' => $phone,
            ],
            'signature_level' => $signatureLevel,
            'delivery_mode' => $deliveryMode,
            'signature_authentication_mode' => $authMode,
        ];

        $response = $this->client->request('POST', sprintf('%s/signature_requests/%s/signers', $this->yousignApiUrl, $signatureRequestId), [
            'headers' => $this->getHeaders(),
            'json' => $payload,
        ]);

        return $response->toArray();
    }

    /**
     * 8. Lister les signataires
     */
    public function listSigners(string $signatureRequestId): array
    {
        $response = $this->client->request('GET', sprintf('%s/signature_requests/%s/signers', $this->yousignApiUrl, $signatureRequestId), [
            'headers' => $this->getHeaders(),
        ]);

        return $response->toArray();
    }

    /**
     * 9. Supprimer un signataire
     */
    public function deleteSigner(string $signatureRequestId, string $signerId): void
    {
        $this->client->request('DELETE', sprintf('%s/signature_requests/%s/signers/%s', $this->yousignApiUrl, $signatureRequestId, $signerId), [
            'headers' => $this->getHeaders(),
        ]);
    }

    /**
     * 10. Activer la Signature Request
     */
    public function activateSignatureRequest(string $signatureRequestId): array
    {
        $response = $this->client->request('POST', sprintf('%s/signature_requests/%s/activate', $this->yousignApiUrl, $signatureRequestId), [
            'headers' => $this->getHeaders(),
        ]);

        return $response->toArray();
    }

    /**
     * Processus complet direct
     */
    public function executeConventionStageWorkflow(array $config, string $pdfPath, array $signers): array
    {
        if (count($signers) !== 3) {
            throw new \InvalidArgumentException('Il faut exactement 3 signataires.');
        }

        // 1. Init
        $signatureRequest = $this->initiateSignatureRequest($config);
        $requestId = $signatureRequest['id'];

        // 2. Doc
        $response = $this->uploadDocument($requestId, $pdfPath);

        // 3. Signataires
        foreach ($signers as $signer) {
            $this->createSigner(
                $requestId,
                $signer['firstName'],
                $signer['lastName'],
                $signer['email'],
                $signer['phone']
            );
        }

        // 4. Activation
        return $this->activateSignatureRequest($requestId);
    }

    public function listeSignatureRequests(): array
    {
        $response = $this->client->request('GET', $this->baseUrl . '/signature_requests', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Accept' => 'application/json',
            ],
        ]);

        $data = $response->toArray();

        // Si la liste est encapsulée dans 'items' ou 'data'
        return $data['items'] ?? $data['data'] ?? $data;
    }
}
