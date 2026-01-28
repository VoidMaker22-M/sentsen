<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251208015405 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE address (id SERIAL NOT NULL, client_id INT NOT NULL, label VARCHAR(100) NOT NULL, full_address VARCHAR(300) NOT NULL, latitude DOUBLE PRECISION NOT NULL, longitude DOUBLE PRECISION NOT NULL, is_default BOOLEAN DEFAULT false NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_address_client ON address (client_id)');
        $this->addSql('COMMENT ON COLUMN address.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('CREATE TABLE administrateur (id SERIAL NOT NULL, user_id INT NOT NULL, level SMALLINT NOT NULL, full_name VARCHAR(120) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_32EB52E8A76ED395 ON administrateur (user_id)');
        $this->addSql('CREATE TABLE category (id SERIAL NOT NULL, parent_id INT DEFAULT NULL, enseigne_id INT DEFAULT NULL, name VARCHAR(100) NOT NULL, description TEXT DEFAULT NULL, slug VARCHAR(140) DEFAULT NULL, position SMALLINT NOT NULL, is_active BOOLEAN NOT NULL, icon_url VARCHAR(255) DEFAULT NULL, type VARCHAR(20) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_category_parent ON category (parent_id)');
        $this->addSql('CREATE INDEX idx_category_enseigne ON category (enseigne_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_category_parent_name ON category (parent_id, name)');
        $this->addSql('CREATE TABLE client (id SERIAL NOT NULL, user_id INT NOT NULL, full_name VARCHAR(120) NOT NULL, loyalty_points INT DEFAULT 0 NOT NULL, avatar_url VARCHAR(255) DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_C7440455A76ED395 ON client (user_id)');
        $this->addSql('CREATE TABLE commande (id SERIAL NOT NULL, client_id INT NOT NULL, total_produits NUMERIC(10, 2) NOT NULL, total_livraison NUMERIC(10, 2) NOT NULL, total NUMERIC(10, 2) NOT NULL, statut VARCHAR(20) NOT NULL, qr_code VARCHAR(64) NOT NULL, pin_code VARCHAR(6) NOT NULL, delivery_address VARCHAR(300) DEFAULT NULL, delivery_lat DOUBLE PRECISION DEFAULT NULL, delivery_lng DOUBLE PRECISION DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, paid_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, canceled_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_commande_client ON commande (client_id)');
        $this->addSql('COMMENT ON COLUMN commande.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN commande.paid_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN commande.canceled_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('CREATE TABLE enseigne (id SERIAL NOT NULL, user_id INT NOT NULL, category_id INT DEFAULT NULL, trade_name VARCHAR(120) NOT NULL, is_open BOOLEAN DEFAULT true NOT NULL, avg_preparations_minutes INT DEFAULT NULL, address VARCHAR(255) NOT NULL, latitude DOUBLE PRECISION DEFAULT NULL, longitude DOUBLE PRECISION DEFAULT NULL, logo_url VARCHAR(255) DEFAULT NULL, cover_image_url VARCHAR(255) DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_37D4778EA76ED395 ON enseigne (user_id)');
        $this->addSql('CREATE INDEX IDX_37D4778E12469DE2 ON enseigne (category_id)');
        $this->addSql('CREATE TABLE event_log (id SERIAL NOT NULL, actor_id INT DEFAULT NULL, action VARCHAR(80) NOT NULL, entity_type VARCHAR(80) NOT NULL, entity_id INT NOT NULL, metadata JSON DEFAULT NULL, ip VARCHAR(64) DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_event_log_actor ON event_log (actor_id)');
        $this->addSql('CREATE INDEX idx_event_log_entity ON event_log (entity_type, entity_id)');
        $this->addSql('CREATE INDEX idx_event_log_action ON event_log (action)');
        $this->addSql('COMMENT ON COLUMN event_log.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('CREATE TABLE ligne_commande (id SERIAL NOT NULL, sous_commande_id INT NOT NULL, produit_id INT NOT NULL, quantity INT NOT NULL, unit_price NUMERIC(10, 2) NOT NULL, total_ligne NUMERIC(10, 2) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_ligne_commande_sous_commande ON ligne_commande (sous_commande_id)');
        $this->addSql('CREATE INDEX idx_ligne_commande_produit ON ligne_commande (produit_id)');
        $this->addSql('CREATE TABLE livraison (id SERIAL NOT NULL, sous_commande_id INT NOT NULL, livreur_id INT DEFAULT NULL, statut VARCHAR(30) NOT NULL, pickup_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, delivered_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, last_lat DOUBLE PRECISION DEFAULT NULL, last_lng DOUBLE PRECISION DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, pickup_qr_code VARCHAR(64) DEFAULT NULL, pickup_pin_code VARCHAR(6) DEFAULT NULL, pickup_code_expires_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, pickup_requested_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, pickup_verified_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, pickup_method VARCHAR(10) DEFAULT NULL, pickup_attempts INT DEFAULT NULL, pickup_verified_by_user_id INT DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_livraison_livreur ON livraison (livreur_id)');
        $this->addSql('CREATE INDEX idx_livraison_statut ON livraison (statut)');
        $this->addSql('CREATE UNIQUE INDEX uniq_livraison_sous_commande ON livraison (sous_commande_id)');
        $this->addSql('COMMENT ON COLUMN livraison.pickup_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN livraison.delivered_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN livraison.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN livraison.updated_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN livraison.pickup_code_expires_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN livraison.pickup_requested_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN livraison.pickup_verified_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('CREATE TABLE livreur (id SERIAL NOT NULL, user_id INT NOT NULL, vehicule_type VARCHAR(20) NOT NULL, license_id VARCHAR(60) DEFAULT NULL, is_available BOOLEAN DEFAULT true NOT NULL, avatar_url VARCHAR(255) DEFAULT NULL, full_name VARCHAR(120) DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_EB7A4E6DA76ED395 ON livreur (user_id)');
        $this->addSql('CREATE TABLE notification (id SERIAL NOT NULL, user_id INT NOT NULL, type VARCHAR(60) NOT NULL, title VARCHAR(255) DEFAULT \'\' NOT NULL, message TEXT NOT NULL, payload JSON DEFAULT NULL, is_read BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_notification_user ON notification (user_id)');
        $this->addSql('CREATE INDEX idx_notification_is_read ON notification (is_read)');
        $this->addSql('CREATE INDEX idx_notification_type ON notification (type)');
        $this->addSql('COMMENT ON COLUMN notification.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('CREATE TABLE paiement (id SERIAL NOT NULL, commande_id INT NOT NULL, methode VARCHAR(10) NOT NULL, reference VARCHAR(80) DEFAULT NULL, statut VARCHAR(12) NOT NULL, payload JSON DEFAULT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_paiement_statut ON paiement (statut)');
        $this->addSql('CREATE INDEX idx_paiement_reference ON paiement (reference)');
        $this->addSql('CREATE UNIQUE INDEX uniq_paiement_commande ON paiement (commande_id)');
        $this->addSql('COMMENT ON COLUMN paiement.updated_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('CREATE TABLE panier (id SERIAL NOT NULL, client_id INT NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_panier_client ON panier (client_id)');
        $this->addSql('COMMENT ON COLUMN panier.updated_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('CREATE TABLE panier_item (id SERIAL NOT NULL, panier_id INT NOT NULL, produit_id INT NOT NULL, quantity INT NOT NULL, unit_price NUMERIC(10, 2) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_panier_item_panier ON panier_item (panier_id)');
        $this->addSql('CREATE INDEX idx_panier_item_produit ON panier_item (produit_id)');
        $this->addSql('CREATE TABLE produit (id SERIAL NOT NULL, enseigne_id INT NOT NULL, category_id INT DEFAULT NULL, name VARCHAR(150) NOT NULL, description VARCHAR(500) DEFAULT NULL, price NUMERIC(10, 2) NOT NULL, image_url VARCHAR(255) DEFAULT NULL, stock INT NOT NULL, is_available BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_29A5EC276C2A0A71 ON produit (enseigne_id)');
        $this->addSql('CREATE INDEX idx_produit_enseigne_dispo ON produit (enseigne_id, is_available)');
        $this->addSql('CREATE INDEX idx_produit_category ON produit (category_id)');
        $this->addSql('COMMENT ON COLUMN produit.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('CREATE TABLE refresh_tokens (id SERIAL NOT NULL, refresh_token VARCHAR(128) NOT NULL, username VARCHAR(255) NOT NULL, valid TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_9BACE7E1C74F2195 ON refresh_tokens (refresh_token)');
        $this->addSql('CREATE TABLE sous_commande (id SERIAL NOT NULL, commande_id INT NOT NULL, enseigne_id INT NOT NULL, statut VARCHAR(20) NOT NULL, prep_eta_minutes INT DEFAULT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_sous_commande_commande ON sous_commande (commande_id)');
        $this->addSql('CREATE INDEX idx_sous_commande_enseigne ON sous_commande (enseigne_id)');
        $this->addSql('COMMENT ON COLUMN sous_commande.updated_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('CREATE TABLE "user" (id SERIAL NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, telephone VARCHAR(20) NOT NULL, is_active BOOLEAN DEFAULT true NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, fcm_token VARCHAR(255) DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL ON "user" (email)');
        $this->addSql('COMMENT ON COLUMN "user".created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('CREATE TABLE webhook_event_dedup (provider VARCHAR(40) NOT NULL, event_id VARCHAR(120) NOT NULL, processed_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(provider, event_id))');
        $this->addSql('COMMENT ON COLUMN webhook_event_dedup.processed_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE address ADD CONSTRAINT FK_D4E6F8119EB6921 FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE administrateur ADD CONSTRAINT FK_32EB52E8A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE category ADD CONSTRAINT FK_64C19C1727ACA70 FOREIGN KEY (parent_id) REFERENCES category (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE category ADD CONSTRAINT FK_64C19C16C2A0A71 FOREIGN KEY (enseigne_id) REFERENCES enseigne (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE client ADD CONSTRAINT FK_C7440455A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE commande ADD CONSTRAINT FK_6EEAA67D19EB6921 FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE enseigne ADD CONSTRAINT FK_37D4778EA76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE enseigne ADD CONSTRAINT FK_37D4778E12469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE event_log ADD CONSTRAINT FK_9EF0AD1610DAF24A FOREIGN KEY (actor_id) REFERENCES "user" (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74BC2D35D67 FOREIGN KEY (sous_commande_id) REFERENCES sous_commande (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74BF347EFB FOREIGN KEY (produit_id) REFERENCES produit (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE livraison ADD CONSTRAINT FK_A60C9F1FC2D35D67 FOREIGN KEY (sous_commande_id) REFERENCES sous_commande (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE livraison ADD CONSTRAINT FK_A60C9F1FF8646701 FOREIGN KEY (livreur_id) REFERENCES livreur (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE livreur ADD CONSTRAINT FK_EB7A4E6DA76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAA76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE paiement ADD CONSTRAINT FK_B1DC7A1E82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE panier ADD CONSTRAINT FK_24CC0DF219EB6921 FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE panier_item ADD CONSTRAINT FK_EBFD0067F77D927C FOREIGN KEY (panier_id) REFERENCES panier (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE panier_item ADD CONSTRAINT FK_EBFD0067F347EFB FOREIGN KEY (produit_id) REFERENCES produit (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE produit ADD CONSTRAINT FK_29A5EC276C2A0A71 FOREIGN KEY (enseigne_id) REFERENCES enseigne (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE produit ADD CONSTRAINT FK_29A5EC2712469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE sous_commande ADD CONSTRAINT FK_66A4922882EA2E54 FOREIGN KEY (commande_id) REFERENCES commande (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE sous_commande ADD CONSTRAINT FK_66A492286C2A0A71 FOREIGN KEY (enseigne_id) REFERENCES enseigne (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('ALTER TABLE address DROP CONSTRAINT FK_D4E6F8119EB6921');
        $this->addSql('ALTER TABLE administrateur DROP CONSTRAINT FK_32EB52E8A76ED395');
        $this->addSql('ALTER TABLE category DROP CONSTRAINT FK_64C19C1727ACA70');
        $this->addSql('ALTER TABLE category DROP CONSTRAINT FK_64C19C16C2A0A71');
        $this->addSql('ALTER TABLE client DROP CONSTRAINT FK_C7440455A76ED395');
        $this->addSql('ALTER TABLE commande DROP CONSTRAINT FK_6EEAA67D19EB6921');
        $this->addSql('ALTER TABLE enseigne DROP CONSTRAINT FK_37D4778EA76ED395');
        $this->addSql('ALTER TABLE enseigne DROP CONSTRAINT FK_37D4778E12469DE2');
        $this->addSql('ALTER TABLE event_log DROP CONSTRAINT FK_9EF0AD1610DAF24A');
        $this->addSql('ALTER TABLE ligne_commande DROP CONSTRAINT FK_3170B74BC2D35D67');
        $this->addSql('ALTER TABLE ligne_commande DROP CONSTRAINT FK_3170B74BF347EFB');
        $this->addSql('ALTER TABLE livraison DROP CONSTRAINT FK_A60C9F1FC2D35D67');
        $this->addSql('ALTER TABLE livraison DROP CONSTRAINT FK_A60C9F1FF8646701');
        $this->addSql('ALTER TABLE livreur DROP CONSTRAINT FK_EB7A4E6DA76ED395');
        $this->addSql('ALTER TABLE notification DROP CONSTRAINT FK_BF5476CAA76ED395');
        $this->addSql('ALTER TABLE paiement DROP CONSTRAINT FK_B1DC7A1E82EA2E54');
        $this->addSql('ALTER TABLE panier DROP CONSTRAINT FK_24CC0DF219EB6921');
        $this->addSql('ALTER TABLE panier_item DROP CONSTRAINT FK_EBFD0067F77D927C');
        $this->addSql('ALTER TABLE panier_item DROP CONSTRAINT FK_EBFD0067F347EFB');
        $this->addSql('ALTER TABLE produit DROP CONSTRAINT FK_29A5EC276C2A0A71');
        $this->addSql('ALTER TABLE produit DROP CONSTRAINT FK_29A5EC2712469DE2');
        $this->addSql('ALTER TABLE sous_commande DROP CONSTRAINT FK_66A4922882EA2E54');
        $this->addSql('ALTER TABLE sous_commande DROP CONSTRAINT FK_66A492286C2A0A71');
        $this->addSql('DROP TABLE address');
        $this->addSql('DROP TABLE administrateur');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE client');
        $this->addSql('DROP TABLE commande');
        $this->addSql('DROP TABLE enseigne');
        $this->addSql('DROP TABLE event_log');
        $this->addSql('DROP TABLE ligne_commande');
        $this->addSql('DROP TABLE livraison');
        $this->addSql('DROP TABLE livreur');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE paiement');
        $this->addSql('DROP TABLE panier');
        $this->addSql('DROP TABLE panier_item');
        $this->addSql('DROP TABLE produit');
        $this->addSql('DROP TABLE refresh_tokens');
        $this->addSql('DROP TABLE sous_commande');
        $this->addSql('DROP TABLE "user"');
        $this->addSql('DROP TABLE webhook_event_dedup');
    }
}
