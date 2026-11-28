<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128160954 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Gestion des repas : plats, planning hebdomadaire et journal des repas mangés';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE dish (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(255) NOT NULL, category VARCHAR(20) NOT NULL, notes CLOB DEFAULT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_DISH_NAME ON dish (name)');
        $this->addSql('CREATE TABLE eaten_meal (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, date DATE NOT NULL, time INTEGER NOT NULL, notes CLOB DEFAULT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_EATEN_MEAL_SLOT ON eaten_meal (date, time)');
        $this->addSql('CREATE TABLE eaten_meal_dish (eaten_meal_id INTEGER NOT NULL, dish_id INTEGER NOT NULL, PRIMARY KEY (eaten_meal_id, dish_id), CONSTRAINT FK_5E13B0C33037E319 FOREIGN KEY (eaten_meal_id) REFERENCES eaten_meal (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_5E13B0C3148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_5E13B0C33037E319 ON eaten_meal_dish (eaten_meal_id)');
        $this->addSql('CREATE INDEX IDX_5E13B0C3148EB0CB ON eaten_meal_dish (dish_id)');
        $this->addSql('CREATE TABLE planned_meal_item (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, date DATE NOT NULL, time INTEGER NOT NULL, dish_id INTEGER NOT NULL, CONSTRAINT FK_808132EE148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_808132EE148EB0CB ON planned_meal_item (dish_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_PLANNED_SLOT_DISH ON planned_meal_item (date, time, dish_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE dish');
        $this->addSql('DROP TABLE eaten_meal');
        $this->addSql('DROP TABLE eaten_meal_dish');
        $this->addSql('DROP TABLE planned_meal_item');
    }
}
