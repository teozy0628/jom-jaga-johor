# Deployment Guide — Jom Jaga Johor (JJJ Apps)

This repository includes production Docker & Railway deployment support for the **Laravel 12 Web Portal + Admin System + Sanctum Mobile API (`Dockerfile`, `railway.json`, `docker-compose.yml`, `docker/entrypoint.sh`)**.

---

## Option A: Deploy to Railway.app (Recommended)

1. **Push your repository to GitHub** (do not commit `.env`).
2. **Create a Railway Project:**
   - Log in to [railway.app](https://railway.app) → **New Project** → **Deploy from GitHub repo**.
   - Railway automatically detects `Dockerfile` and `railway.json`.
3. **Add MySQL 8 Database:**
   - Click **+ New** → **Database** → **Add MySQL**.
4. **Add Persistent Volume for Uploaded Evidence Photos:**
   - Open your Laravel app service → **Volumes** → **Add Volume** → Mount Path: `/var/www/html/storage/app/public`.
5. **Configure Environment Variables (Variables tab):**
   ```env
   APP_NAME="Jom Jaga Johor"
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:YOUR_GENERATED_APP_KEY
   APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}

   DB_CONNECTION=mysql
   DB_HOST=${{MySQL.MYSQLHOST}}
   DB_PORT=${{MySQL.MYSQLPORT}}
   DB_DATABASE=${{MySQL.MYSQLDATABASE}}
   DB_USERNAME=${{MySQL.MYSQLUSER}}
   DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

   SESSION_DRIVER=database
   QUEUE_CONNECTION=database
   CACHE_STORE=database
   FILESYSTEM_DISK=local

   AI_TRIAGE_PROVIDER=auto
   GEMINI_API_KEY=
   OPENAI_API_KEY=
   AI_AUTO_ASSIGN_AUTHORITY=true
   AUTO_SEED_ON_EMPTY=true
   ```
6. **Generate Public Domain:**
   - Service **Settings** → **Networking** → **Generate Domain** (e.g. `https://jom-jaga-johor.up.railway.app`).
   - On first boot, `docker/entrypoint.sh` automatically runs `storage:link`, `migrate --force`, and seeds Johor districts/councils/attractions/demo users when the database is empty.

---

## Option B: Deploy to Any Docker VPS (Ubuntu / DigitalOcean / AWS / Vultr)

1. Copy the repository onto your server and set `.env` values (especially `APP_KEY` and `APP_URL`).
2. Start the production stack (Laravel Apache + MySQL 8.0 + persistent volumes):
   ```bash
   docker compose up -d --build
   ```
3. Point Nginx/Caddy reverse proxy with SSL (`certbot`) to port `8000`.

---

## Connect the Mobile App (`.apk`) to Your Hosted Server

1. Update `mobile-app/eas.json` under `build.preview.env`:
   ```json
   "EXPO_PUBLIC_API_URL": "https://your-hosted-domain.up.railway.app/api/v1"
   ```
2. Rebuild the downloadable Android APK:
   ```powershell
   cd mobile-app
   npx eas-cli build -p android --profile preview
   ```
   *(Existing installed APKs can also switch immediately without rebuilding via **Account → API Server Settings**).*
