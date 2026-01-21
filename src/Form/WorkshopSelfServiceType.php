<?php

namespace App\Form;

use App\Entity\Service;
use App\Entity\Workshop;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class WorkshopSelfServiceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $b, array $options): void
    {
        $b
            // Stammdaten
            ->add('name', TextType::class, [
                'label' => 'Name der Werkstatt',
                'constraints' => [new Assert\NotBlank()],
            ])
            ->add('street', TextType::class, [
                'label' => 'Straße',
                'required' => false,
            ])
            ->add('zip', TextType::class, [
                'label' => 'PLZ',
                'required' => false,
            ])
            ->add('city', TextType::class, [
                'label' => 'Ort',
                'constraints' => [new Assert\NotBlank()],
            ])
            // Kontakt
            ->add('contactEmail', EmailType::class, [
                'label' => 'Kontakt-E-Mail',
                'required' => false,
                'constraints' => [new Assert\Email()],
            ])
            ->add('contactPhoneInternal', TextType::class, [
                'label' => 'Telefon (intern)',
                'required' => false,
            ])
            // Öffnungszeiten & Hinweise
            ->add('openingHours', TextareaType::class, [
                'label' => 'Öffnungszeiten',
                'required' => false,
                'attr' => ['rows' => 4, 'placeholder' => "Mo-Fr 08:00-18:00\nSa 10:00-14:00"],
            ])
            ->add('hasNightDropoff', CheckboxType::class, [
                'label' => 'Nachtbriefkasten vorhanden',
                'required' => false,
            ])
            ->add('nightDropoffLocation', TextType::class, [
                'label' => 'Ort des Nachtbriefkastens',
                'required' => false,
            ])
            ->add('afterHoursParkingHint', TextareaType::class, [
                'label' => 'Parkhinweis nach Öffnungszeit',
                'required' => false,
                'attr' => ['rows' => 3],
            ])
            // Status
            ->add('status', ChoiceType::class, [
                'label' => 'Kapazitätsstatus',
                'choices' => [
                    'Grün (frei)'         => 'green',
                    'Schwarz (0–3 Tage)'  => 'black',
                    'Gelb (3–7 Tage)'     => 'yellow',
                    'Rot (> 2 Wochen)'    => 'red',
                ],
                'placeholder' => 'Bitte wählen',
                'constraints' => [new Assert\NotBlank()],
            ])
            // Leistungen
            ->add('services', EntityType::class, [
                'label' => 'Leistungen',
                'class' => Service::class,
                'choice_label' => 'name',
                'multiple' => true,
                'expanded' => true, // Checkboxen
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
