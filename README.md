# Starter CMS — Symfony 7.4 LTS + EasyAdmin 5 + Tailwind v4

Plantilla base neutra y reutilizable lista para clonar y lanzar nuevos sitios web administrables en **Hostinger Premium Compartido** (o cualquier hosting PHP 8.2+ / MySQL).

## Qué incluye esta rama (`starter-cms`)

* **Tema visual neutro personalizable:** cambia 6 tokens de color en `assets/styles/app.css` y sube tus logos/favicons desde `/admin`.
* **Identidad y Redes administrables:** logos del header y footer, altura configurable, favicons público y admin, redes sociales y textos legales.
* **Menú y Footer administrables:** enlaces del header y 2 columnas del footer con orden y visibilidad configurables.
* **Bloques de contenido editables y trasladables entre páginas:** 5 diseños (*Hero*, *Pilares/Tarjetas*, *Banner CTA*, *Texto + Imagen*, *Texto Editorial*).
* **Blog completo (`/blog`):** categorías, búsqueda, tiempo de lectura, editor enriquecido y botones para compartir.
* **Galería de fotos WebP + Lightbox (`/galeria`):** álbumes y compresión/conversión automática a WebP con PHP GD.
* **Roles RBAC + botón Limpiar Caché:** `ROLE_ADMIN` (control total + botón limpiar caché junto al nombre de usuario), `ROLE_EDITOR` (blog, galería y bloques, sin acceso a caché ni usuarios) y `ROLE_COLABORADOR` (galería).
* **SEO y GEO (IA) completos:** `/sitemap.xml` dinámico, `/robots.txt` con directivas para crawlers de IA, `/llms.txt` dinámico, `<link rel="canonical">`, Open Graph, Twitter Cards, JSON-LD `@graph` (`Organization`, `WebSite`, `BlogPosting`, `ImageGallery`, `FAQPage`, `BreadcrumbList`), puntos clave GEO en artículos y campos `metaTitulo` / `metaDescripcion`.
* **CI/CD hacia Hostinger:** workflow listo en `.github/workflows/deploy-hostinger.yml` y guía en `docs/DESPLIEGUE_HOSTINGER.md`.

## Cómo crear un nuevo proyecto desde esta rama

```powershell
# 1. Clonar únicamente la rama plantilla
git clone --branch starter-cms --single-branch URL_DE_TU_REPO nuevo-proyecto
cd nuevo-proyecto

# 2. Desconectar del repositorio original e iniciar historial limpio
Remove-Item -Recurse -Force .git
git init -b main

# 3. Instalar dependencias y preparar entorno
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:inicializar-sitio
php bin/console app:crear-admin admin@tudominio.com "TuClaveSegura2026!" "Administrador"
php bin/console tailwind:build

# 4. Levantar servidor local
symfony server:start
```
