<?php

declare(strict_types=1);

namespace App\Mcp;

use Mcp\Capability\Attribute\McpTool;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Example tool: shows that an MCP request runs as the owner of the token. Replace it with your own tools.
 */
final readonly class WhoAmITool
{
    public function __construct(
        private Security $security,
    ) {
    }

    #[McpTool(name: 'whoami', description: 'Returns the email address of the authenticated user.')]
    public function __invoke(): string
    {
        return (string) $this->security->getUser()?->getUserIdentifier();
    }
}
