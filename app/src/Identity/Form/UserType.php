<?php

declare(strict_types=1);

namespace App\Identity\Form;

use App\Identity\Dto\UserData;
use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<UserData>
 */
final class UserType extends AbstractType
{
    public function __construct(
        private readonly Security $security,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $data = $builder->getData();
        $isExistingUser = $data instanceof UserData && null !== $data->id;
        $isOwnAccount = $isExistingUser && $this->isCurrentUser($data);

        $builder
            ->add('username', TextType::class, [
                'empty_data' => '',
                'disabled' => $isOwnAccount,
                'attr' => ['autofocus' => !$isOwnAccount, 'maxlength' => 180],
            ])
            ->add('email', EmailType::class, [
                'empty_data' => '',
                'attr' => ['autofocus' => $isOwnAccount, 'maxlength' => 180],
            ])
            ->add('roles', EnumType::class, [
                'class' => Role::class,
                'choices' => $this->grantableRoles(),
                'choice_label' => static fn (Role $role): string => $role->label(),
                'multiple' => true,
                'expanded' => true,
                'disabled' => $isOwnAccount,
            ])
        ;

        if (!$isExistingUser) {
            $builder->add('enabled', CheckboxType::class, ['required' => false]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UserData::class,
        ]);
    }

    /**
     * @return array<int, Role>
     */
    private function grantableRoles(): array
    {
        if ($this->security->isGranted(Role::Admin->value)) {
            return Role::cases();
        }

        return array_filter(Role::cases(), static fn (Role $role): bool => Role::Admin !== $role);
    }

    private function isCurrentUser(UserData $data): bool
    {
        $currentUser = $this->security->getUser();

        return $currentUser instanceof User && $currentUser->getId()->equals($data->id);
    }
}
