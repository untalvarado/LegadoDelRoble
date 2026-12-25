<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225042816 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE pedidos (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, codigo_referencia VARCHAR(40) NOT NULL, cantidad INTEGER NOT NULL, precio_unitario_cop INTEGER NOT NULL, total_cop INTEGER NOT NULL, cliente_nombre VARCHAR(140) NOT NULL, cliente_email VARCHAR(160) NOT NULL, cliente_whatsapp VARCHAR(30) NOT NULL, ciudad_entrega VARCHAR(140) DEFAULT NULL, notas_cliente CLOB DEFAULT NULL, metodo_pago VARCHAR(30) NOT NULL, estado VARCHAR(30) NOT NULL, comprobante_imagen VARCHAR(255) DEFAULT NULL, creado_en DATETIME NOT NULL, actualizado_en DATETIME NOT NULL, producto_id INTEGER NOT NULL, CONSTRAINT FK_6716CCAA7645698E FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6716CCAA556A3A50 ON pedidos (codigo_referencia)');
        $this->addSql('CREATE INDEX IDX_6716CCAA7645698E ON pedidos (producto_id)');
        $this->addSql('CREATE TABLE productos (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nombre VARCHAR(160) NOT NULL, slug VARCHAR(180) NOT NULL, tipo VARCHAR(30) NOT NULL, precio_cop INTEGER DEFAULT NULL, descripcion_corta VARCHAR(255) NOT NULL, descripcion CLOB DEFAULT NULL, imagen VARCHAR(255) DEFAULT NULL, imagen_por_defecto VARCHAR(255) DEFAULT NULL, url_externa VARCHAR(300) DEFAULT NULL, cupos_disponibles INTEGER DEFAULT NULL, fecha_evento DATE DEFAULT NULL, destacado BOOLEAN NOT NULL, orden INTEGER NOT NULL, activo BOOLEAN NOT NULL, creado_en DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_767490E6989D9B62 ON productos (slug)');
        $this->addSql('CREATE TABLE solicitudes_empresas (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, empresa_nombre VARCHAR(160) NOT NULL, contacto_nombre VARCHAR(140) NOT NULL, contacto_email VARCHAR(160) NOT NULL, contacto_telefono VARCHAR(40) NOT NULL, tipo_interes VARCHAR(60) NOT NULL, cantidad_estimada_arboles INTEGER DEFAULT NULL, mensaje CLOB NOT NULL, estado VARCHAR(30) NOT NULL, creada_en DATETIME NOT NULL)');
        $this->addSql('ALTER TABLE configuracion_sitio ADD COLUMN url_redbubble VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE configuracion_sitio ADD COLUMN nequi_numero VARCHAR(40) DEFAULT NULL');
        $this->addSql('ALTER TABLE configuracion_sitio ADD COLUMN nequi_titular VARCHAR(120) DEFAULT NULL');
        $this->addSql('ALTER TABLE configuracion_sitio ADD COLUMN nequi_qr_imagen VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE configuracion_sitio ADD COLUMN breb_llave VARCHAR(120) DEFAULT NULL');
        $this->addSql('ALTER TABLE configuracion_sitio ADD COLUMN daviplata_numero VARCHAR(40) DEFAULT NULL');
        $this->addSql('ALTER TABLE configuracion_sitio ADD COLUMN whatsapp_pedidos VARCHAR(30) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE pedidos');
        $this->addSql('DROP TABLE productos');
        $this->addSql('DROP TABLE solicitudes_empresas');
        $this->addSql('CREATE TEMPORARY TABLE __temp__configuracion_sitio AS SELECT id, nombre_sitio, lema, descripcion_seo, logo_header, altura_logo_header, logo_footer, altura_logo_footer, favicon, favicon_admin, descripcion_footer, titulo_columna_footer1, titulo_columna_footer2, texto_copyright, texto_pie_derecho, mostrar_boton_header, texto_boton_header, url_boton_header, url_facebook, url_instagram, url_youtube, url_patreon, actualizado_en FROM configuracion_sitio');
        $this->addSql('DROP TABLE configuracion_sitio');
        $this->addSql('CREATE TABLE configuracion_sitio (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nombre_sitio VARCHAR(120) NOT NULL, lema VARCHAR(160) NOT NULL, descripcion_seo CLOB NOT NULL, logo_header VARCHAR(255) DEFAULT NULL, altura_logo_header INTEGER NOT NULL, logo_footer VARCHAR(255) DEFAULT NULL, altura_logo_footer INTEGER NOT NULL, favicon VARCHAR(255) DEFAULT NULL, favicon_admin VARCHAR(255) DEFAULT NULL, descripcion_footer CLOB NOT NULL, titulo_columna_footer1 VARCHAR(80) NOT NULL, titulo_columna_footer2 VARCHAR(80) NOT NULL, texto_copyright VARCHAR(180) NOT NULL, texto_pie_derecho VARCHAR(180) NOT NULL, mostrar_boton_header BOOLEAN NOT NULL, texto_boton_header VARCHAR(60) NOT NULL, url_boton_header VARCHAR(255) NOT NULL, url_facebook VARCHAR(255) DEFAULT NULL, url_instagram VARCHAR(255) DEFAULT NULL, url_youtube VARCHAR(255) DEFAULT NULL, url_patreon VARCHAR(255) DEFAULT NULL, actualizado_en DATETIME NOT NULL)');
        $this->addSql('INSERT INTO configuracion_sitio (id, nombre_sitio, lema, descripcion_seo, logo_header, altura_logo_header, logo_footer, altura_logo_footer, favicon, favicon_admin, descripcion_footer, titulo_columna_footer1, titulo_columna_footer2, texto_copyright, texto_pie_derecho, mostrar_boton_header, texto_boton_header, url_boton_header, url_facebook, url_instagram, url_youtube, url_patreon, actualizado_en) SELECT id, nombre_sitio, lema, descripcion_seo, logo_header, altura_logo_header, logo_footer, altura_logo_footer, favicon, favicon_admin, descripcion_footer, titulo_columna_footer1, titulo_columna_footer2, texto_copyright, texto_pie_derecho, mostrar_boton_header, texto_boton_header, url_boton_header, url_facebook, url_instagram, url_youtube, url_patreon, actualizado_en FROM __temp__configuracion_sitio');
        $this->addSql('DROP TABLE __temp__configuracion_sitio');
    }
}
