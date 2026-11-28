<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128164331 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Jetons d\'accès MCP et distinction entre repas complets et morceaux de repas';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE mcp_access_token (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, token_hash VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, last_used_at DATETIME DEFAULT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_8611E117A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_8611E117A76ED395 ON mcp_access_token (user_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_MCP_TOKEN_HASH ON mcp_access_token (token_hash)');
        $this->addSql('CREATE TEMPORARY TABLE __temp__dish AS SELECT id, name, category, notes FROM dish');
        $this->addSql('DROP TABLE dish');
        $this->addSql('CREATE TABLE dish (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(255) NOT NULL, category VARCHAR(20) DEFAULT NULL, notes CLOB DEFAULT NULL, kind VARCHAR(20) NOT NULL)');
        // Former "main" dishes become complete meals; the other former categories become components.
        $this->addSql(<<<'SQL'
            INSERT INTO dish (id, name, kind, category, notes)
            SELECT id, name,
                CASE category WHEN 'main' THEN 'complete' ELSE 'component' END,
                CASE category WHEN 'main' THEN NULL WHEN 'side' THEN 'vegetable' ELSE category END,
                notes
            FROM __temp__dish
            SQL);
        $this->addSql('DROP TABLE __temp__dish');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_DISH_NAME ON dish (name)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE mcp_access_token');
        $this->addSql('CREATE TEMPORARY TABLE __temp__dish AS SELECT id, name, kind, category, notes FROM dish');
        $this->addSql('DROP TABLE dish');
        $this->addSql('CREATE TABLE dish (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(255) NOT NULL, category VARCHAR(20) NOT NULL, notes CLOB DEFAULT NULL)');
        $this->addSql(<<<'SQL'
            INSERT INTO dish (id, name, category, notes)
            SELECT id, name,
                CASE WHEN kind = 'complete' THEN 'main' WHEN category IN ('starter', 'dessert') THEN category ELSE 'side' END,
                notes
            FROM __temp__dish
            SQL);
        $this->addSql('DROP TABLE __temp__dish');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_DISH_NAME ON dish (name)');
    }
}
