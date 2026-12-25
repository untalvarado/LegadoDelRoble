<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261224193459 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE bloques_contenido (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, codigo VARCHAR(80) DEFAULT NULL, pagina VARCHAR(40) NOT NULL, tipo VARCHAR(40) NOT NULL, estilo_fondo VARCHAR(30) NOT NULL, orden INTEGER NOT NULL, etiqueta VARCHAR(120) DEFAULT NULL, titulo VARCHAR(200) NOT NULL, subtitulo CLOB DEFAULT NULL, contenido CLOB DEFAULT NULL, imagen VARCHAR(255) DEFAULT NULL, imagen_por_defecto VARCHAR(255) DEFAULT NULL, imagen_nota_titulo VARCHAR(120) DEFAULT NULL, imagen_nota_texto CLOB DEFAULT NULL, boton_principal_texto VARCHAR(80) DEFAULT NULL, boton_principal_url VARCHAR(255) DEFAULT NULL, boton_secundario_texto VARCHAR(80) DEFAULT NULL, boton_secundario_url VARCHAR(255) DEFAULT NULL, items CLOB DEFAULT NULL, activo BOOLEAN NOT NULL, actualizado_en DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_9FD8AC1F20332D99 ON bloques_contenido (codigo)');
        $this->addSql('CREATE TABLE configuracion_sitio (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nombre_sitio VARCHAR(120) NOT NULL, lema VARCHAR(160) NOT NULL, descripcion_seo CLOB NOT NULL, logo_header VARCHAR(255) DEFAULT NULL, altura_logo_header INTEGER NOT NULL, logo_footer VARCHAR(255) DEFAULT NULL, altura_logo_footer INTEGER NOT NULL, favicon VARCHAR(255) DEFAULT NULL, favicon_admin VARCHAR(255) DEFAULT NULL, descripcion_footer CLOB NOT NULL, titulo_columna_footer1 VARCHAR(80) NOT NULL, titulo_columna_footer2 VARCHAR(80) NOT NULL, texto_copyright VARCHAR(180) NOT NULL, texto_pie_derecho VARCHAR(180) NOT NULL, mostrar_boton_header BOOLEAN NOT NULL, texto_boton_header VARCHAR(60) NOT NULL, url_boton_header VARCHAR(255) NOT NULL, actualizado_en DATETIME NOT NULL)');
        $this->addSql('CREATE TABLE elementos_menu (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, etiqueta VARCHAR(80) NOT NULL, ubicacion VARCHAR(30) NOT NULL, ruta_interna VARCHAR(80) DEFAULT NULL, url_externa VARCHAR(255) DEFAULT NULL, abrir_nueva_pestana BOOLEAN NOT NULL, orden INTEGER NOT NULL, activo BOOLEAN NOT NULL)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE bloques_contenido');
        $this->addSql('DROP TABLE configuracion_sitio');
        $this->addSql('DROP TABLE elementos_menu');
    }
}
