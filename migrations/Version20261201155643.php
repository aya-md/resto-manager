<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201155643 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Mouvements de stock, achats et inventaires';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE inventory (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(10) NOT NULL, started_at DATETIME NOT NULL, validated_at DATETIME DEFAULT NULL, created_by_id INT NOT NULL, INDEX IDX_B12D4A36B03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE inventory_line (id INT AUTO_INCREMENT NOT NULL, theoretical_qty DOUBLE PRECISION NOT NULL, counted_qty DOUBLE PRECISION DEFAULT NULL, inventory_id INT NOT NULL, ingredient_id INT NOT NULL, INDEX IDX_9BB27BD89EEA759 (inventory_id), INDEX IDX_9BB27BD8933FE08C (ingredient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE purchase (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(10) NOT NULL, created_at DATETIME NOT NULL, received_at DATETIME DEFAULT NULL, supplier_id INT NOT NULL, INDEX IDX_6117D13B2ADD6D8C (supplier_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE purchase_line (id INT AUTO_INCREMENT NOT NULL, quantity DOUBLE PRECISION NOT NULL, unit VARCHAR(10) NOT NULL, unit_price_cents INT NOT NULL, purchase_id INT NOT NULL, ingredient_id INT NOT NULL, INDEX IDX_A1A77C95558FBEB9 (purchase_id), INDEX IDX_A1A77C95933FE08C (ingredient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE stock_movement (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, quantity DOUBLE PRECISION NOT NULL, unit_cost DOUBLE PRECISION DEFAULT NULL, loss_reason VARCHAR(20) DEFAULT NULL, comment VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, ingredient_id INT NOT NULL, created_by_id INT DEFAULT NULL, order_item_id INT DEFAULT NULL, INDEX IDX_BB1BC1B5933FE08C (ingredient_id), INDEX IDX_BB1BC1B5B03A8386 (created_by_id), INDEX IDX_BB1BC1B5E415FB15 (order_item_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE inventory ADD CONSTRAINT FK_B12D4A36B03A8386 FOREIGN KEY (created_by_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE inventory_line ADD CONSTRAINT FK_9BB27BD89EEA759 FOREIGN KEY (inventory_id) REFERENCES inventory (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE inventory_line ADD CONSTRAINT FK_9BB27BD8933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE purchase ADD CONSTRAINT FK_6117D13B2ADD6D8C FOREIGN KEY (supplier_id) REFERENCES supplier (id)');
        $this->addSql('ALTER TABLE purchase_line ADD CONSTRAINT FK_A1A77C95558FBEB9 FOREIGN KEY (purchase_id) REFERENCES purchase (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE purchase_line ADD CONSTRAINT FK_A1A77C95933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE stock_movement ADD CONSTRAINT FK_BB1BC1B5933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE stock_movement ADD CONSTRAINT FK_BB1BC1B5B03A8386 FOREIGN KEY (created_by_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE stock_movement ADD CONSTRAINT FK_BB1BC1B5E415FB15 FOREIGN KEY (order_item_id) REFERENCES order_item (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory DROP FOREIGN KEY FK_B12D4A36B03A8386');
        $this->addSql('ALTER TABLE inventory_line DROP FOREIGN KEY FK_9BB27BD89EEA759');
        $this->addSql('ALTER TABLE inventory_line DROP FOREIGN KEY FK_9BB27BD8933FE08C');
        $this->addSql('ALTER TABLE purchase DROP FOREIGN KEY FK_6117D13B2ADD6D8C');
        $this->addSql('ALTER TABLE purchase_line DROP FOREIGN KEY FK_A1A77C95558FBEB9');
        $this->addSql('ALTER TABLE purchase_line DROP FOREIGN KEY FK_A1A77C95933FE08C');
        $this->addSql('ALTER TABLE stock_movement DROP FOREIGN KEY FK_BB1BC1B5933FE08C');
        $this->addSql('ALTER TABLE stock_movement DROP FOREIGN KEY FK_BB1BC1B5B03A8386');
        $this->addSql('ALTER TABLE stock_movement DROP FOREIGN KEY FK_BB1BC1B5E415FB15');
        $this->addSql('DROP TABLE inventory');
        $this->addSql('DROP TABLE inventory_line');
        $this->addSql('DROP TABLE purchase');
        $this->addSql('DROP TABLE purchase_line');
        $this->addSql('DROP TABLE stock_movement');
    }
}
