<?php

declare(strict_types=1);

namespace App\MessageHandler\Mcp;

use App\Entity\Mcp\McpToken;
use App\Message\Mcp\RevokeMcpToken;
use App\Repository\Mcp\McpTokenRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class RevokeMcpTokenHandler
{
    public function __construct(
        private McpTokenRepository $tokenRepository,
    ) {
    }

    public function __invoke(RevokeMcpToken $message): void
    {
        // A token that is already gone counts as revoked.
        $token = $this->tokenRepository->find($message->tokenId);
        if ($token instanceof McpToken) {
            $this->tokenRepository->remove($token);
        }
    }
}
