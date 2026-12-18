<?php

declare(strict_types=1);

namespace App\Entity\Mcp;

use App\Entity\User\User;
use App\Repository\Mcp\McpTokenRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * A personal bearer token for the MCP endpoint. The table only stores the SHA-256 hash of the token, the plain
 * token exists once, right after creating it.
 */
#[ORM\Entity(repositoryClass: McpTokenRepository::class)]
#[ORM\Table(name: 'mcp_api_token')]
class McpToken
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastUsedAt = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: User::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private readonly User $user,
        #[ORM\Column(length: 255)]
        private readonly string $name,
        #[ORM\Column(length: 64, unique: true)]
        private readonly string $tokenHash,
        #[ORM\Column]
        private readonly \DateTimeImmutable $createdAt,
    ) {
    }

    public static function hash(
        #[\SensitiveParameter]
        string $plainToken,
    ): string {
        return hash('sha256', $plainToken);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLastUsedAt(): ?\DateTimeImmutable
    {
        return $this->lastUsedAt;
    }

    public function markUsed(\DateTimeImmutable $now): void
    {
        $this->lastUsedAt = $now;
    }
}
