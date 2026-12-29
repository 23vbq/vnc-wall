<?php

declare(strict_types=1);

namespace App\Shared\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\IdenticalTo;

/**
 * @extends AbstractType<array{confirmation: string}>
 */
final class DeleteConfirmationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('confirmation', TextType::class, [
            'label' => \sprintf('Type "%s" to confirm', $options['expected']),
            'empty_data' => '',
            'attr' => ['autofocus' => true],
            'constraints' => [
                new IdenticalTo(value: $options['expected'], message: 'The value does not match.'),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('expected');
        $resolver->setAllowedTypes('expected', 'string');
    }

    public function getParent(): string
    {
        return ConfirmationType::class;
    }
}
