# Guía de Despliegue: GitHub → Hostinger Premium Compartido (Symfony 7)

El plan **Hostinger Premium Compartido** incluye **SSH (puerto 65002)**, **PHP 8.2+**, **MySQL** y **Git**. Usaremos **GitHub Actions** para compilar dependencias (`composer install --no-dev`), Tailwind CSS y AssetMapper antes de sincronizar con el servidor, dejando el código limpio y sin sobrecargar la memoria del hosting compartido.

---

## 1. Preparar Hostinger (una sola vez)

1. En el **hPanel de Hostinger**, activa **Avanzado → Acceso SSH** y anota:
   * **IP / Host SSH**
   * **Puerto** (normalmente `65002`)
   * **Usuario SSH** (ej. `u123456789`)
2. En **Bases de Datos → Gestión**, crea la base de datos MySQL y su usuario/contraseña.
3. En **Avanzado → Configuración de PHP**, selecciona **PHP 8.2** (o 8.3) y verifica activas las extensiones `pdo_mysql`, `intl`, `gd`, `mbstring`, `zip`.
4. Conéctate por SSH y crea la carpeta de la aplicación (fuera o al lado de `public_html`):
   ```bash
   ssh -p 65002 TU_USUARIO@TU_HOST
   mkdir -p ~/domains/ellegadodelroble.com/app
   ```
5. En esa carpeta `app/`, crea el archivo `.env.local` (este archivo **nunca** se sube a GitHub):
   ```dotenv
   APP_ENV=prod
   APP_DEBUG=0
   APP_SECRET=genera_una_clave_aleatoria_de_32_caracteres_aqui
   DATABASE_URL="mysql://USUARIO_BD:CLAVE_BD@127.0.0.1:3306/NOMBRE_BD?serverVersion=10.11.8-MariaDB&charset=utf8mb4"
   MAILER_DSN=smtp://correo@ellegadodelroble.com:CLAVE@smtp.hostinger.com:465
   DEFAULT_URI=https://ellegadodelroble.com
   ```
6. **Apuntar `public_html` hacia `app/public`** (recomendado en Hostinger Premium):
   * Opción A (symlink limpio, la más recomendada):
     ```bash
     cd ~/domains/ellegadodelroble.com
     mv public_html public_html_backup
     ln -s ~/domains/ellegadodelroble.com/app/public public_html
     ```
   * Opción B (si prefieres dejar el proyecto directamente dentro de `public_html`, crea un `.htaccess` en la raíz redirigiendo a `public/`).

---

## 2. Configurar Secretos en GitHub

En tu repositorio de GitHub ve a **Settings → Secrets and variables → Actions → New repository secret** y crea:

| Nombre del Secreto | Valor |
|---|---|
| `HOSTINGER_SSH_HOST` | IP o dominio SSH de Hostinger |
| `HOSTINGER_SSH_PORT` | `65002` |
| `HOSTINGER_SSH_USER` | Tu usuario SSH (ej. `u123456789`) |
| `HOSTINGER_SSH_PRIVATE_KEY` | Llave privada SSH (par cuya llave pública agregaste en hPanel → Acceso SSH) |
| `HOSTINGER_REMOTE_PATH` | `/home/u123456789/domains/ellegadodelroble.com/app/` |

---

## 3. Desplegar automáticamente

Cada vez que hagas push a la rama `main`:
```bash
git add .
git commit -m "Actualización del proyecto"
git push origin main
```
GitHub Actions ejecutará `.github/workflows/deploy-hostinger.yml`, compilará Tailwind/assets, sincronizará el código sin borrar `public/uploads/` ni `.env.local`, y correrá las migraciones de Doctrine en Hostinger.
