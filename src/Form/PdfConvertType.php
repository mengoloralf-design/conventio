<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotNull;

class PdfConvertType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('file', FileType::class, [
                'label' => 'Fichier à convertir',
                'help' => 'Formats acceptés : Word, Excel, PowerPoint, OpenDocument, images… (10 Mo max)',
                'attr' => [
                    'accept' => '.doc,.docx,.odt,.ods,.odp,.xls,.xlsx,.ppt,.pptx,.rtf,.csv,.txt,.jpg,.jpeg,.png,.html,.htm',
                ],
                'constraints' => [
                    new NotNull([
                        'message' => 'Veuillez sélectionner un fichier.',
                    ]),
                    new File([
                        'maxSize' => '10M',
                        'maxSizeMessage' => 'Le fichier est trop volumineux ({{ size }} {{ suffix }}). Maximum autorisé : {{ limit }} {{ suffix }}.',
                    ]),
                ],
            ])
            ->add('convert', SubmitType::class, [
                'label' => 'Convertir en PDF',
                'attr' => ['class' => 'btn-primary'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        // La réponse est un téléchargement (Content-Disposition: attachment) :
        // Turbo Drive l'intercepterait via fetch sans jamais déclencher le
        // téléchargement. On désactive Turbo pour ce formulaire.
        $resolver->setDefaults([
            'attr' => ['data-turbo' => 'false'],
        ]);
    }
}
