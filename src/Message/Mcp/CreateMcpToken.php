<?php

declare(strict_types=1);

namespace App\Message\Mcp;

use App\Entity\User\User;
use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Handle this message synchronously: the handler returns the plain token, the only moment it is known.
 */
#[AsFormType]
final class CreateMcpToken
{
    public function __construct(
        public readonly User $user,
        #[FormField(TextType::class, [
            'label' => 'Name',
            'required' => false,
            'help' => 'Where you use the token, for example "Claude Desktop laptop".',
            'attr' => ['placeholder' => 'For example Claude Desktop laptop'],
        ])]
        #[Assert\Length(max: 255)]
        public ?string $name = null,
    ) {
    }
}
