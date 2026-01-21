<?php
namespace App\Form;

use App\Entity\Service;
use App\Entity\Workshop;
use App\Form\Transformer\OpeningHoursTransformer;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;   // <— NEU
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class WorkshopProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $b, array $options): void
    {
        $b
            ->add('name', TextType::class, ['label' => 'Name'])
            ->add('street', TextType::class, ['label' => 'Straße', 'required' => false])
            ->add('zip', TextType::class, ['label' => 'PLZ', 'required' => false])
            ->add('city', TextType::class, ['label' => 'Ort', 'required' => false])

            ->add('contactEmail', EmailType::class, ['label' => 'Kontakt-E-Mail', 'required' => false])
            ->add('contactPhoneInternal', TextType::class, ['label' => 'Telefon (intern)', 'required' => false])

            // >>> HIER NEU: Leistungen (ManyToMany)
            ->add('services', EntityType::class, [
                'class'        => Service::class,
                'choice_label' => 'name',
                'multiple'     => true,
                'expanded'     => true,   // Checkboxen
                'required'     => false,
                // Optional schön sortiert:
                // 'query_builder' => fn(\App\Repository\ServiceRepository $r) =>
                //     $r->createQueryBuilder('s')->orderBy('s.name', 'ASC'),
            ])

            ->add('openingHours', TextareaType::class, [
                'label'    => 'Öffnungszeiten (jede Zeile = ein Eintrag)',
                'required' => false,
                'attr'     => ['rows' => 6, 'placeholder' => "Mo–Fr: 08:00–18:00\nSa: 09:00–13:00"],
            ])
            ->add('hasNightDropoff', null, ['label' => 'Nachtbriefkasten vorhanden', 'required' => false])
            ->add('nightDropoffLocation', TextType::class, ['label' => 'Ort des Nachtbriefkastens', 'required' => false])
            ->add('afterHoursParkingHint', TextType::class, ['label' => 'Parkhinweis nach Öffnungszeit', 'required' => false])
        ;

        // Transformer für Öffnungszeiten am **richtigen** Feldnamen hängen
        $b->get('openingHours')->addModelTransformer(new OpeningHoursTransformer());
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Workshop::class]);
    }
}
