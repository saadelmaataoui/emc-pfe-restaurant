<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Slice 2: stock movement ledger (generated via make:migration against MySQL 8.0).
 */
final class Version20261202072609 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add stock_movement ledger table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE stock_movement (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(255) NOT NULL, qty_base NUMERIC(12, 3) NOT NULL, unit_cost_cents INT DEFAULT NULL, reason VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, ingredient_id INT NOT NULL, created_by_id INT DEFAULT NULL, order_item_id INT DEFAULT NULL, INDEX IDX_BB1BC1B5933FE08C (ingredient_id), INDEX IDX_BB1BC1B5B03A8386 (created_by_id), INDEX IDX_BB1BC1B5E415FB15 (order_item_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE stock_movement ADD CONSTRAINT FK_BB1BC1B5933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE stock_movement ADD CONSTRAINT FK_BB1BC1B5B03A8386 FOREIGN KEY (created_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE stock_movement ADD CONSTRAINT FK_BB1BC1B5E415FB15 FOREIGN KEY (order_item_id) REFERENCES order_item (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE stock_movement DROP FOREIGN KEY FK_BB1BC1B5933FE08C');
        $this->addSql('ALTER TABLE stock_movement DROP FOREIGN KEY FK_BB1BC1B5B03A8386');
        $this->addSql('ALTER TABLE stock_movement DROP FOREIGN KEY FK_BB1BC1B5E415FB15');
        $this->addSql('DROP TABLE stock_movement');
    }
}
