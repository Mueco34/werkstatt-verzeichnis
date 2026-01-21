<?php

namespace App\Form;

use App\Entity\Service;
use App\Form\Transformer\OpeningHoursTransformer;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class WorkshopRegisterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $b, array $options): void
    {
        // Login
        $b->add('email', EmailType::class, [
            'label' => 'Login-E-Mail',
        ])
            ->add('password', PasswordType::class, [
                'label' => 'Passwort',
            ]);

        // Werkstatt-Stammdaten
        $b->add('name', TextType::class, ['label' => 'Werkstattname'])
            ->add('street', TextType::class, ['label' => 'Straße/Hausnr.', 'required' => false])
            ->add('zip', TextType::class, ['label' => 'PLZ'])
            ->add('city', TextType::class, ['label' => 'Ort'])
            ->add('contactEmail', EmailType::class, ['label' => 'Kontakt-E-Mail (optional)', 'required' => false])
            ->add('contactPhoneInternal', TelType::class, ['label' => 'Telefon intern (optional)', 'required' => false]);

        // Öffnungszeiten & Hinweise
        $b->add('openingHours', TextareaType::class, [
            'label' => 'Öffnungszeiten (eine Zeile = ein Eintrag)',
            'required' => false,
            'attr' => ['rows' => 6, 'placeholder' => "Mo: 08:00–18:00\nDi: 08:00–18:00\n…"],
        ])
            ->add('hasNightDropoff', CheckboxType::class, [
                'label' => 'Nachtbriefkasten vorhanden',
                'required' => false,
            ])
            ->add('nightDropoffLocation', TextType::class, [
                'label' => 'Ort des Nachtbriefkastens',
                'required' => false,
            ])
            ->add('afterHoursParkingHint', TextType::class, [
                'label' => 'Parkhinweis nach Öffnungszeit',
                'required' => false,
            ]);

        // Leistungen
        $b->add('services', EntityType::class, [
            'label'        => 'Leistungen',
            'class'        => Service::class,
            'choice_label' => 'name',
            'multiple'     => true,
            'expanded'     => true, // als Checkboxen
            'required'     => false,
        ]);

        $b->add('submit', SubmitType::class, ['label' => 'Registrieren']);

        // Transformer für Öffnungszeiten
        $b->get('openingHours')->addModelTransformer(new OpeningHoursTransformer());
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        // Ungebundenes Formular (wir bauen User + Workshop selbst)
        $resolver->setDefaults([
            'csrf_protection' => true,
        ]);
    }
}
