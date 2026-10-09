<?php


namespace App\Controller;

use App\Service\YouTrustService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\VarDumper\VarDumper;

class StageController extends AbstractController
{
    #[Route('/convention/signer', name: 'app_sign_convention', methods: ['POST', 'GET'])]
    public function sign(YouTrustService $youTrustService): JsonResponse
    {
        // 1. Tes paramètres dynamiques
        $config = [
            'name' => 'Convention - Jean Dupont',
            'external_id' => '2422',
            'custom_name' => 'Lycée Gabriel Fauré',
            'request_subject' => 'Convention de stage de Jean Dupont à signer',
            'request_body' => 'Merci d\'accueillir tel étudiant et de signer sa convention de stage.',
            'reminder_subject' => '[Rappel]: Convention de stage de Jean Dupont à signer',
            'reminder_body' => 'Vous n\'avez pas eu le temps de signer ?',
            'reminder_interval' => 1,
            'max_occurrences' => 5,
        ];

        // 2. Les 3 signataires
        $signers = [
            ['firstName' => 'Etienne', 'lastName' => 'Buffet', 'email' => 'conventio-test-01@lycee-faure.fr', 'phone' => '+33667039601'],
            ['firstName' => 'Marie', 'lastName' => 'Curie', 'email' => 'conventio-test-02@lycee-faure.fr', 'phone' => '+33667039602'],
            ['firstName' => 'Proviseur', 'lastName' => 'Lycée', 'email' => 'conventio-test-03@lycee-faure.fr', 'phone' => '+33667039603'],
        ];

        // 3. Chemin vers le document PDF à signer
        $pdfPath = $this->getParameter('kernel.project_dir') . '/public/pdf/convention-template.pdf';

        try {
            // Lancement du workflow complet
            $result = $youTrustService->executeConventionStageWorkflow($config, $pdfPath, $signers);

            return $this->json([
                'status' => 'success',
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
