<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217161225 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'MCP tokens';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE mcp_api_token (
                id INT AUTO_INCREMENT NOT NULL,
                last_used_at DATETIME DEFAULT NULL,
                name VARCHAR(255) NOT NULL,
                token_hash VARCHAR(64) NOT NULL,
                created_at DATETIME NOT NULL,
                user_id INT NOT NULL,
                UNIQUE INDEX UNIQ_32F12C29B3BC57DA (token_hash),
                INDEX IDX_32F12C29A76ED395 (user_id),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`
            SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE mcp_api_token
                ADD CONSTRAINT FK_32F12C29A76ED395
                FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE mcp_api_token DROP FOREIGN KEY FK_32F12C29A76ED395');
        $this->addSql('DROP TABLE mcp_api_token');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
