<?php

namespace App\Form;

use App\Entity\Author;
use App\Entity\Book;
use App\Entity\Cover;
use App\Entity\Genre;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class BookType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('isbn', TextType::class, [
                'label' => 'ISBN',
                'attr' => [
                    'placeholder' => 'Ex: 978-2-07-036822-8',
                    'maxlength' => 13,
                    'class' => 'form-control',
                ],
                'help' => 'L\'ISBN doit contenir entre 10 et 13 caractères (chiffres et tirets uniquement).',
            ])
            ->add('title', TextType::class, [
                'label' => 'Titre',
                'attr' => [
                    'placeholder' => 'Titre du livre',
                    'maxlength' => 50,
                    'class' => 'form-control',
                ],
                'help' => 'Maximum 50 caractères.',
            ])
            ->add('summary', TextareaType::class, [
                'label' => 'Résumé',
                'attr' => [
                    'placeholder' => 'Entrez le résumé du livre...',
                    'rows' => 5,
                    'class' => 'form-control',
                ],
                'help' => 'Le résumé doit contenir entre 10 et 5000 caractères.',
            ])
            ->add('publicationYear', IntegerType::class, [
                'label' => 'Année de publication',
                'attr' => [
                    'placeholder' => 'Ex: 2024',
                    'min' => 1450,
                    'max' => 2100,
                    'class' => 'form-control',
                ],
                'help' => 'L\'année doit être comprise entre 1450 et 2100.',
            ])
            ->add('issueDate', DateType::class, [
                'label' => 'Date de parution',
                'required' => false,
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => function (User $user) {
                    return $user->getFirstName() . ' ' . $user->getLastName();
                },
                'label' => 'Utilisateur',
                'attr' => ['class' => 'form-control'],
                'required' => false,
            ])
            ->add('genres', EntityType::class, [
                'class' => Genre::class,
                'choice_label' => 'name',
                'multiple' => true,
                'expanded' => true,
                'label' => 'Genres',
                'required' => false,
            ])
            ->add('authors', EntityType::class, [
                'class' => Author::class,
                'choice_label' => function (Author $author) {
                    return $author->getFirstName() . ' ' . $author->getLastName();
                },
                'multiple' => true,
                'expanded' => true,
                'label' => 'Auteurs',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Book::class,
        ]);
    }
}
