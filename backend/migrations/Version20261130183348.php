<?php /** @noinspection ALL */

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130183348 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create basket catalogue, photo metadata, customer, administrator, public settings, and enquiry tables.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE admin_user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_admin_user_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE basket_category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(160) NOT NULL, slug VARCHAR(180) NOT NULL, description LONGTEXT DEFAULT NULL, sort_order INT NOT NULL, is_published TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX idx_basket_category_public_order (is_published, sort_order), UNIQUE INDEX uniq_basket_category_slug (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE basket_product (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(180) NOT NULL, slug VARCHAR(200) NOT NULL, short_description VARCHAR(500) DEFAULT NULL, description LONGTEXT DEFAULT NULL, configuration_options JSON NOT NULL, sort_order INT NOT NULL, is_published TINYINT NOT NULL, is_featured TINYINT NOT NULL, price_from NUMERIC(10, 2) DEFAULT NULL, currency VARCHAR(3) DEFAULT NULL, availability_status VARCHAR(32) DEFAULT NULL, seo_title VARCHAR(180) DEFAULT NULL, seo_description VARCHAR(320) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, category_id INT NOT NULL, INDEX idx_basket_product_public_order (is_published, sort_order), INDEX idx_basket_product_featured (is_published, is_featured), UNIQUE INDEX uniq_basket_product_slug (slug), INDEX IDX_17ED14B412469DE2 (category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE basket_product_photo (id INT AUTO_INCREMENT NOT NULL, storage_path VARCHAR(512) NOT NULL, alt_text VARCHAR(255) NOT NULL, mime_type VARCHAR(100) NOT NULL, size_bytes BIGINT NOT NULL, position INT NOT NULL, is_primary TINYINT NOT NULL, width INT DEFAULT NULL, height INT DEFAULT NULL, product_id INT NOT NULL, INDEX idx_basket_product_photo_order (product_id, position), UNIQUE INDEX uniq_basket_product_photo_path (storage_path), INDEX IDX_B7C824B54584665A (product_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE customer (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, email VARCHAR(254) DEFAULT NULL, phone VARCHAR(40) DEFAULT NULL, created_at DATETIME NOT NULL, INDEX idx_customer_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE order_enquiry (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, preferred_contact_method VARCHAR(20) NOT NULL, phone VARCHAR(40) DEFAULT NULL, email VARCHAR(254) DEFAULT NULL, message LONGTEXT NOT NULL, product_name_snapshot VARCHAR(180) DEFAULT NULL, product_slug_snapshot VARCHAR(200) DEFAULT NULL, requested_options JSON NOT NULL, status VARCHAR(32) NOT NULL, internal_notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, product_id INT DEFAULT NULL, customer_id INT DEFAULT NULL, INDEX idx_order_enquiry_status_date (status, created_at), INDEX idx_order_enquiry_product (product_id), INDEX IDX_6BE3C0CF9395C3F3 (customer_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE site_setting (id INT AUTO_INCREMENT NOT NULL, setting_key VARCHAR(100) NOT NULL, setting_value JSON NOT NULL, is_public TINYINT NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX uniq_site_setting_key (setting_key), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE basket_product ADD CONSTRAINT FK_17ED14B412469DE2 FOREIGN KEY (category_id) REFERENCES basket_category (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE basket_product_photo ADD CONSTRAINT FK_B7C824B54584665A FOREIGN KEY (product_id) REFERENCES basket_product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE order_enquiry ADD CONSTRAINT FK_6BE3C0CF4584665A FOREIGN KEY (product_id) REFERENCES basket_product (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE order_enquiry ADD CONSTRAINT FK_6BE3C0CF9395C3F3 FOREIGN KEY (customer_id) REFERENCES customer (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE basket_product DROP FOREIGN KEY FK_17ED14B412469DE2');
        $this->addSql('ALTER TABLE basket_product_photo DROP FOREIGN KEY FK_B7C824B54584665A');
        $this->addSql('ALTER TABLE order_enquiry DROP FOREIGN KEY FK_6BE3C0CF4584665A');
        $this->addSql('ALTER TABLE order_enquiry DROP FOREIGN KEY FK_6BE3C0CF9395C3F3');
        $this->addSql('DROP TABLE admin_user');
        $this->addSql('DROP TABLE basket_category');
        $this->addSql('DROP TABLE basket_product');
        $this->addSql('DROP TABLE basket_product_photo');
        $this->addSql('DROP TABLE customer');
        $this->addSql('DROP TABLE order_enquiry');
        $this->addSql('DROP TABLE site_setting');
    }
}
