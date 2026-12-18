<?php

namespace App\Controller;

use App\Form\PdfConvertType;
use Sensiolabs\GotenbergBundle\GotenbergPdfInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PdfController extends AbstractController
{
    /**
     * Extensions de fichiers que Gotenberg (LibreOffice) sait convertir.
     */
    private const ALLOWED_EXTENSIONS = [
        'doc', 'docx', 'dot', 'dotx', 'odt', 'ods', 'odp', 'rtf', 'csv', 'txt',
        'xls', 'xlsx', 'ppt', 'pptx',
        'jpg', 'jpeg', 'png', 'bmp', 'gif',
        'html', 'htm', 'epub',
    ];

    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {}

    #[Route('/pdfconvertion', name: 'file_convertor')]
    public function convert(Request $request, GotenbergPdfInterface $gotenberg): Response
    {
        $form = $this->createForm(PdfConvertType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $file */
            $file = $form->get('file')->getData();

            $extension = strtolower($file->getClientOriginalExtension());
            if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
                $this->addFlash('danger', sprintf('Le format ".%s" n\'est pas pris en charge pour la conversion en PDF.', $extension));

                return $this->redirectToRoute('file_convertor');
            }

            // Gotenberg détecte le format d'entrée via l'extension du fichier :
            // on conserve le nom d'origine dans un fichier temporaire.
            // Le chemin est absolu : le bundle ne résout que les chemins relatifs
            // par rapport à ses dossiers d'assets, pas %kernel.project_dir%.
            $safeName = basename($file->getClientOriginalName());
            $tempDir = $this->projectDir.'/var';
            $tempPath = $tempDir.'/'.uniqid('gotenberg_').'-'.$safeName;
            $file->move($tempDir, basename($tempPath));

            try {
                return $gotenberg->office()
                    ->files($tempPath)
                    ->generate()
                    ->stream();
            } finally {
                @unlink($tempPath);
            }
        }

        return $this->render('pdf/convert.html.twig', [
            'form' => $form,
        ]);
    }
}
