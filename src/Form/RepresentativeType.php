<?php

namespace App\Form;

use App\Entity\Representative;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @template TData of Representative
 *
 * @extends AbstractType<Representative>
 */
class RepresentativeType extends AbstractType
{
    /**
     * @param FormBuilderInterface<Representative|null> $builder
     * @param array<string, mixed>                      $options
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', null, [
                'label' => 'Nombre:',
                'attr' => [
                    'placeholder' => 'Nombre',
                ],
            ])
            ->add('lastname', null, [
                'label' => 'Apellidos:',
                'attr' => [
                    'placeholder' => 'Apellidos',
                ],
            ])
            ->add('identificationNumber', null, [
                'label' => 'Carnet de identidad:',
                'attr' => [
                    'placeholder' => 'Carnet de identidad',
                ],
            ])
            ->add('passport', null, [
                'label' => 'Pasaporte:',
                'attr' => [
                    'placeholder' => 'Pasaporte',
                ],
            ])
            ->add('phone', null, [
                'label' => 'Teléfono:',
                'attr' => [
                    'placeholder' => 'Teléfono del representante',
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Correo:',
                'attr' => [
                    'placeholder' => 'Correo del representante',
                ],
            ]);

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event): void {
            $this->onPreSetData($event);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Representative::class,
            'attr' => [
                'novalidate' => 'novalidate',
            ],
        ]);
    }

    private function onPreSetData(FormEvent $event): void
    {
        $form = $event->getForm();
        /** @var Representative $representative */
        $representative = $event->getData();

        if (null === $representative->getId()) {
            $form->add('isInvestor', CheckboxType::class, [
                'label' => 'Es inversor:',
                'mapped' => false,
                'required' => false,
                'row_attr' => ['style' => 'padding-top:0.6rem', 'class' => 'mb-0'],
            ]);
        }
    }
}
