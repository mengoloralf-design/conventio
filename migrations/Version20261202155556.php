<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202155556 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE tutor (id INT AUTO_INCREMENT NOT NULL, relation_id INT NOT NULL, name VARCHAR(255) NOT NULL, tel_mobile INT NOT NULL, tel_other INT NOT NULL, UNIQUE INDEX UNIQ_990746483256915B (relation_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE tutor ADD CONSTRAINT FK_990746483256915B FOREIGN KEY (relation_id) REFERENCES contract (id)');
        $this->addSql('ALTER TABLE contract ADD deplacement TINYINT(1) NOT NULL, ADD transport_fee_taken TINYINT(1) NOT NULL, ADD lunch_taken TINYINT(1) NOT NULL, ADD host_taken TINYINT(1) NOT NULL, ADD bonus TINYINT(1) NOT NULL, ADD work_hours JSON NOT NULL COMMENT \'(DC2Type:json)\', ADD planned_activities VARCHAR(255) NOT NULL, ADD sharing_token VARCHAR(255) NOT NULL, ADD token_exp_date DATETIME NOT NULL, ADD pdf_unsigned VARCHAR(255) NOT NULL, ADD pdf_signed VARCHAR(255) NOT NULL, ADD address_internship VARCHAR(255) NOT NULL, ADD postal_code_internship VARCHAR(255) NOT NULL, ADD city_internship VARCHAR(255) NOT NULL, ADD country_internship VARCHAR(255) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE tutor DROP FOREIGN KEY FK_990746483256915B');
        $this->addSql('DROP TABLE tutor');
        $this->addSql('ALTER TABLE contract DROP deplacement, DROP transport_fee_taken, DROP lunch_taken, DROP host_taken, DROP bonus, DROP work_hours, DROP planned_activities, DROP sharing_token, DROP token_exp_date, DROP pdf_unsigned, DROP pdf_signed, DROP address_internship, DROP postal_code_internship, DROP city_internship, DROP country_internship');
    }
}
