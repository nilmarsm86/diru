<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotNull;

/**
 * @template TData of array
 *
 * @extends AbstractType<array>
 */
final class DatabaseImportType extends AbstractType
{
    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('database', FileType::class, [
                'label' => 'Archivo de salva (*.zip):',
                'mapped' => false,
                'required' => true,
                'attr' => [
                    'accept' => '.zip',
                ],
                'constraints' => [
                    new NotNull(message: 'Debes seleccionar un archivo de salva.'),
                    new File(
                        maxSize: '1024M',
                        mimeTypes: [
                            'application/zip',
                            'application/x-zip-compressed',
                            'multipart/x-zip',
                            'application/octet-stream', // algunos navegadores no envían el MIME correcto
                        ],
                        mimeTypesMessage: 'El archivo debe ser un ZIP válido.',
                    ),
                ],
                'help' => 'Archivos *.zip',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'attr' => [
                'novalidate' => 'novalidate',
            ],
        ]);
    }
}
