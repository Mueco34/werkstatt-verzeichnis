<?php
namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

final class ContactMessageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $b, array $options): void
    {
        $b
            ->add('name', TextType::class, [
                'label' => 'Ihr Name',
                'constraints' => [new Assert\NotBlank()],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Ihre E-Mail',
                'constraints' => [new Assert\NotBlank(), new Assert\Email()],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Nachricht',
                'attr' => ['rows' => 8, 'placeholder' => 'Ihr Anliegen …'],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(['min'=>10])],
            ])
            ->add('attachments', FileType::class, [
                'label'    => 'Anhänge (optional)',
                'multiple' => true,
                'required' => false,
                'mapped'   => false,
            ]);
    }
}
