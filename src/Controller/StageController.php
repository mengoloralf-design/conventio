<?php

namespace App\Controller;

use App\Service\YouTrustService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class StageController extends AbstractController
{
    #[Route('/convention/test', name: 'app_stage_test', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('stage/test.html.twig');
    }

    #[Route('/convention/signer', name: 'app_sign_convention', methods: ['POST', 'GET'])]
    public function sign(Request $request, YouTrustService $youTrustService): Response
    {
        // 1. Récupération des données envoyées depuis le formulaire HTML
        $config = [
            'name' => $request->request->get('name', 'Convention - Jean Dupont'),
            'external_id' => '2422',
            'custom_name' => $request->request->get('custom_name', 'Lycée Gabriel Fauré'),
            'request_subject' => 'Convention de stage à signer',
            'request_body' => 'Merci de signer la convention de stage.',
            'reminder_subject' => '[Rappel]: Convention à signer',
            'reminder_body' => 'N\'oubliez pas de signer votre document.',
            'reminder_interval' => 1,
            'max_occurrences' => 5,
        ];

// Utilise des fallback (ex: (string)... ?? 'Valeur') pour éviter qu'un 'null' ne casse le typage PHP
        $signers = [
            [
                'firstName' => (string) $request->request->get('signer1_firstname', 'Etienne'),
                'lastName'  => (string) $request->request->get('signer1_lastname', 'Buffet'),
                'email'     => (string) $request->request->get('signer1_email', 'conventio-test-01@lycee-faure.fr'),
                'phone'     => (string) $request->request->get('signer1_phone', '+33667039601'),
            ],
            [
                'firstName' => (string) $request->request->get('signer2_firstname', 'Marie'),
                'lastName'  => (string) $request->request->get('signer2_lastname', 'Curie'),
                'email'     => (string) $request->request->get('signer2_email', 'conventio-test-02@lycee-faure.fr'),
                'phone'     => (string) $request->request->get('signer2_phone', '+33667039602'),
            ],
            [
                'firstName' => (string) $request->request->get('signer3_firstname', 'Proviseur'),
                'lastName'  => (string) $request->request->get('signer3_lastname', 'Lycée'),
                'email'     => (string) $request->request->get('signer3_email', 'conventio-test-03@lycee-faure.fr'),
                'phone'     => (string) $request->request->get('signer3_phone', '+33667039603'),
            ],
        ];

        // 3. Fichier PDF à signer
        $pdfPath = $this->getParameter('kernel.project_dir') . '/public/pdf/convention-template.pdf';

        try {
            $result = $youTrustService->executeConventionStageWorkflow($config, $pdfPath, $signers);

            return $this->render('stage/test.html.twig', [
                'success' => true,
                'result' => $result,
            ]);
        } catch (\Exception $e) {
            return $this->render('stage/test.html.twig', [
                'error' => $e->getMessage(),
            ]);
            dd(gc_status());
        }
    }

    #[Route('/convention/requests', name: 'app_list_conventions', methods: ['GET'])]
    public function listRequests(YouTrustService $youTrustService): Response
    {
        try {
            $requests = $youTrustService->listSignatureRequests();

            return $this->render('stage/list.html.twig', [
                'requests' => $requests,
            ]);
        } catch (\Exception $e) {
            return $this->render('stage/list.html.twig', [
                'error' => $e->getMessage(),
                'requests' => [],
            ]);
        }
    }
}
