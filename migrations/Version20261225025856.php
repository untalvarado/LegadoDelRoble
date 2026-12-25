<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225025856 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE albumes_galeria (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, titulo VARCHAR(160) NOT NULL, slug VARCHAR(180) NOT NULL, descripcion CLOB DEFAULT NULL, fecha_evento DATE DEFAULT NULL, imagen_portada VARCHAR(255) DEFAULT NULL, imagen_por_defecto VARCHAR(255) DEFAULT NULL, orden INTEGER NOT NULL, publicado BOOLEAN NOT NULL, creado_en DATETIME NOT NULL, siembra_id INTEGER DEFAULT NULL, CONSTRAINT FK_B5A21E9FA0EA7352 FOREIGN KEY (siembra_id) REFERENCES siembras (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B5A21E9F989D9B62 ON albumes_galeria (slug)');
        $this->addSql('CREATE INDEX IDX_B5A21E9FA0EA7352 ON albumes_galeria (siembra_id)');
        $this->addSql('CREATE TABLE articulos_blog (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, titulo VARCHAR(200) NOT NULL, slug VARCHAR(220) NOT NULL, extracto CLOB NOT NULL, contenido CLOB NOT NULL, imagen_portada VARCHAR(255) DEFAULT NULL, imagen_por_defecto VARCHAR(255) DEFAULT NULL, autor_nombre VARCHAR(120) NOT NULL, destacado BOOLEAN NOT NULL, publicado BOOLEAN NOT NULL, publicado_en DATETIME NOT NULL, creado_en DATETIME NOT NULL, actualizado_en DATETIME NOT NULL, categoria_id INTEGER DEFAULT NULL, siembra_relacionada_id INTEGER DEFAULT NULL, CONSTRAINT FK_BAEED55A3397707A FOREIGN KEY (categoria_id) REFERENCES categorias_blog (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_BAEED55AEDFD133A FOREIGN KEY (siembra_relacionada_id) REFERENCES siembras (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BAEED55A989D9B62 ON articulos_blog (slug)');
        $this->addSql('CREATE INDEX IDX_BAEED55A3397707A ON articulos_blog (categoria_id)');
        $this->addSql('CREATE INDEX IDX_BAEED55AEDFD133A ON articulos_blog (siembra_relacionada_id)');
        $this->addSql('CREATE TABLE categorias_blog (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nombre VARCHAR(100) NOT NULL, slug VARCHAR(120) NOT NULL, descripcion VARCHAR(255) DEFAULT NULL, orden INTEGER NOT NULL, activa BOOLEAN NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_EC692DD6989D9B62 ON categorias_blog (slug)');
        $this->addSql('CREATE TABLE fotos_galeria (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, archivo VARCHAR(255) DEFAULT NULL, ruta_estatica VARCHAR(255) DEFAULT NULL, titulo VARCHAR(140) DEFAULT NULL, pie_de_foto VARCHAR(255) DEFAULT NULL, orden INTEGER NOT NULL, publicado BOOLEAN NOT NULL, creado_en DATETIME NOT NULL, album_id INTEGER NOT NULL, siembra_id INTEGER DEFAULT NULL, CONSTRAINT FK_D4E7DE791137ABCF FOREIGN KEY (album_id) REFERENCES albumes_galeria (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_D4E7DE79A0EA7352 FOREIGN KEY (siembra_id) REFERENCES siembras (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_D4E7DE791137ABCF ON fotos_galeria (album_id)');
        $this->addSql('CREATE INDEX IDX_D4E7DE79A0EA7352 ON fotos_galeria (siembra_id)');
        $this->addSql('CREATE TEMPORARY TABLE __temp__siembras AS SELECT id, codigo_externo, nombre_lugar, municipio, fecha_siembra, numero_plantas, especie_principal, descripcion, videos_youtube, imagen_principal, publicado, creado_en, actualizado_en, url_google_maps_original, latitud, longitud FROM siembras');
        $this->addSql('DROP TABLE siembras');
        $this->addSql('CREATE TABLE siembras (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, codigo_externo VARCHAR(80) DEFAULT NULL, nombre_lugar VARCHAR(180) NOT NULL, municipio VARCHAR(100) DEFAULT NULL, fecha_siembra DATE NOT NULL, numero_plantas INTEGER NOT NULL, especie_principal VARCHAR(120) NOT NULL, descripcion CLOB DEFAULT NULL, videos_youtube CLOB DEFAULT NULL, imagen_principal VARCHAR(255) DEFAULT NULL, publicado BOOLEAN NOT NULL, creado_en DATETIME NOT NULL, actualizado_en DATETIME NOT NULL, url_google_maps_original VARCHAR(500) DEFAULT NULL, latitud NUMERIC(10, 7) NOT NULL, longitud NUMERIC(10, 7) NOT NULL)');
        $this->addSql('INSERT INTO siembras (id, codigo_externo, nombre_lugar, municipio, fecha_siembra, numero_plantas, especie_principal, descripcion, videos_youtube, imagen_principal, publicado, creado_en, actualizado_en, url_google_maps_original, latitud, longitud) SELECT id, codigo_externo, nombre_lugar, municipio, fecha_siembra, numero_plantas, especie_principal, descripcion, videos_youtube, imagen_principal, publicado, creado_en, actualizado_en, url_google_maps_original, latitud, longitud FROM __temp__siembras');
        $this->addSql('DROP TABLE __temp__siembras');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_13F894EF7BFDB88C ON siembras (codigo_externo)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE albumes_galeria');
        $this->addSql('DROP TABLE articulos_blog');
        $this->addSql('DROP TABLE categorias_blog');
        $this->addSql('DROP TABLE fotos_galeria');
        $this->addSql('CREATE TEMPORARY TABLE __temp__siembras AS SELECT id, codigo_externo, nombre_lugar, municipio, fecha_siembra, numero_plantas, especie_principal, url_google_maps_original, latitud, longitud, descripcion, videos_youtube, imagen_principal, publicado, creado_en, actualizado_en FROM siembras');
        $this->addSql('DROP TABLE siembras');
        $this->addSql('CREATE TABLE siembras (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, codigo_externo VARCHAR(80) DEFAULT NULL, nombre_lugar VARCHAR(180) NOT NULL, municipio VARCHAR(100) DEFAULT NULL, fecha_siembra DATE NOT NULL, numero_plantas INTEGER NOT NULL, especie_principal VARCHAR(120) NOT NULL, url_google_maps_original VARCHAR(500) DEFAULT NULL, latitud NUMERIC(10, 7) DEFAULT \'5.5352800\' NOT NULL, longitud NUMERIC(10, 7) DEFAULT \'-73.3677800\' NOT NULL, descripcion CLOB DEFAULT NULL, videos_youtube CLOB DEFAULT NULL, imagen_principal VARCHAR(255) DEFAULT NULL, publicado BOOLEAN NOT NULL, creado_en DATETIME NOT NULL, actualizado_en DATETIME NOT NULL)');
        $this->addSql('INSERT INTO siembras (id, codigo_externo, nombre_lugar, municipio, fecha_siembra, numero_plantas, especie_principal, url_google_maps_original, latitud, longitud, descripcion, videos_youtube, imagen_principal, publicado, creado_en, actualizado_en) SELECT id, codigo_externo, nombre_lugar, municipio, fecha_siembra, numero_plantas, especie_principal, url_google_maps_original, latitud, longitud, descripcion, videos_youtube, imagen_principal, publicado, creado_en, actualizado_en FROM __temp__siembras');
        $this->addSql('DROP TABLE __temp__siembras');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_13F894EF7BFDB88C ON siembras (codigo_externo)');
    }
}
