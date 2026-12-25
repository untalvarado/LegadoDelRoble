<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225034819 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE articulos_blog ADD COLUMN resumen_clave CLOB DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__articulos_blog AS SELECT id, titulo, slug, extracto, contenido, imagen_portada, imagen_por_defecto, autor_nombre, meta_titulo, meta_descripcion, destacado, publicado, publicado_en, creado_en, actualizado_en, categoria_id, siembra_relacionada_id FROM articulos_blog');
        $this->addSql('DROP TABLE articulos_blog');
        $this->addSql('CREATE TABLE articulos_blog (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, titulo VARCHAR(200) NOT NULL, slug VARCHAR(220) NOT NULL, extracto CLOB NOT NULL, contenido CLOB NOT NULL, imagen_portada VARCHAR(255) DEFAULT NULL, imagen_por_defecto VARCHAR(255) DEFAULT NULL, autor_nombre VARCHAR(120) NOT NULL, meta_titulo VARCHAR(160) DEFAULT NULL, meta_descripcion VARCHAR(320) DEFAULT NULL, destacado BOOLEAN NOT NULL, publicado BOOLEAN NOT NULL, publicado_en DATETIME NOT NULL, creado_en DATETIME NOT NULL, actualizado_en DATETIME NOT NULL, categoria_id INTEGER DEFAULT NULL, siembra_relacionada_id INTEGER DEFAULT NULL, CONSTRAINT FK_BAEED55A3397707A FOREIGN KEY (categoria_id) REFERENCES categorias_blog (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_BAEED55AEDFD133A FOREIGN KEY (siembra_relacionada_id) REFERENCES siembras (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO articulos_blog (id, titulo, slug, extracto, contenido, imagen_portada, imagen_por_defecto, autor_nombre, meta_titulo, meta_descripcion, destacado, publicado, publicado_en, creado_en, actualizado_en, categoria_id, siembra_relacionada_id) SELECT id, titulo, slug, extracto, contenido, imagen_portada, imagen_por_defecto, autor_nombre, meta_titulo, meta_descripcion, destacado, publicado, publicado_en, creado_en, actualizado_en, categoria_id, siembra_relacionada_id FROM __temp__articulos_blog');
        $this->addSql('DROP TABLE __temp__articulos_blog');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BAEED55A989D9B62 ON articulos_blog (slug)');
        $this->addSql('CREATE INDEX IDX_BAEED55A3397707A ON articulos_blog (categoria_id)');
        $this->addSql('CREATE INDEX IDX_BAEED55AEDFD133A ON articulos_blog (siembra_relacionada_id)');
    }
}
