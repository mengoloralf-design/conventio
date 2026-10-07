<?php

namespace App\Controller;

use App\Service\YouTrustService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Contrôleur pour gérer les signatures via YouTrust (ex-YouSign).
 * 
 * @package App\Controller
 */
class SignatureController extends AbstractController
{
    // =========================================================================
    // 🔍 TEST : Vérifier la connexion à YouTrust
    // =========================================================================
    
    #[Route('/api/signature/test-connection', name: 'app_test_youtrust_connection', methods: ['GET'])]
    public function testConnection(YouTrustService $youTrustService): JsonResponse
    {
        try {
            // Teste une requête simple (liste des demandes)
            $signatureRequests = $youTrustService->listSignatureRequests();
            
            return $this->json([
                'success' => true,
                'message' => '✅ Connexion à YouTrust OK !',
                'data' => [
                    'total_requests' => count($signatureRequests['signature_requests'] ?? []),
                    'api_version' => 'v3',
                ],
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => '❌ Erreur de connexion : ' . $e->getMessage(),
                'code' => $e->getCode(),
            ], 500);
        }
    }

    // =========================================================================
    // 📄 SIGNATURE COMPLÈTE : Créer une demande de signature
    // =========================================================================
    
    #[Route('/api/signature/create', name: 'app_create_signature_request', methods: ['POST'])]
    public function createSignature(Request $request, YouTrustService $youTrustService): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        // Validation rapide
        if (empty($data)) {
            return $this->json([
                'success' => false,
                'message' => '❌ Aucune donnée reçue',
            ], 400);
        }

        try {
            // 1. Configuration de la demande
            $config = [
                'name' => $data['name'] ?? 'Demande de signature - ' . date('Y-m-d H:i:s'),
                'external_id' => $data['external_id'] ?? uniqid('sig_'),
                'custom_name' => $data['sender_name'] ?? 'Mon Entreprise',
                'request_subject' => $data['email_subject'] ?? 'Document à signer',
                'request_body' => $data['email_body'] ?? 'Bonjour, veuillez signer ce document.',
                'reminder_subject' => $data['reminder_subject'] ?? 'Rappel : Signature en attente',
                'reminder_body' => $data['reminder_body'] ?? 'N\'oubliez pas de signer le document.',
                'reminder_interval' => $data['reminder_interval'] ?? 3, // jours
                'max_occurrences' => $data['max_reminders'] ?? 3,
            ];

            // 2. Chemin du PDF
            $pdfPath = $data['pdf_path'] ?? null;
            
            if (!$pdfPath || !file_exists($pdfPath)) {
                return $this->json([
                    'success' => false,
                    'message' => '❌ Fichier PDF introuvable : ' . $pdfPath,
                ], 400);
            }

            // 3. Signataires (au moins 1 requis)
            $signers = [];
            if (!empty($data['signers']) && is_array($data['signers'])) {
                foreach ($data['signers'] as $signerData) {
                    if (!empty($signerData['email'])) {
                        $signers[] = [
                            'firstName' => $signerData['firstName'] ?? $signerData['firstname'] ?? 'Prénom',
                            'lastName'  => $signerData['lastName'] ?? $signerData['lastname'] ?? 'Nom',
                            'email'     => $signerData['email'],
                            'phone'     => $signerData['phone'] ?? '+33600000000',
                        ];
                    }
                }
            }

            if (empty($signers)) {
                return $this->json([
                    'success' => false,
                    'message' => '❌ Au moins un signataire est requis',
                ], 400);
            }

            // 4. Exécute le workflow complet
            $result = $youTrustService->executeConventionStageWorkflow(
                $config,
                $pdfPath,
                $signers
            );

            return $this->json([
                'success' => true,
                'message' => '✅ Demande de signature créée avec succès !',
                'signature_request' => [
                    'id' => $result['id'] ?? null,
                    'name' => $config['name'],
                    'status' => $result['status'] ?? 'created',
                    'signers_count' => count($signers),
                ],
                'youtrust_response' => $result,
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => '❌ Erreur : ' . $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $this->getParameter('kernel.debug') ? $e->getTraceAsString() : null,
            ], 500);
        }
    }

    // =========================================================================
    // 📊 STATUT : Lister les demandes de signature
    // =========================================================================
    
    #[Route('/api/signature/list', name: 'app_list_signature_requests', methods: ['GET'])]
    public function listSignatureRequests(YouTrustService $youTrustService): JsonResponse
    {
        try {
            $signatureRequests = $youTrustService->listSignatureRequests();
            
            $formattedRequests = [];
            foreach ($signatureRequests['signature_requests'] ?? [] as $req) {
                $formattedRequests[] = [
                    'id' => $req['id'],
                    'name' => $req['name'],
                    'status' => $req['status'],
                    'created_at' => $req['created_at'],
                    'updated_at' => $req['updated_at'],
                    'signers' => $req['signers'] ?? [],
                ];
            }

            return $this->json([
                'success' => true,
                'count' => count($formattedRequests),
                'requests' => $formattedRequests,
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => '❌ Erreur : ' . $e->getMessage(),
            ], 500);
        }
    }

    // =========================================================================
    // 🗑️  ANNULER : Annuler une demande de signature
    // =========================================================================
    
    #[Route('/api/signature/{id}/cancel', name: 'app_cancel_signature_request', methods: ['POST'])]
    public function cancelSignatureRequest(
        string $id,
        Request $request,
        YouTrustService $youTrustService
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        $reason = $data['reason'] ?? 'Annulation par l\'administrateur';

        try {
            $result = $youTrustService->cancelSignatureRequest($id, $reason);
            
            return $this->json([
                'success' => true,
                'message' => '✅ Demande de signature annulée',
                'request_id' => $id,
                'reason' => $reason,
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => '❌ Erreur : ' . $e->getMessage(),
            ], 500);
        }
    }

    // =========================================================================
    // 📥 UPLOAD : Ajouter un document à une demande existante
    // =========================================================================
    
    #[Route('/api/signature/{id}/upload-document', name: 'app_upload_document', methods: ['POST'])]
    public function uploadDocument(
        string $id,
        Request $request,
        YouTrustService $youTrustService
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        $filePath = $data['file_path'] ?? null;

        if (!$filePath || !file_exists($filePath)) {
            return $this->json([
                'success' => false,
                'message' => '❌ Fichier introuvable : ' . $filePath,
            ], 400);
        }

        try {
            $result = $youTrustService->uploadDocument(
                $id,
                $filePath,
                $data['nature'] ?? 'signable_document',
                $data['parse_anchors'] ?? true
            );

            return $this->json([
                'success' => true,
                'message' => '✅ Document uploadé avec succès',
                'document' => $result,
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => '❌ Erreur : ' . $e->getMessage(),
            ], 500);
        }
    }

    // =========================================================================
    // 👥 SIGNATAIRES : Lister les signataires d'une demande
    // =========================================================================
    
    #[Route('/api/signature/{id}/signers', name: 'app_list_signers', methods: ['GET'])]
    public function listSigners(
        string $id,
        YouTrustService $youTrustService
    ): JsonResponse {
        try {
            $signers = $youTrustService->listSigners($id);
            
            return $this->json([
                'success' => true,
                'signature_request_id' => $id,
                'signers' => $signers['signers'] ?? [],
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => '❌ Erreur : ' . $e->getMessage(),
            ], 500);
        }
    }
}
