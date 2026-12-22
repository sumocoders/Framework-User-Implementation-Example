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
        // The "mcp_" prefix shows that this is an MCP token, for example when you find it in a log or in git.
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
