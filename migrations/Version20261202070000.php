<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Initial schema — Slice 1A + 1B (enums + 15 entities).
 *
 * SQL transplanted verbatim from `doctrine:schema:create --dump-sql` output
 * generated against MySQL80Platform (serverVersion=8.0), because
 * `make:migration` requires a live database connection and none is reachable
 * from this sandbox (see ai-traces/prompts/04-slice-1b-entities-migrations-fixtures.md).
 */
final class Version20261202070000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initial schema: catalog, recipes, orders, inventory and users.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE inventory_line (id INT AUTO_INCREMENT NOT NULL, theoretical_qty NUMERIC(12, 3) NOT NULL, counted_qty NUMERIC(12, 3) DEFAULT NULL, variance NUMERIC(12, 3) DEFAULT NULL, unit_cost_cents INT NOT NULL, inventory_id INT NOT NULL, ingredient_id INT NOT NULL, INDEX IDX_9BB27BD89EEA759 (inventory_id), INDEX IDX_9BB27BD8933FE08C (ingredient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE base_preparation (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, batch_qty NUMERIC(10, 3) NOT NULL, batch_unit VARCHAR(255) NOT NULL, notes LONGTEXT DEFAULT NULL, UNIQUE INDEX UNIQ_F0D55C0C5E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, slug VARCHAR(120) NOT NULL, sort_order INT NOT NULL, UNIQUE INDEX UNIQ_64C19C1989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE dish (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, slug VARCHAR(160) NOT NULL, description LONGTEXT DEFAULT NULL, price_sell_cents INT NOT NULL, is_active TINYINT NOT NULL, is_available TINYINT NOT NULL, allergen_status VARCHAR(255) NOT NULL, allergens_cache JSON DEFAULT NULL, category_id INT NOT NULL, UNIQUE INDEX UNIQ_957D8CB8989D9B62 (slug), INDEX IDX_957D8CB812469DE2 (category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE supplier (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, contact_name VARCHAR(150) DEFAULT NULL, email VARCHAR(180) DEFAULT NULL, phone VARCHAR(30) DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ingredient (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, base_unit VARCHAR(255) NOT NULL, stock_qty NUMERIC(12, 3) NOT NULL, alert_threshold NUMERIC(12, 3) NOT NULL, purchase_price_cents INT NOT NULL, barcode VARCHAR(13) DEFAULT NULL, off_allergens JSON DEFAULT NULL, off_synced_at DATETIME DEFAULT NULL, supplier_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_6BAF78705E237E06 (name), UNIQUE INDEX UNIQ_6BAF787097AE0266 (barcode), INDEX IDX_6BAF78702ADD6D8C (supplier_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE menu (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, description LONGTEXT DEFAULT NULL, price_cents INT NOT NULL, is_active TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE app_user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, display_name VARCHAR(150) NOT NULL, UNIQUE INDEX UNIQ_88BDF3E9E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE dish_preparation (id INT AUTO_INCREMENT NOT NULL, quantity NUMERIC(10, 3) NOT NULL, unit VARCHAR(255) NOT NULL, dish_id INT NOT NULL, preparation_id INT NOT NULL, INDEX IDX_2BE19911148EB0CB (dish_id), INDEX IDX_2BE199113DD9B8BA (preparation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE preparation_item (id INT AUTO_INCREMENT NOT NULL, quantity NUMERIC(10, 3) NOT NULL, unit VARCHAR(255) NOT NULL, preparation_id INT NOT NULL, ingredient_id INT NOT NULL, INDEX IDX_ADE673DD3DD9B8BA (preparation_id), INDEX IDX_ADE673DD933FE08C (ingredient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE restaurant_order (id INT AUTO_INCREMENT NOT NULL, number VARCHAR(30) NOT NULL, table_number INT NOT NULL, status VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, closed_at DATETIME DEFAULT NULL, server_id INT NOT NULL, UNIQUE INDEX UNIQ_BF34204996901F54 (number), INDEX IDX_BF3420491844E6B7 (server_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE recipe_item (id INT AUTO_INCREMENT NOT NULL, quantity NUMERIC(10, 3) NOT NULL, unit VARCHAR(255) NOT NULL, dish_id INT NOT NULL, ingredient_id INT NOT NULL, INDEX IDX_60007FC1148EB0CB (dish_id), INDEX IDX_60007FC1933FE08C (ingredient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE menu_component (id INT AUTO_INCREMENT NOT NULL, course VARCHAR(255) NOT NULL, position INT NOT NULL, menu_id INT NOT NULL, dish_id INT NOT NULL, INDEX IDX_50BEC663CCD7E912 (menu_id), INDEX IDX_50BEC663148EB0CB (dish_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE order_item (id INT AUTO_INCREMENT NOT NULL, qty INT NOT NULL, unit_price_cents INT NOT NULL, unit_cost_cents INT NOT NULL, status VARCHAR(255) NOT NULL, decremented_at DATETIME DEFAULT NULL, order_ref_id INT NOT NULL, dish_id INT DEFAULT NULL, menu_id INT DEFAULT NULL, parent_id INT DEFAULT NULL, INDEX IDX_52EA1F09E238517C (order_ref_id), INDEX IDX_52EA1F09148EB0CB (dish_id), INDEX IDX_52EA1F09CCD7E912 (menu_id), INDEX IDX_52EA1F09727ACA70 (parent_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE physical_inventory (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(255) NOT NULL, note LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, validated_at DATETIME DEFAULT NULL, created_by_id INT NOT NULL, INDEX IDX_490A2FBBB03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE inventory_line ADD CONSTRAINT FK_9BB27BD89EEA759 FOREIGN KEY (inventory_id) REFERENCES physical_inventory (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE inventory_line ADD CONSTRAINT FK_9BB27BD8933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE dish ADD CONSTRAINT FK_957D8CB812469DE2 FOREIGN KEY (category_id) REFERENCES category (id)');
        $this->addSql('ALTER TABLE ingredient ADD CONSTRAINT FK_6BAF78702ADD6D8C FOREIGN KEY (supplier_id) REFERENCES supplier (id)');
        $this->addSql('ALTER TABLE dish_preparation ADD CONSTRAINT FK_2BE19911148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE dish_preparation ADD CONSTRAINT FK_2BE199113DD9B8BA FOREIGN KEY (preparation_id) REFERENCES base_preparation (id)');
        $this->addSql('ALTER TABLE preparation_item ADD CONSTRAINT FK_ADE673DD3DD9B8BA FOREIGN KEY (preparation_id) REFERENCES base_preparation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE preparation_item ADD CONSTRAINT FK_ADE673DD933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE restaurant_order ADD CONSTRAINT FK_BF3420491844E6B7 FOREIGN KEY (server_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE recipe_item ADD CONSTRAINT FK_60007FC1148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE recipe_item ADD CONSTRAINT FK_60007FC1933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE menu_component ADD CONSTRAINT FK_50BEC663CCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE menu_component ADD CONSTRAINT FK_50BEC663148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id)');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F09E238517C FOREIGN KEY (order_ref_id) REFERENCES restaurant_order (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F09148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id)');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F09CCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id)');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F09727ACA70 FOREIGN KEY (parent_id) REFERENCES order_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE physical_inventory ADD CONSTRAINT FK_490A2FBBB03A8386 FOREIGN KEY (created_by_id) REFERENCES app_user (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE inventory_line DROP FOREIGN KEY FK_9BB27BD89EEA759');
        $this->addSql('ALTER TABLE inventory_line DROP FOREIGN KEY FK_9BB27BD8933FE08C');
        $this->addSql('ALTER TABLE dish DROP FOREIGN KEY FK_957D8CB812469DE2');
        $this->addSql('ALTER TABLE ingredient DROP FOREIGN KEY FK_6BAF78702ADD6D8C');
        $this->addSql('ALTER TABLE dish_preparation DROP FOREIGN KEY FK_2BE19911148EB0CB');
        $this->addSql('ALTER TABLE dish_preparation DROP FOREIGN KEY FK_2BE199113DD9B8BA');
        $this->addSql('ALTER TABLE preparation_item DROP FOREIGN KEY FK_ADE673DD3DD9B8BA');
        $this->addSql('ALTER TABLE preparation_item DROP FOREIGN KEY FK_ADE673DD933FE08C');
        $this->addSql('ALTER TABLE restaurant_order DROP FOREIGN KEY FK_BF3420491844E6B7');
        $this->addSql('ALTER TABLE recipe_item DROP FOREIGN KEY FK_60007FC1148EB0CB');
        $this->addSql('ALTER TABLE recipe_item DROP FOREIGN KEY FK_60007FC1933FE08C');
        $this->addSql('ALTER TABLE menu_component DROP FOREIGN KEY FK_50BEC663CCD7E912');
        $this->addSql('ALTER TABLE menu_component DROP FOREIGN KEY FK_50BEC663148EB0CB');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F09E238517C');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F09148EB0CB');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F09CCD7E912');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F09727ACA70');
        $this->addSql('ALTER TABLE physical_inventory DROP FOREIGN KEY FK_490A2FBBB03A8386');
        $this->addSql('DROP TABLE inventory_line');
        $this->addSql('DROP TABLE base_preparation');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE dish');
        $this->addSql('DROP TABLE supplier');
        $this->addSql('DROP TABLE ingredient');
        $this->addSql('DROP TABLE menu');
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP TABLE dish_preparation');
        $this->addSql('DROP TABLE preparation_item');
        $this->addSql('DROP TABLE restaurant_order');
        $this->addSql('DROP TABLE recipe_item');
        $this->addSql('DROP TABLE menu_component');
        $this->addSql('DROP TABLE order_item');
        $this->addSql('DROP TABLE physical_inventory');
    }
}
