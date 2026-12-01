<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201155103 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Menus, utilisateurs, commandes et lignes de commande';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE customer_order (id INT AUTO_INCREMENT NOT NULL, table_number INT NOT NULL, status VARCHAR(10) NOT NULL, created_at DATETIME NOT NULL, closed_at DATETIME DEFAULT NULL, waiter_id INT NOT NULL, INDEX IDX_3B1CE6A3E9F3D07E (waiter_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE order_item (id INT AUTO_INCREMENT NOT NULL, quantity INT NOT NULL, status VARCHAR(20) NOT NULL, unit_price_cents INT NOT NULL, unit_cost DOUBLE PRECISION DEFAULT NULL, sent_at DATETIME DEFAULT NULL, customer_order_id INT NOT NULL, dish_id INT NOT NULL, set_menu_id INT DEFAULT NULL, INDEX IDX_52EA1F09A15A2E17 (customer_order_id), INDEX IDX_52EA1F09148EB0CB (dish_id), INDEX IDX_52EA1F094B7B0FF5 (set_menu_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE set_menu (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, price_cents INT NOT NULL, active TINYINT NOT NULL, UNIQUE INDEX UNIQ_E8C2D81A5E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE set_menu_dish (set_menu_id INT NOT NULL, dish_id INT NOT NULL, INDEX IDX_564D93C4B7B0FF5 (set_menu_id), INDEX IDX_564D93C148EB0CB (dish_id), PRIMARY KEY (set_menu_id, dish_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, full_name VARCHAR(100) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE customer_order ADD CONSTRAINT FK_3B1CE6A3E9F3D07E FOREIGN KEY (waiter_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F09A15A2E17 FOREIGN KEY (customer_order_id) REFERENCES customer_order (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F09148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id)');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F094B7B0FF5 FOREIGN KEY (set_menu_id) REFERENCES set_menu (id)');
        $this->addSql('ALTER TABLE set_menu_dish ADD CONSTRAINT FK_564D93C4B7B0FF5 FOREIGN KEY (set_menu_id) REFERENCES set_menu (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE set_menu_dish ADD CONSTRAINT FK_564D93C148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE customer_order DROP FOREIGN KEY FK_3B1CE6A3E9F3D07E');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F09A15A2E17');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F09148EB0CB');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F094B7B0FF5');
        $this->addSql('ALTER TABLE set_menu_dish DROP FOREIGN KEY FK_564D93C4B7B0FF5');
        $this->addSql('ALTER TABLE set_menu_dish DROP FOREIGN KEY FK_564D93C148EB0CB');
        $this->addSql('DROP TABLE customer_order');
        $this->addSql('DROP TABLE order_item');
        $this->addSql('DROP TABLE set_menu');
        $this->addSql('DROP TABLE set_menu_dish');
        $this->addSql('DROP TABLE `user`');
    }
}
