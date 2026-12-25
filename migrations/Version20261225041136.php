<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225041136 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE paginas (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, titulo VARCHAR(160) NOT NULL, slug VARCHAR(140) NOT NULL, subtitulo CLOB DEFAULT NULL, contenido CLOB DEFAULT NULL, meta_titulo VARCHAR(160) DEFAULT NULL, meta_descripcion VARCHAR(320) DEFAULT NULL, mostrar_cabecera BOOLEAN NOT NULL, publicada BOOLEAN NOT NULL, creada_en DATETIME NOT NULL, actualizada_en DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_28335C34989D9B62 ON paginas (slug)');
        $this->addSql('CREATE TEMPORARY TABLE __temp__bloques_contenido AS SELECT id, codigo, pagina, tipo, estilo_fondo, orden, etiqueta, titulo, subtitulo, contenido, imagen, imagen_por_defecto, imagen_nota_titulo, imagen_nota_texto, boton_principal_texto, boton_principal_url, boton_secundario_texto, boton_secundario_url, items, activo, actualizado_en FROM bloques_contenido');
        $this->addSql('DROP TABLE bloques_contenido');
        $this->addSql('CREATE TABLE bloques_contenido (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, codigo VARCHAR(80) DEFAULT NULL, pagina VARCHAR(40) NOT NULL, tipo VARCHAR(40) NOT NULL, estilo_fondo VARCHAR(30) NOT NULL, orden INTEGER NOT NULL, etiqueta VARCHAR(120) DEFAULT NULL, titulo VARCHAR(200) NOT NULL, subtitulo CLOB DEFAULT NULL, contenido CLOB DEFAULT NULL, imagen VARCHAR(255) DEFAULT NULL, imagen_por_defecto VARCHAR(255) DEFAULT NULL, imagen_nota_titulo VARCHAR(120) DEFAULT NULL, imagen_nota_texto CLOB DEFAULT NULL, boton_principal_texto VARCHAR(80) DEFAULT NULL, boton_principal_url VARCHAR(255) DEFAULT NULL, boton_secundario_texto VARCHAR(80) DEFAULT NULL, boton_secundario_url VARCHAR(255) DEFAULT NULL, items CLOB DEFAULT NULL, activo BOOLEAN NOT NULL, actualizado_en DATETIME NOT NULL, pagina_personalizada_id INTEGER DEFAULT NULL, CONSTRAINT FK_9FD8AC1FCB456512 FOREIGN KEY (pagina_personalizada_id) REFERENCES paginas (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO bloques_contenido (id, codigo, pagina, tipo, estilo_fondo, orden, etiqueta, titulo, subtitulo, contenido, imagen, imagen_por_defecto, imagen_nota_titulo, imagen_nota_texto, boton_principal_texto, boton_principal_url, boton_secundario_texto, boton_secundario_url, items, activo, actualizado_en) SELECT id, codigo, pagina, tipo, estilo_fondo, orden, etiqueta, titulo, subtitulo, contenido, imagen, imagen_por_defecto, imagen_nota_titulo, imagen_nota_texto, boton_principal_texto, boton_principal_url, boton_secundario_texto, boton_secundario_url, items, activo, actualizado_en FROM __temp__bloques_contenido');
        $this->addSql('DROP TABLE __temp__bloques_contenido');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_9FD8AC1F20332D99 ON bloques_contenido (codigo)');
        $this->addSql('CREATE INDEX IDX_9FD8AC1FCB456512 ON bloques_contenido (pagina_personalizada_id)');
        $this->addSql('CREATE TEMPORARY TABLE __temp__elementos_menu AS SELECT id, etiqueta, ubicacion, ruta_interna, url_externa, abrir_nueva_pestana, orden, activo FROM elementos_menu');
        $this->addSql('DROP TABLE elementos_menu');
        $this->addSql('CREATE TABLE elementos_menu (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, etiqueta VARCHAR(80) NOT NULL, ubicacion VARCHAR(30) NOT NULL, ruta_interna VARCHAR(80) DEFAULT NULL, url_externa VARCHAR(255) DEFAULT NULL, abrir_nueva_pestana BOOLEAN NOT NULL, orden INTEGER NOT NULL, activo BOOLEAN NOT NULL, pagina_personalizada_id INTEGER DEFAULT NULL, CONSTRAINT FK_FB02CF9FCB456512 FOREIGN KEY (pagina_personalizada_id) REFERENCES paginas (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO elementos_menu (id, etiqueta, ubicacion, ruta_interna, url_externa, abrir_nueva_pestana, orden, activo) SELECT id, etiqueta, ubicacion, ruta_interna, url_externa, abrir_nueva_pestana, orden, activo FROM __temp__elementos_menu');
        $this->addSql('DROP TABLE __temp__elementos_menu');
        $this->addSql('CREATE INDEX IDX_FB02CF9FCB456512 ON elementos_menu (pagina_personalizada_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE paginas');
        $this->addSql('CREATE TEMPORARY TABLE __temp__bloques_contenido AS SELECT id, codigo, pagina, tipo, estilo_fondo, orden, etiqueta, titulo, subtitulo, contenido, imagen, imagen_por_defecto, imagen_nota_titulo, imagen_nota_texto, boton_principal_texto, boton_principal_url, boton_secundario_texto, boton_secundario_url, items, activo, actualizado_en FROM bloques_contenido');
        $this->addSql('DROP TABLE bloques_contenido');
        $this->addSql('CREATE TABLE bloques_contenido (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, codigo VARCHAR(80) DEFAULT NULL, pagina VARCHAR(40) NOT NULL, tipo VARCHAR(40) NOT NULL, estilo_fondo VARCHAR(30) NOT NULL, orden INTEGER NOT NULL, etiqueta VARCHAR(120) DEFAULT NULL, titulo VARCHAR(200) NOT NULL, subtitulo CLOB DEFAULT NULL, contenido CLOB DEFAULT NULL, imagen VARCHAR(255) DEFAULT NULL, imagen_por_defecto VARCHAR(255) DEFAULT NULL, imagen_nota_titulo VARCHAR(120) DEFAULT NULL, imagen_nota_texto CLOB DEFAULT NULL, boton_principal_texto VARCHAR(80) DEFAULT NULL, boton_principal_url VARCHAR(255) DEFAULT NULL, boton_secundario_texto VARCHAR(80) DEFAULT NULL, boton_secundario_url VARCHAR(255) DEFAULT NULL, items CLOB DEFAULT NULL, activo BOOLEAN NOT NULL, actualizado_en DATETIME NOT NULL)');
        $this->addSql('INSERT INTO bloques_contenido (id, codigo, pagina, tipo, estilo_fondo, orden, etiqueta, titulo, subtitulo, contenido, imagen, imagen_por_defecto, imagen_nota_titulo, imagen_nota_texto, boton_principal_texto, boton_principal_url, boton_secundario_texto, boton_secundario_url, items, activo, actualizado_en) SELECT id, codigo, pagina, tipo, estilo_fondo, orden, etiqueta, titulo, subtitulo, contenido, imagen, imagen_por_defecto, imagen_nota_titulo, imagen_nota_texto, boton_principal_texto, boton_principal_url, boton_secundario_texto, boton_secundario_url, items, activo, actualizado_en FROM __temp__bloques_contenido');
        $this->addSql('DROP TABLE __temp__bloques_contenido');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_9FD8AC1F20332D99 ON bloques_contenido (codigo)');
        $this->addSql('CREATE TEMPORARY TABLE __temp__elementos_menu AS SELECT id, etiqueta, ubicacion, ruta_interna, url_externa, abrir_nueva_pestana, orden, activo FROM elementos_menu');
        $this->addSql('DROP TABLE elementos_menu');
        $this->addSql('CREATE TABLE elementos_menu (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, etiqueta VARCHAR(80) NOT NULL, ubicacion VARCHAR(30) NOT NULL, ruta_interna VARCHAR(80) DEFAULT NULL, url_externa VARCHAR(255) DEFAULT NULL, abrir_nueva_pestana BOOLEAN NOT NULL, orden INTEGER NOT NULL, activo BOOLEAN NOT NULL)');
        $this->addSql('INSERT INTO elementos_menu (id, etiqueta, ubicacion, ruta_interna, url_externa, abrir_nueva_pestana, orden, activo) SELECT id, etiqueta, ubicacion, ruta_interna, url_externa, abrir_nueva_pestana, orden, activo FROM __temp__elementos_menu');
        $this->addSql('DROP TABLE __temp__elementos_menu');
    }
}
