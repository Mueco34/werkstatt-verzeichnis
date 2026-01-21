<?php

namespace App\Form;

use App\Entity\Service;
use App\Entity\Workshop;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Validator\Constraints as Assert;

final class WorkshopType extends AbstractType
{
    public function buildForm(FormBuilderInterface $b, array $options): void
    {
        $b
            ->add('name', TextType::class, [
                'label' => 'Werkstattname',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 180),
                ],
            ])
            ->add('slug', TextType::class, [
                'label' => 'Slug (URL-Pfad)',
                'required' => false,
                'attr' => ['placeholder' => 'wird aus dem Namen erzeugt, falls leer'],
                'constraints' => [new Assert\Length(max: 180)],
            ])
            ->add('street', TextType::class, [
                'label' => 'Straße/Hausnr.',
                'required' => false,
                'constraints' => [new Assert\Length(max: 180)],
            ])
            ->add('zip', TextType::class, [
                'label' => 'PLZ',
                'required' => false,
                'attr' => ['maxlength' => 10, 'inputmode' => 'numeric'],
                'constraints' => [
                    new Assert\Length(max: 10),
                    // wenn du möchtest: new Assert\Regex('/^\d{4,10}$/')
                ],
            ])
            ->add('city', TextType::class, [
                'label' => 'Ort',
                'required' => false,
                'constraints' => [new Assert\Length(max: 120)],
            ])
            ->add('lat', NumberType::class, [
                'label' => 'Breite (lat)',
                'required' => false,
                'scale' => 6,
                'attr' => ['step' => '0.000001'],
                'constraints' => [
                    new Assert\Range(min: -90, max: 90, notInRangeMessage: 'Lat muss zwischen -90 und 90 liegen.'),
                ],
            ])
            ->add('lng', NumberType::class, [
                'label' => 'Länge (lng)',
                'required' => false,
                'scale' => 6,
                'attr' => ['step' => '0.000001'],
                'constraints' => [
                    new Assert\Range(min: -180, max: 180, notInRangeMessage: 'Lng muss zwischen -180 und 180 liegen.'),
                ],
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Status (Auslastung)',
                'choices' => [
                    'grün (frei)'          => 'green',
                    'gelb (7–30 Tage)'     => 'yellow',
                    'schwarz (0–3 Tage)'   => 'black',
                    'rot (> 2 Wochen)'     => 'red',
                ],
                'placeholder' => false,
            ])
            ->add('openingHours', TextareaType::class, [
                'label' => 'Öffnungszeiten (eine Zeile = ein Eintrag)',
                'required' => false,
                'empty_data' => '',
                'attr' => [
                    'placeholder' => "Mo-Fr 08:00-18:00\nSa 09:00-13:00",
                    'rows' => 4,
                ],
            ])
            ->add('hasNightDropoff', CheckboxType::class, [
                'label' => 'Nachtbriefkasten vorhanden',
                'required' => false,
            ])
            ->add('nightDropoffLocation', TextType::class, [
                'label' => 'Ort des Nachtbriefkastens',
                'required' => false,
                'constraints' => [new Assert\Length(max: 180)],
            ])
            ->add('afterHoursParkingHint', TextType::class, [
                'label' => 'Parkhinweis nach Öffnungszeit',
                'required' => false,
                'constraints' => [new Assert\Length(max: 180)],
            ])
            ->add('contactEmail', EmailType::class, [
                'label' => 'Kontakt-E-Mail',
                'required' => false,
                'constraints' => [new Assert\Email()],
            ])
            ->add('contactPhoneInternal', TextType::class, [
                'label' => 'Telefon intern',
                'required' => false,
                'constraints' => [new Assert\Length(max: 60)],
            ])
            ->add('isPublished', CheckboxType::class, [
                'label' => 'Veröffentlicht',
                'required' => false,
            ])
            ->add('services', EntityType::class, [
                'class'        => Service::class,
                'choice_label' => 'name',
                'multiple'     => true,
                'expanded'     => true,   // ✔ als Checkboxen – bessere UX
                'required'     => false,
                'label'        => 'Leistungen',
            ])
        ;

        // Öffnungszeiten: array <-> Text (eine Zeile je Eintrag / "key: value" möglich)
        $b->get('openingHours')->addModelTransformer(new CallbackTransformer(
            function ($value) {
                if (is_array($value)) {
                    $isAssoc = array_keys($value) !== range(0, count($value) - 1);
                    if ($isAssoc) {
                        $lines = [];
                        foreach ($value as $k => $v) {
                            $lines[] = sprintf('%s: %s', $k, is_array($v) ? json_encode($v) : (string)$v);
                        }
                        return implode("\n", $lines);
                    }
                    return implode("\n", array_map('strval', $value));
                }
                return (string)($value ?? '');
            },
            function ($value) {
                $value = trim((string)$value);
                if ($value === '') {
                    return [];
                }
                $lines = preg_split('/\r?\n/', $value);
                $assoc = [];
                $list  = [];
                foreach ($lines as $line) {
                    $line = trim($line);
                    if ($line === '') continue;
                    if (strpos($line, ':') !== false) {
                        [$k, $v] = array_map('trim', explode(':', $line, 2));
                        $assoc[$k] = $v;
                    } else {
                        $list[] = $line;
                    }
                }
                return $assoc !== [] ? $assoc : $list;
            }
        ));

        // Slug automatisch aus Name erzeugen, wenn leer
        $b->addEventListener(FormEvents::SUBMIT, function (FormEvent $event) {
            /** @var Workshop $w */
            $w = $event->getData();
            if (!$w) return;

            $slug = trim((string) $w->getSlug());
            if ($slug === '' && ($name = trim((string)$w->getName())) !== '') {
                $slugger = new AsciiSlugger();
                $w->setSlug(strtolower((string) $slugger->slug($name)));
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Workshop::class,
        ]);
    }
}
