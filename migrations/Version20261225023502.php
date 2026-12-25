<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225023502 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE puntos_mapa');
        $this->addSql('ALTER TABLE configuracion_sitio ADD COLUMN url_facebook VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE configuracion_sitio ADD COLUMN url_instagram VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE configuracion_sitio ADD COLUMN url_youtube VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE configuracion_sitio ADD COLUMN url_patreon VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE siembras ADD COLUMN url_google_maps_original VARCHAR(500) DEFAULT NULL');
        $this->addSql("ALTER TABLE siembras ADD COLUMN latitud NUMERIC(10, 7) NOT NULL DEFAULT '5.5352800'");
        $this->addSql("ALTER TABLE siembras ADD COLUMN longitud NUMERIC(10, 7) NOT NULL DEFAULT '-73.3677800'");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE puntos_mapa (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, etiqueta VARCHAR(120) DEFAULT NULL COLLATE "BINARY", url_google_maps_original VARCHAR(500) DEFAULT NULL COLLATE "BINARY", latitud NUMERIC(10, 7) NOT NULL, longitud NUMERIC(10, 7) NOT NULL, notas VARCHAR(255) DEFAULT NULL COLLATE "BINARY", siembra_id INTEGER NOT NULL, CONSTRAINT FK_E6A6D517A0EA7352 FOREIGN KEY (siembra_id) REFERENCES siembras (id) ON UPDATE NO ACTION ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_E6A6D517A0EA7352 ON puntos_mapa (siembra_id)');
        $this->addSql('CREATE TEMPORARY TABLE __temp__configuracion_sitio AS SELECT id, nombre_sitio, lema, descripcion_seo, logo_header, altura_logo_header, logo_footer, altura_logo_footer, favicon, favicon_admin, descripcion_footer, titulo_columna_footer1, titulo_columna_footer2, texto_copyright, texto_pie_derecho, mostrar_boton_header, texto_boton_header, url_boton_header, actualizado_en FROM configuracion_sitio');
        $this->addSql('DROP TABLE configuracion_sitio');
        $this->addSql('CREATE TABLE configuracion_sitio (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nombre_sitio VARCHAR(120) NOT NULL, lema VARCHAR(160) NOT NULL, descripcion_seo CLOB NOT NULL, logo_header VARCHAR(255) DEFAULT NULL, altura_logo_header INTEGER NOT NULL, logo_footer VARCHAR(255) DEFAULT NULL, altura_logo_footer INTEGER NOT NULL, favicon VARCHAR(255) DEFAULT NULL, favicon_admin VARCHAR(255) DEFAULT NULL, descripcion_footer CLOB NOT NULL, titulo_columna_footer1 VARCHAR(80) NOT NULL, titulo_columna_footer2 VARCHAR(80) NOT NULL, texto_copyright VARCHAR(180) NOT NULL, texto_pie_derecho VARCHAR(180) NOT NULL, mostrar_boton_header BOOLEAN NOT NULL, texto_boton_header VARCHAR(60) NOT NULL, url_boton_header VARCHAR(255) NOT NULL, actualizado_en DATETIME NOT NULL)');
        $this->addSql('INSERT INTO configuracion_sitio (id, nombre_sitio, lema, descripcion_seo, logo_header, altura_logo_header, logo_footer, altura_logo_footer, favicon, favicon_admin, descripcion_footer, titulo_columna_footer1, titulo_columna_footer2, texto_copyright, texto_pie_derecho, mostrar_boton_header, texto_boton_header, url_boton_header, actualizado_en) SELECT id, nombre_sitio, lema, descripcion_seo, logo_header, altura_logo_header, logo_footer, altura_logo_footer, favicon, favicon_admin, descripcion_footer, titulo_columna_footer1, titulo_columna_footer2, texto_copyright, texto_pie_derecho, mostrar_boton_header, texto_boton_header, url_boton_header, actualizado_en FROM __temp__configuracion_sitio');
        $this->addSql('DROP TABLE __temp__configuracion_sitio');
        $this->addSql('CREATE TEMPORARY TABLE __temp__siembras AS SELECT id, codigo_externo, nombre_lugar, municipio, fecha_siembra, numero_plantas, especie_principal, descripcion, videos_youtube, imagen_principal, publicado, creado_en, actualizado_en FROM siembras');
        $this->addSql('DROP TABLE siembras');
        $this->addSql('CREATE TABLE siembras (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, codigo_externo VARCHAR(80) DEFAULT NULL, nombre_lugar VARCHAR(180) NOT NULL, municipio VARCHAR(100) DEFAULT NULL, fecha_siembra DATE NOT NULL, numero_plantas INTEGER NOT NULL, especie_principal VARCHAR(120) NOT NULL, descripcion CLOB DEFAULT NULL, videos_youtube CLOB DEFAULT NULL, imagen_principal VARCHAR(255) DEFAULT NULL, publicado BOOLEAN NOT NULL, creado_en DATETIME NOT NULL, actualizado_en DATETIME NOT NULL)');
        $this->addSql('INSERT INTO siembras (id, codigo_externo, nombre_lugar, municipio, fecha_siembra, numero_plantas, especie_principal, descripcion, videos_youtube, imagen_principal, publicado, creado_en, actualizado_en) SELECT id, codigo_externo, nombre_lugar, municipio, fecha_siembra, numero_plantas, especie_principal, descripcion, videos_youtube, imagen_principal, publicado, creado_en, actualizado_en FROM __temp__siembras');
        $this->addSql('DROP TABLE __temp__siembras');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_13F894EF7BFDB88C ON siembras (codigo_externo)');
    }
}
