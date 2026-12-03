<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261002170510 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE app_user (id CHAR(36) NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, access_level VARCHAR(255) NOT NULL, timezone VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_88BDF3E9E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE client (id CHAR(36) NOT NULL, name VARCHAR(180) NOT NULL, hourly_rate_amount NUMERIC(10, 2) DEFAULT NULL, currency VARCHAR(3) DEFAULT NULL, free_hours_per_month NUMERIC(8, 2) DEFAULT NULL, billing_legal_name VARCHAR(255) DEFAULT NULL, billing_tax_id VARCHAR(64) DEFAULT NULL, billing_address LONGTEXT DEFAULT NULL, billing_email VARCHAR(180) DEFAULT NULL, billing_notes LONGTEXT DEFAULT NULL, archived TINYINT NOT NULL, user_id CHAR(36) NOT NULL, payment_profile_id CHAR(36) DEFAULT NULL, INDEX IDX_C7440455A76ED395 (user_id), INDEX IDX_C7440455F90C936D (payment_profile_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE payment_profile (id CHAR(36) NOT NULL, label VARCHAR(120) NOT NULL, legal_name VARCHAR(255) DEFAULT NULL, tax_id VARCHAR(64) DEFAULT NULL, address LONGTEXT DEFAULT NULL, bank_name VARCHAR(120) DEFAULT NULL, iban VARCHAR(64) DEFAULT NULL, swift VARCHAR(16) DEFAULT NULL, payment_details LONGTEXT DEFAULT NULL, is_default TINYINT NOT NULL, user_id CHAR(36) NOT NULL, INDEX IDX_981EA4E5A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE project (id CHAR(36) NOT NULL, name VARCHAR(180) NOT NULL, archived TINYINT NOT NULL, user_id CHAR(36) NOT NULL, client_id CHAR(36) NOT NULL, INDEX IDX_2FB3D0EEA76ED395 (user_id), INDEX IDX_2FB3D0EE19EB6921 (client_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE refresh_token (id CHAR(36) NOT NULL, selector VARCHAR(32) NOT NULL, verifier_hash VARCHAR(64) NOT NULL, expires_at DATETIME NOT NULL, user_id CHAR(36) NOT NULL, UNIQUE INDEX UNIQ_C74F21959692E25D (selector), INDEX IDX_C74F2195A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tag (id CHAR(36) NOT NULL, name VARCHAR(80) NOT NULL, user_id CHAR(36) NOT NULL, UNIQUE INDEX uniq_tag_user_name (user_id, name), INDEX IDX_389B783A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE task (id CHAR(36) NOT NULL, name VARCHAR(180) NOT NULL, archived TINYINT NOT NULL, user_id CHAR(36) NOT NULL, project_id CHAR(36) NOT NULL, INDEX IDX_527EDB25A76ED395 (user_id), INDEX IDX_527EDB25166D1F9C (project_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE task_tag (task_id CHAR(36) NOT NULL, tag_id CHAR(36) NOT NULL, INDEX IDX_6C0B4F048DB60186 (task_id), INDEX IDX_6C0B4F04BAD26311 (tag_id), PRIMARY KEY (task_id, tag_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE time_entry (id CHAR(36) NOT NULL, description VARCHAR(2000) NOT NULL, started_at DATETIME NOT NULL, ended_at DATETIME DEFAULT NULL, billable TINYINT NOT NULL, updated_at DATETIME NOT NULL, deleted_at DATETIME DEFAULT NULL, user_id CHAR(36) NOT NULL, client_id CHAR(36) DEFAULT NULL, project_id CHAR(36) DEFAULT NULL, task_id CHAR(36) DEFAULT NULL, INDEX idx_time_entry_user_started (user_id, started_at), INDEX IDX_6E537C0CA76ED395 (user_id), INDEX IDX_6E537C0C19EB6921 (client_id), INDEX IDX_6E537C0C166D1F9C (project_id), INDEX IDX_6E537C0C8DB60186 (task_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE client ADD CONSTRAINT FK_C7440455A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE client ADD CONSTRAINT FK_C7440455F90C936D FOREIGN KEY (payment_profile_id) REFERENCES payment_profile (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE payment_profile ADD CONSTRAINT FK_981EA4E5A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EEA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EE19EB6921 FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE refresh_token ADD CONSTRAINT FK_C74F2195A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tag ADD CONSTRAINT FK_389B783A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE task ADD CONSTRAINT FK_527EDB25A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE task ADD CONSTRAINT FK_527EDB25166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE task_tag ADD CONSTRAINT FK_6C0B4F048DB60186 FOREIGN KEY (task_id) REFERENCES task (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE task_tag ADD CONSTRAINT FK_6C0B4F04BAD26311 FOREIGN KEY (tag_id) REFERENCES tag (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE time_entry ADD CONSTRAINT FK_6E537C0CA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE time_entry ADD CONSTRAINT FK_6E537C0C19EB6921 FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE time_entry ADD CONSTRAINT FK_6E537C0C166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE time_entry ADD CONSTRAINT FK_6E537C0C8DB60186 FOREIGN KEY (task_id) REFERENCES task (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE client DROP FOREIGN KEY FK_C7440455A76ED395');
        $this->addSql('ALTER TABLE client DROP FOREIGN KEY FK_C7440455F90C936D');
        $this->addSql('ALTER TABLE payment_profile DROP FOREIGN KEY FK_981EA4E5A76ED395');
        $this->addSql('ALTER TABLE project DROP FOREIGN KEY FK_2FB3D0EEA76ED395');
        $this->addSql('ALTER TABLE project DROP FOREIGN KEY FK_2FB3D0EE19EB6921');
        $this->addSql('ALTER TABLE refresh_token DROP FOREIGN KEY FK_C74F2195A76ED395');
        $this->addSql('ALTER TABLE tag DROP FOREIGN KEY FK_389B783A76ED395');
        $this->addSql('ALTER TABLE task DROP FOREIGN KEY FK_527EDB25A76ED395');
        $this->addSql('ALTER TABLE task DROP FOREIGN KEY FK_527EDB25166D1F9C');
        $this->addSql('ALTER TABLE task_tag DROP FOREIGN KEY FK_6C0B4F048DB60186');
        $this->addSql('ALTER TABLE task_tag DROP FOREIGN KEY FK_6C0B4F04BAD26311');
        $this->addSql('ALTER TABLE time_entry DROP FOREIGN KEY FK_6E537C0CA76ED395');
        $this->addSql('ALTER TABLE time_entry DROP FOREIGN KEY FK_6E537C0C19EB6921');
        $this->addSql('ALTER TABLE time_entry DROP FOREIGN KEY FK_6E537C0C166D1F9C');
        $this->addSql('ALTER TABLE time_entry DROP FOREIGN KEY FK_6E537C0C8DB60186');
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP TABLE client');
        $this->addSql('DROP TABLE payment_profile');
        $this->addSql('DROP TABLE project');
        $this->addSql('DROP TABLE refresh_token');
        $this->addSql('DROP TABLE tag');
        $this->addSql('DROP TABLE task');
        $this->addSql('DROP TABLE task_tag');
        $this->addSql('DROP TABLE time_entry');
    }
}
