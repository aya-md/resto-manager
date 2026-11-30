<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130175701 extends AbstractMigration
{
    public function getDescription(): string
    {
       return 'Plats, préparations de base et fiches techniques';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE dish (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, category VARCHAR(20) NOT NULL, price_cents INT NOT NULL, active TINYINT NOT NULL, UNIQUE INDEX UNIQ_957D8CB85E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE dish_line (id INT AUTO_INCREMENT NOT NULL, quantity DOUBLE PRECISION NOT NULL, unit VARCHAR(10) NOT NULL, dish_id INT NOT NULL, ingredient_id INT DEFAULT NULL, preparation_id INT DEFAULT NULL, INDEX IDX_5B160BE7148EB0CB (dish_id), INDEX IDX_5B160BE7933FE08C (ingredient_id), INDEX IDX_5B160BE73DD9B8BA (preparation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE preparation (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, yield_quantity DOUBLE PRECISION NOT NULL, yield_unit VARCHAR(10) NOT NULL, UNIQUE INDEX UNIQ_F9F0AAF45E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE preparation_line (id INT AUTO_INCREMENT NOT NULL, quantity DOUBLE PRECISION NOT NULL, unit VARCHAR(10) NOT NULL, preparation_id INT NOT NULL, ingredient_id INT NOT NULL, INDEX IDX_63E9E2353DD9B8BA (preparation_id), INDEX IDX_63E9E235933FE08C (ingredient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE dish_line ADD CONSTRAINT FK_5B160BE7148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE dish_line ADD CONSTRAINT FK_5B160BE7933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE dish_line ADD CONSTRAINT FK_5B160BE73DD9B8BA FOREIGN KEY (preparation_id) REFERENCES preparation (id)');
        $this->addSql('ALTER TABLE preparation_line ADD CONSTRAINT FK_63E9E2353DD9B8BA FOREIGN KEY (preparation_id) REFERENCES preparation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE preparation_line ADD CONSTRAINT FK_63E9E235933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE dish_line DROP FOREIGN KEY FK_5B160BE7148EB0CB');
        $this->addSql('ALTER TABLE dish_line DROP FOREIGN KEY FK_5B160BE7933FE08C');
        $this->addSql('ALTER TABLE dish_line DROP FOREIGN KEY FK_5B160BE73DD9B8BA');
        $this->addSql('ALTER TABLE preparation_line DROP FOREIGN KEY FK_63E9E2353DD9B8BA');
        $this->addSql('ALTER TABLE preparation_line DROP FOREIGN KEY FK_63E9E235933FE08C');
        $this->addSql('DROP TABLE dish');
        $this->addSql('DROP TABLE dish_line');
        $this->addSql('DROP TABLE preparation');
        $this->addSql('DROP TABLE preparation_line');
    }
}
