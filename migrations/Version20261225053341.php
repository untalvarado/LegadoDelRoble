<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225053341 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE configuracion_sitio ADD COLUMN correo_notificaciones VARCHAR(160) DEFAULT NULL');
        $this->addSql('ALTER TABLE configuracion_sitio ADD COLUMN correo_remitente VARCHAR(160) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__configuracion_sitio AS SELECT id, nombre_sitio, lema, descripcion_seo, logo_header, altura_logo_header, logo_footer, altura_logo_footer, favicon, favicon_admin, descripcion_footer, titulo_columna_footer1, titulo_columna_footer2, texto_copyright, texto_pie_derecho, mostrar_boton_header, texto_boton_header, url_boton_header, url_facebook, url_instagram, url_youtube, url_patreon, url_redbubble, nequi_numero, nequi_titular, nequi_qr_imagen, breb_llave, daviplata_numero, whatsapp_pedidos, actualizado_en FROM configuracion_sitio');
        $this->addSql('DROP TABLE configuracion_sitio');
        $this->addSql('CREATE TABLE configuracion_sitio (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nombre_sitio VARCHAR(120) NOT NULL, lema VARCHAR(160) NOT NULL, descripcion_seo CLOB NOT NULL, logo_header VARCHAR(255) DEFAULT NULL, altura_logo_header INTEGER NOT NULL, logo_footer VARCHAR(255) DEFAULT NULL, altura_logo_footer INTEGER NOT NULL, favicon VARCHAR(255) DEFAULT NULL, favicon_admin VARCHAR(255) DEFAULT NULL, descripcion_footer CLOB NOT NULL, titulo_columna_footer1 VARCHAR(80) NOT NULL, titulo_columna_footer2 VARCHAR(80) NOT NULL, texto_copyright VARCHAR(180) NOT NULL, texto_pie_derecho VARCHAR(180) NOT NULL, mostrar_boton_header BOOLEAN NOT NULL, texto_boton_header VARCHAR(60) NOT NULL, url_boton_header VARCHAR(255) NOT NULL, url_facebook VARCHAR(255) DEFAULT NULL, url_instagram VARCHAR(255) DEFAULT NULL, url_youtube VARCHAR(255) DEFAULT NULL, url_patreon VARCHAR(255) DEFAULT NULL, url_redbubble VARCHAR(255) DEFAULT NULL, nequi_numero VARCHAR(40) DEFAULT NULL, nequi_titular VARCHAR(120) DEFAULT NULL, nequi_qr_imagen VARCHAR(255) DEFAULT NULL, breb_llave VARCHAR(120) DEFAULT NULL, daviplata_numero VARCHAR(40) DEFAULT NULL, whatsapp_pedidos VARCHAR(30) DEFAULT NULL, actualizado_en DATETIME NOT NULL)');
        $this->addSql('INSERT INTO configuracion_sitio (id, nombre_sitio, lema, descripcion_seo, logo_header, altura_logo_header, logo_footer, altura_logo_footer, favicon, favicon_admin, descripcion_footer, titulo_columna_footer1, titulo_columna_footer2, texto_copyright, texto_pie_derecho, mostrar_boton_header, texto_boton_header, url_boton_header, url_facebook, url_instagram, url_youtube, url_patreon, url_redbubble, nequi_numero, nequi_titular, nequi_qr_imagen, breb_llave, daviplata_numero, whatsapp_pedidos, actualizado_en) SELECT id, nombre_sitio, lema, descripcion_seo, logo_header, altura_logo_header, logo_footer, altura_logo_footer, favicon, favicon_admin, descripcion_footer, titulo_columna_footer1, titulo_columna_footer2, texto_copyright, texto_pie_derecho, mostrar_boton_header, texto_boton_header, url_boton_header, url_facebook, url_instagram, url_youtube, url_patreon, url_redbubble, nequi_numero, nequi_titular, nequi_qr_imagen, breb_llave, daviplata_numero, whatsapp_pedidos, actualizado_en FROM __temp__configuracion_sitio');
        $this->addSql('DROP TABLE __temp__configuracion_sitio');
    }
}
