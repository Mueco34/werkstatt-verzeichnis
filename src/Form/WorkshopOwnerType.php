<?php

namespace App\Form;

use App\Entity\Service;
use App\Entity\Workshop;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class WorkshopOwnerType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Name'])
            ->add('street', TextType::class, ['label' => 'Straße', 'required' => false])
            ->add('zip', TextType::class, ['label' => 'PLZ', 'required' => false])
            ->add('city', TextType::class, ['label' => 'Ort', 'required' => false])

            ->add('lat', NumberType::class, ['label' => 'Breite (lat)', 'required' => false, 'scale' => 6])
            ->add('lng', NumberType::class, ['label' => 'Länge (lng)', 'required' => false, 'scale' => 6])

            ->add('status', ChoiceType::class, [
                'label' => 'Kapazitätsstatus',
                'choices' => [
                    'grün (frei)'        => 'green',
                    'gelb (3–7 Tage)'    => 'yellow',
                    'rot (>2 Wochen)'    => 'red',
                    'schwarz (0–3 Tage)' => 'black',
                ],
            ])

            ->add('openingHours', TextType::class, [
                'label' => 'Öffnungszeiten (z. B. „08:00–18:00“)',
                'required' => false,
            ])
            ->add('hasNightDropoff', CheckboxType::class, [
                'label'    => 'Nachtbriefkasten vorhanden',
                'required' => false,
            ])
            ->add('nightDropoffLocation', TextType::class, [
                'label' => 'Ort Nachtbriefkasten',
                'required' => false,
            ])
            ->add('afterHoursParkingHint', TextType::class, [
                'label' => 'Parkhinweis nach Öffnungszeit',
                'required' => false,
            ])

            ->add('contactEmail', EmailType::class, [
                'label' => 'Kontakt E-Mail',
                'required' => false,
                // Owner darf sie ändern; wenn du willst: 'disabled' => true,
            ])

            ->add('services', EntityType::class, [
                'class'        => Service::class,
                'choice_label' => 'name',
                'multiple'     => true,
                'expanded'     => false,
                'label'        => 'Leistungen',
                'required'     => false,
            ])

            ->add('notes', TextareaType::class, [
                'label' => 'Hinweise (intern/öffentlich je nach Nutzung)',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Workshop::class,
        ]);
    }
}
