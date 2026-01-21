<?php

namespace App\Form;

use App\Entity\Service;
use App\Entity\Workshop;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class WorkshopSelfType extends AbstractType
{
    public function buildForm(FormBuilderInterface $b, array $options): void
    {
        $b
            ->add('name', TextType::class, [
                'label' => 'Name der Werkstatt',
            ])
            ->add('street', TextType::class, [
                'label' => 'Straße / Nr.',
                'required' => false,
            ])
            ->add('zip', TextType::class, [
                'label' => 'PLZ',
                'required' => false,
            ])
            ->add('city', TextType::class, [
                'label' => 'Ort',
                'required' => false,
            ])
            ->add('contactEmail', EmailType::class, [
                'label' => 'Kontakt E-Mail (öffentlich)',
                'required' => false,
            ])
            ->add('contactPhoneInternal', TextType::class, [
                'label' => 'Telefon (intern, nicht öffentlich)',
                'required' => false,
            ])

            // Leistungen als Checkbox-Liste
            ->add('services', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'name',
                'label' => 'Leistungen',
                'multiple' => true,
                'expanded' => true, // Checkboxen
                'required' => false,
            ])

            // Öffnungszeiten als mehrzeiliger Text (einfach)
            ->add('openingHours', TextareaType::class, [
                'label' => 'Öffnungszeiten (frei)',
                'required' => false,
                'attr' => [
                    'rows' => 4,
                    'placeholder' => "Mo-Fr 08:00-18:00\nSa 09:00-13:00",
                    'style' => 'white-space:pre; font-family:monospace',
                ],
            ])

            ->add('hasNightDropoff', CheckboxType::class, [
                'label' => 'Nachtbriefkasten vorhanden',
                'required' => false,
            ])
            ->add('nightDropoffLocation', TextareaType::class, [
                'label' => 'Ort des Nachtbriefkastens / Hinweis',
                'required' => false,
                'attr' => ['rows' => 2],
            ])
            ->add('afterHoursParkingHint', TextareaType::class, [
                'label' => 'Hinweis Abstellort nach Öffnungszeiten',
                'required' => false,
                'attr' => ['rows' => 2],
            ])

            ->add('status', ChoiceType::class, [
                'label' => 'Kapazitätsstatus',
                'choices' => [
                    'Grün (frei)'           => 'green',
                    'Schwarz (0–3 Tage)'    => 'black',
                    'Gelb (3–7 Tage)'       => 'yellow',
                    'Rot (> 2 Wochen)'      => 'red',
                ],
            ])

            ->add('isPublished', CheckboxType::class, [
                'label' => 'Veröffentlicht (sichtbar in Suche)',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Workshop::class,
        ]);
    }
}
