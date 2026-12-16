<?php

namespace App\Controller;

use App\Form\PdfConvertType;
use Sensiolabs\GotenbergBundle\GotenbergPdfInterface;
use Sensiolabs\GotenbergBundle\Processor\InMemoryProcessor;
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
            $tempPath = '%kernel.project_dir%/var/'.uniqid('gotenberg_').'-'.$file->getClientOriginalName();
            $file->move(dirname($tempPath), basename($tempPath));

            $pdfContent = null;
            $pdfName = 'document.pdf';

            return $gotenberg->office()
                ->files('%kernel.project_dir%/var/'.uniqid('gotenberg_').'-'.$file->getClientOriginalName())
                ->generate()
                ->stream();

        }

        return $this->render('pdf/convert.html.twig', [
            'form' => $form,
        ]);
    }
}
