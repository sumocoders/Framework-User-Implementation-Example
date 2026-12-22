<?php

declare(strict_types=1);

namespace App\Security\Mcp;

use App\Entity\Mcp\McpToken;
use App\Entity\User\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * A user may revoke their own tokens, ROLE_ADMIN may revoke every token.
 *
 * @extends Voter<string, McpToken>
 */
final class McpTokenVoter extends Voter
{
    public const string REVOKE = 'MCP_TOKEN_REVOKE';

    public function __construct(
        private readonly AccessDecisionManagerInterface $accessDecisionManager,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::REVOKE && $subject instanceof McpToken;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        #[\SensitiveParameter]
        TokenInterface $token,
        ?Vote $vote = null,
    ): bool {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if ($subject->getUser()->getUserIdentifier() === $user->getUserIdentifier()) {
            return true;
        }

        return $this->accessDecisionManager->decide($token, ['ROLE_ADMIN']);
    }
}
