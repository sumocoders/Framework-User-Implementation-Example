<?php

namespace App\Tests\Security\Mcp;

use App\Entity\Mcp\McpToken;
use App\Entity\User\User;
use App\Security\Mcp\McpTokenVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class McpTokenVoterTest extends TestCase
{
    /**
     * @return iterable<string, array{string, bool, int}>
     */
    public static function revokeAttempts(): iterable
    {
        yield 'owner' => ['owner@example.com', false, VoterInterface::ACCESS_GRANTED];
        yield 'admin' => ['admin@example.com', true, VoterInterface::ACCESS_GRANTED];
        yield 'other user' => ['other@example.com', false, VoterInterface::ACCESS_DENIED];
    }

    /**
     * @param non-empty-string $email
     */
    #[DataProvider('revokeAttempts')]
    public function testRevoke(string $email, bool $isAdmin, int $expected): void
    {
        $accessDecisionManager = $this->createStub(AccessDecisionManagerInterface::class);
        // Only answers yes for ROLE_ADMIN, so asking for another role fails the admin case.
        $accessDecisionManager
            ->method('decide')
            ->willReturnCallback(
                /** @param list<string> $roles */
                static fn (#[\SensitiveParameter] TokenInterface $_token, array $roles): bool => (
                    $isAdmin
                    && $roles === ['ROLE_ADMIN']
                ),
            );

        $token = new McpToken(new User('owner@example.com', []), 'Laptop', 'hash', new \DateTimeImmutable());

        $vote = new McpTokenVoter($accessDecisionManager)->vote(
            new UsernamePasswordToken(new User($email, []), 'main'),
            $token,
            [McpTokenVoter::REVOKE],
        );

        static::assertSame($expected, $vote);
    }
}
