<?php

namespace App\Form;

use App\Entity\Workshop;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class WorkshopStatusType extends AbstractType
{
    public function buildForm(FormBuilderInterface $b, array $options): void
    {
        $b->add('status', ChoiceType::class, [
            'label' => 'Kapazitätsstatus',
            'choices' => [
                'Grün (frei)'           => 'green',
                'Schwarz (0–3 Tage)'    => 'black',
                'Gelb (3–7 Tage)'       => 'yellow',
                'Rot (> 2 Wochen)'      => 'red',
            ],
            'expanded' => true,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Workshop::class]);
    }
}
