<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251229133122 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE livraison DROP CONSTRAINT fk_a60c9f1fc2d35d67');
        $this->addSql('DROP INDEX uniq_livraison_sous_commande');
        $this->addSql('ALTER TABLE livraison ADD vehicule_requis VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE livraison ADD distance_totale_km DOUBLE PRECISION DEFAULT NULL');
        $this->addSql('ALTER TABLE livraison RENAME COLUMN sous_commande_id TO commande_id');
        $this->addSql('ALTER TABLE livraison ADD CONSTRAINT FK_A60C9F1F82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_A60C9F1F82EA2E54 ON livraison (commande_id)');
        $this->addSql('ALTER TABLE sous_commande ADD livraison_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE sous_commande ADD ordre_collecte INT DEFAULT NULL');
        $this->addSql('ALTER TABLE sous_commande ADD is_recuperee BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE sous_commande ADD recuperee_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('COMMENT ON COLUMN sous_commande.recuperee_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE sous_commande ADD CONSTRAINT FK_66A492288E54FB25 FOREIGN KEY (livraison_id) REFERENCES livraison (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX idx_sous_commande_livraison ON sous_commande (livraison_id)');
        $this->addSql('CREATE INDEX idx_sous_commande_ordre ON sous_commande (ordre_collecte)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('ALTER TABLE sous_commande DROP CONSTRAINT FK_66A492288E54FB25');
        $this->addSql('DROP INDEX idx_sous_commande_livraison');
        $this->addSql('DROP INDEX idx_sous_commande_ordre');
        $this->addSql('ALTER TABLE sous_commande DROP livraison_id');
        $this->addSql('ALTER TABLE sous_commande DROP ordre_collecte');
        $this->addSql('ALTER TABLE sous_commande DROP is_recuperee');
        $this->addSql('ALTER TABLE sous_commande DROP recuperee_at');
        $this->addSql('ALTER TABLE livraison DROP CONSTRAINT FK_A60C9F1F82EA2E54');
        $this->addSql('DROP INDEX IDX_A60C9F1F82EA2E54');
        $this->addSql('ALTER TABLE livraison DROP vehicule_requis');
        $this->addSql('ALTER TABLE livraison DROP distance_totale_km');
        $this->addSql('ALTER TABLE livraison RENAME COLUMN commande_id TO sous_commande_id');
        $this->addSql('ALTER TABLE livraison ADD CONSTRAINT fk_a60c9f1fc2d35d67 FOREIGN KEY (sous_commande_id) REFERENCES sous_commande (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE UNIQUE INDEX uniq_livraison_sous_commande ON livraison (sous_commande_id)');
    }
}
