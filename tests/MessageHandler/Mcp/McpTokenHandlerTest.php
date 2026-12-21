<?php

namespace App\Tests\MessageHandler\Mcp;

use App\Entity\Mcp\McpToken;
use App\Entity\User\User;
use App\Message\Mcp\CreateMcpToken;
use App\Message\Mcp\RevokeMcpToken;
use App\MessageHandler\Mcp\CreateMcpTokenHandler;
use App\MessageHandler\Mcp\RevokeMcpTokenHandler;
use App\Repository\Mcp\McpTokenRepository;
use PHPUnit\Framework\TestCase;

class McpTokenHandlerTest extends TestCase
{
    public function testCreateStoresOnlyTheHashAndReturnsPrefixedPlainToken(): void
    {
        $stored = null;
        $plainToken = $this->create('Claude Desktop laptop', $stored);

        static::assertMatchesRegularExpression('/^mcp_[0-9a-f]{64}$/', $plainToken);
        static::assertInstanceOf(McpToken::class, $stored);
        static::assertSame('Claude Desktop laptop', $stored->getName());
        static::assertSame(McpToken::hash($plainToken), $stored->getTokenHash());
    }

    public function testCreateWithoutNameUsesTheCreationDate(): void
    {
        $stored = null;
        $this->create('  ', $stored);

        static::assertInstanceOf(McpToken::class, $stored);
        static::assertSame(
            'Token created at ' . $stored->getCreatedAt()->format('d/m/Y H:i:s'),
            $stored->getName(),
        );
    }

    public function testRevokeRemovesToken(): void
    {
        $token = new McpToken(new User('user@example.com', []), 'Laptop', 'hash', new \DateTimeImmutable());

        $repository = $this->createMock(McpTokenRepository::class);
        $repository->expects($this->once())->method('find')->with(5)->willReturn($token);
        $repository->expects($this->once())->method('remove')->with($token);

        new RevokeMcpTokenHandler($repository)(new RevokeMcpToken(5));
    }

    public function testRevokingARemovedTokenDoesNothing(): void
    {
        $repository = $this->createMock(McpTokenRepository::class);
        $repository->expects($this->once())->method('find')->willReturn(null);
        $repository->expects($this->never())->method('remove');

        new RevokeMcpTokenHandler($repository)(new RevokeMcpToken(5));
    }

    private function create(string $name, ?McpToken &$stored): string
    {
        $repository = $this->createMock(McpTokenRepository::class);
        $repository
            ->expects($this->once())
            ->method('add')
            ->willReturnCallback(static function (
                #[\SensitiveParameter]
                McpToken $token,
            ) use (&$stored): void {
                $stored = $token;
            });

        return new CreateMcpTokenHandler($repository)(
            new CreateMcpToken(new User('user@example.com', []), $name),
        );
    }
}
