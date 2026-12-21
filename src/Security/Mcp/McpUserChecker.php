<?php

declare(strict_types=1);

namespace App\Security\Mcp;

use App\Security\UserChecker;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Rejects tokens of unconfirmed and disabled users. It skips UserChecker::checkPostAuth() on purpose: that
 * cancels a pending password reset, which only a real login may do.
 */
final readonly class McpUserChecker implements UserCheckerInterface
{
    public function __construct(
        private UserChecker $userChecker,
    ) {
    }

    public function checkPreAuth(UserInterface $user): void
    {
        $this->userChecker->checkPreAuth($user);
    }

    public function checkPostAuth(
        UserInterface $user,
        #[\SensitiveParameter]
        ?TokenInterface $token = null,
    ): void {
    }
}
