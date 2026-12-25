<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261224202043 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE puntos_mapa (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, etiqueta VARCHAR(120) DEFAULT NULL, url_google_maps_original VARCHAR(500) DEFAULT NULL, latitud NUMERIC(10, 7) NOT NULL, longitud NUMERIC(10, 7) NOT NULL, notas VARCHAR(255) DEFAULT NULL, siembra_id INTEGER NOT NULL, CONSTRAINT FK_E6A6D517A0EA7352 FOREIGN KEY (siembra_id) REFERENCES siembras (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_E6A6D517A0EA7352 ON puntos_mapa (siembra_id)');
        $this->addSql('CREATE TABLE siembras (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, codigo_externo VARCHAR(80) DEFAULT NULL, nombre_lugar VARCHAR(180) NOT NULL, municipio VARCHAR(100) DEFAULT NULL, fecha_siembra DATE NOT NULL, numero_plantas INTEGER NOT NULL, especie_principal VARCHAR(120) NOT NULL, descripcion CLOB DEFAULT NULL, videos_youtube CLOB DEFAULT NULL, imagen_principal VARCHAR(255) DEFAULT NULL, publicado BOOLEAN NOT NULL, creado_en DATETIME NOT NULL, actualizado_en DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_13F894EF7BFDB88C ON siembras (codigo_externo)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE puntos_mapa');
        $this->addSql('DROP TABLE siembras');
    }
}
