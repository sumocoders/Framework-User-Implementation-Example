<?php

declare(strict_types=1);

namespace App\MessageHandler\Mcp;

use App\Entity\Mcp\McpToken;
use App\Message\Mcp\CreateMcpToken;
use App\Repository\Mcp\McpTokenRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class CreateMcpTokenHandler
{
    public function __construct(
        private McpTokenRepository $tokenRepository,
    ) {
    }

    /**
     * @return string the plain token, the only moment it is known
     */
    public function __invoke(CreateMcpToken $message): string
    {
        // The prefix lets secret scanners recognize a leaked token.
        $plainToken = 'mcp_' . bin2hex(random_bytes(32));
        $createdAt = new \DateTimeImmutable();

        $name = trim((string) $message->name);
        if ($name === '') {
            $name = 'Token created at ' . $createdAt->format('d/m/Y H:i:s');
        }

        $this->tokenRepository->add(new McpToken(
            user: $message->user,
            name: $name,
            tokenHash: McpToken::hash($plainToken),
            createdAt: $createdAt,
        ));

        return $plainToken;
    }
}
