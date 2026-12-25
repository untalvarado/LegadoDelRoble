<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225041513 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE albumes_galeria (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, titulo VARCHAR(160) NOT NULL, slug VARCHAR(180) NOT NULL, descripcion CLOB DEFAULT NULL, meta_titulo VARCHAR(160) DEFAULT NULL, meta_descripcion VARCHAR(320) DEFAULT NULL, fecha_evento DATE DEFAULT NULL, imagen_portada VARCHAR(255) DEFAULT NULL, imagen_por_defecto VARCHAR(255) DEFAULT NULL, orden INTEGER NOT NULL, publicado BOOLEAN NOT NULL, creado_en DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B5A21E9F989D9B62 ON albumes_galeria (slug)');
        $this->addSql('CREATE TABLE articulos_blog (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, titulo VARCHAR(200) NOT NULL, slug VARCHAR(220) NOT NULL, extracto CLOB NOT NULL, contenido CLOB NOT NULL, imagen_portada VARCHAR(255) DEFAULT NULL, imagen_por_defecto VARCHAR(255) DEFAULT NULL, autor_nombre VARCHAR(120) NOT NULL, meta_titulo VARCHAR(160) DEFAULT NULL, meta_descripcion VARCHAR(320) DEFAULT NULL, resumen_clave CLOB DEFAULT NULL, destacado BOOLEAN NOT NULL, publicado BOOLEAN NOT NULL, publicado_en DATETIME NOT NULL, creado_en DATETIME NOT NULL, actualizado_en DATETIME NOT NULL, categoria_id INTEGER DEFAULT NULL, CONSTRAINT FK_BAEED55A3397707A FOREIGN KEY (categoria_id) REFERENCES categorias_blog (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BAEED55A989D9B62 ON articulos_blog (slug)');
        $this->addSql('CREATE INDEX IDX_BAEED55A3397707A ON articulos_blog (categoria_id)');
        $this->addSql('CREATE TABLE bloques_contenido (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, codigo VARCHAR(80) DEFAULT NULL, pagina VARCHAR(40) NOT NULL, tipo VARCHAR(40) NOT NULL, estilo_fondo VARCHAR(30) NOT NULL, orden INTEGER NOT NULL, etiqueta VARCHAR(120) DEFAULT NULL, titulo VARCHAR(200) NOT NULL, subtitulo CLOB DEFAULT NULL, contenido CLOB DEFAULT NULL, imagen VARCHAR(255) DEFAULT NULL, imagen_por_defecto VARCHAR(255) DEFAULT NULL, imagen_nota_titulo VARCHAR(120) DEFAULT NULL, imagen_nota_texto CLOB DEFAULT NULL, boton_principal_texto VARCHAR(80) DEFAULT NULL, boton_principal_url VARCHAR(255) DEFAULT NULL, boton_secundario_texto VARCHAR(80) DEFAULT NULL, boton_secundario_url VARCHAR(255) DEFAULT NULL, items CLOB DEFAULT NULL, activo BOOLEAN NOT NULL, actualizado_en DATETIME NOT NULL, pagina_personalizada_id INTEGER DEFAULT NULL, CONSTRAINT FK_9FD8AC1FCB456512 FOREIGN KEY (pagina_personalizada_id) REFERENCES paginas (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_9FD8AC1F20332D99 ON bloques_contenido (codigo)');
        $this->addSql('CREATE INDEX IDX_9FD8AC1FCB456512 ON bloques_contenido (pagina_personalizada_id)');
        $this->addSql('CREATE TABLE categorias_blog (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nombre VARCHAR(100) NOT NULL, slug VARCHAR(120) NOT NULL, descripcion VARCHAR(255) DEFAULT NULL, orden INTEGER NOT NULL, activa BOOLEAN NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_EC692DD6989D9B62 ON categorias_blog (slug)');
        $this->addSql('CREATE TABLE configuracion_sitio (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nombre_sitio VARCHAR(120) NOT NULL, lema VARCHAR(160) NOT NULL, descripcion_seo CLOB NOT NULL, logo_header VARCHAR(255) DEFAULT NULL, altura_logo_header INTEGER NOT NULL, logo_footer VARCHAR(255) DEFAULT NULL, altura_logo_footer INTEGER NOT NULL, favicon VARCHAR(255) DEFAULT NULL, favicon_admin VARCHAR(255) DEFAULT NULL, descripcion_footer CLOB NOT NULL, titulo_columna_footer1 VARCHAR(80) NOT NULL, titulo_columna_footer2 VARCHAR(80) NOT NULL, texto_copyright VARCHAR(180) NOT NULL, texto_pie_derecho VARCHAR(180) NOT NULL, mostrar_boton_header BOOLEAN NOT NULL, texto_boton_header VARCHAR(60) NOT NULL, url_boton_header VARCHAR(255) NOT NULL, url_facebook VARCHAR(255) DEFAULT NULL, url_instagram VARCHAR(255) DEFAULT NULL, url_youtube VARCHAR(255) DEFAULT NULL, url_patreon VARCHAR(255) DEFAULT NULL, actualizado_en DATETIME NOT NULL)');
        $this->addSql('CREATE TABLE elementos_menu (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, etiqueta VARCHAR(80) NOT NULL, ubicacion VARCHAR(30) NOT NULL, ruta_interna VARCHAR(80) DEFAULT NULL, url_externa VARCHAR(255) DEFAULT NULL, abrir_nueva_pestana BOOLEAN NOT NULL, orden INTEGER NOT NULL, activo BOOLEAN NOT NULL, pagina_personalizada_id INTEGER DEFAULT NULL, CONSTRAINT FK_FB02CF9FCB456512 FOREIGN KEY (pagina_personalizada_id) REFERENCES paginas (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_FB02CF9FCB456512 ON elementos_menu (pagina_personalizada_id)');
        $this->addSql('CREATE TABLE fotos_galeria (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, archivo VARCHAR(255) DEFAULT NULL, ruta_estatica VARCHAR(255) DEFAULT NULL, titulo VARCHAR(140) DEFAULT NULL, pie_de_foto VARCHAR(255) DEFAULT NULL, orden INTEGER NOT NULL, publicado BOOLEAN NOT NULL, creado_en DATETIME NOT NULL, album_id INTEGER NOT NULL, CONSTRAINT FK_D4E7DE791137ABCF FOREIGN KEY (album_id) REFERENCES albumes_galeria (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_D4E7DE791137ABCF ON fotos_galeria (album_id)');
        $this->addSql('CREATE TABLE paginas (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, titulo VARCHAR(160) NOT NULL, slug VARCHAR(140) NOT NULL, subtitulo CLOB DEFAULT NULL, contenido CLOB DEFAULT NULL, meta_titulo VARCHAR(160) DEFAULT NULL, meta_descripcion VARCHAR(320) DEFAULT NULL, mostrar_cabecera BOOLEAN NOT NULL, publicada BOOLEAN NOT NULL, creada_en DATETIME NOT NULL, actualizada_en DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_28335C34989D9B62 ON paginas (slug)');
        $this->addSql('CREATE TABLE usuarios (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, nombre VARCHAR(120) NOT NULL, roles CLOB NOT NULL, password VARCHAR(255) NOT NULL, activo BOOLEAN NOT NULL, creado_en DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_USUARIOS_EMAIL ON usuarios (email)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE albumes_galeria');
        $this->addSql('DROP TABLE articulos_blog');
        $this->addSql('DROP TABLE bloques_contenido');
        $this->addSql('DROP TABLE categorias_blog');
        $this->addSql('DROP TABLE configuracion_sitio');
        $this->addSql('DROP TABLE elementos_menu');
        $this->addSql('DROP TABLE fotos_galeria');
        $this->addSql('DROP TABLE paginas');
        $this->addSql('DROP TABLE usuarios');
    }
}
