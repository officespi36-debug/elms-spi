# E-LMS Application Deployment on Render.com

## Quick Start Summary

1. **Connect GitHub repo** to Render
2. **Create `render.yaml`** (below) in repo root
3. **Set environment variables** in Render dashboard (secrets for OAuth/API keys)
4. **Add PostgreSQL database** addon
5. **Deploy** - Render auto-builds on push
6. **Configure OAuth redirect URIs** in Google/GitHub/Clerk

## Architecture Overview

This is a Laravel 13.x + Inertia.js + Vue 3 SPA with:
- Traditional login + Email/Phone OTP + Google/GitHub/Telegram/Clerk OAuth
- Cloudflare Turnstile CAPTCHA protection
- Session-based authentication
- PostgreSQL database (required for production)
- Vite-built frontend assets

## Option 1: Use Render's Built-in PHP Service (Recommended)

### 1. Create `render.yaml` in repo root

```yaml
# render.yaml
 services:
   - type: web
     name: elms
     env: php
     plan: free  # Change to "standard" for always-on availability
     buildCommand: |
       composer install --no-dev --optimize-autoloader --ignore-platform-reqs
       npm install
       npm run build
     startCommand: php-fpm -D && exec nginx -g "daemon off;"
    envVars:
      # Core Laravel Config
      - key: APP_NAME
        value: "ELMS"
      - key: APP_ENV
        value: "production"
      - key: APP_DEBUG
        value: "false"
      - key: APP_KEY
        fromSecret: "APP_KEY"
      - key: APP_URL
        value: "https://elms.YOUR_RENDER_URL.com"

      # Database (PostgreSQL recommended)
      - key: DB_CONNECTION
        value: "pgsql"
      - key: DB_HOST
        fromService: elms-db
      - key: DB_PORT
        value: "5432"
      - key: DB_DATABASE
        fromService: elms-db
      - key: DB_USERNAME
        fromService: elms-db
      - key: DB_PASSWORD
        fromService: elms-db

      # Session & Cache
      - key: SESSION_DRIVER
        value: "database"
      - key: CACHE_DRIVER
        value: "database"
      - key: QUEUE_CONNECTION
        value: "database"

      # OAuth Configuration
      - key: GOOGLE_CLIENT_ID
        fromSecret: "GOOGLE_CLIENT_ID"
      - key: GOOGLE_CLIENT_SECRET
        fromSecret: "GOOGLE_CLIENT_SECRET"
      - key: GOOGLE_REDIRECT_URI
        value: "https://elms.YOUR_RENDER_URL.com/auth/google/callback"

      - key: GITHUB_CLIENT_ID
        fromSecret: "GITHUB_CLIENT_ID"
      - key: GITHUB_CLIENT_SECRET
        fromSecret: "GITHUB_CLIENT_SECRET"
      - key: GITHUB_REDIRECT_URI
        value: "https://elms.YOUR_RENDER_URL.com/auth/github/callback"

      - key: CLERK_PUBLISHABLE_KEY
        fromSecret: "CLERK_PUBLISHABLE_KEY"
      - key: CLERK_SECRET_KEY
        fromSecret: "CLERK_SECRET_KEY"

      # Telegram
      - key: TELEGRAM_BOT_TOKEN
        fromSecret: "TELEGRAM_BOT_TOKEN"
      - key: TELEGRAM_ADMIN_CHAT_ID
        fromSecret: "TELEGRAM_ADMIN_CHAT_ID"
      - key: TELEGRAM_WEBHOOK_URL
        value: "https://elms.YOUR_RENDER_URL.com/api/telegram/webhook"

      # Turnstile CAPTCHA
      - key: VITE_TURNSTILE_SITE_KEY
        fromSecret: "TURNSTILE_SITE_KEY"
      - key: TURNSTILE_SECRET_KEY
        fromSecret: "TURNSTILE_SECRET_KEY"

      # Email OTP (Resend)
      - key: RESEND_API_KEY
        fromSecret: "RESEND_API_KEY"

      # External APIs
      - key: GEMINI_API_KEY
        fromSecret: "GEMINI_API_KEY"
      - key: OPENAI_API_KEY
        fromSecret: "OPENAI_API_KEY"

      # R2 Storage (optional)
      - key: R2_ACCESS_KEY_ID
        fromSecret: "R2_ACCESS_KEY_ID"
      - key: R2_SECRET_ACCESS_KEY
        fromSecret: "R2_SECRET_ACCESS_KEY"
      - key: R2_BUCKET
        value: "elms-storage"
      - key: R2_ENDPOINT
        value: "https://4ccfd6c76197a9a2bdd0a19d74f66875.r2.cloudflarestorage.com"

  # Database addon
  - type: database
    name: elms-db
    engine: postgres
    plan: free
    databaseName: elms
    user: elms_user
    region: oregon

  # Redis (optional, for better queue processing)
  - type: redis
    name: elms-redis
    plan: free
    ipAllowList:
      - source: "elms"
      - source: "0.0.0.0/0"
```

### 2. Set Environment Variables in Render Dashboard

Navigate to **Dashboard → Your Service → Environment Variables** and add:

| Key | Value | Source |
|-----|-------|--------|
| APP_KEY | Generate via `php artisan key:generate` | Secret |
| GOOGLE_CLIENT_ID | From Google Cloud Console | Secret |
| GOOGLE_CLIENT_SECRET | From Google Cloud Console | Secret |
| GITHUB_CLIENT_ID | From GitHub Developer Settings | Secret |
| GITHUB_CLIENT_SECRET | From GitHub Developer Settings | Secret |
| CLERK_PUBLISHABLE_KEY | From Clerk Dashboard | Secret |
| CLERK_SECRET_KEY | From Clerk Dashboard | Secret |
| TELEGRAM_BOT_TOKEN | From @BotFather | Secret |
| TELEGRAM_ADMIN_CHAT_ID | Your Telegram chat ID | Secret |
| TURNSTILE_SITE_KEY | From Cloudflare Turnstile | Secret |
| TURNSTILE_SECRET_KEY | From Cloudflare Turnstile | Secret |
| RESEND_API_KEY | From Resend | Secret |
| GEMINI_API_KEY | From Google AI Studio | Secret |
| OPENAI_API_KEY | From OpenAI | Secret |
| R2_ACCESS_KEY_ID | From Cloudflare R2 | Secret |
| R2_SECRET_ACCESS_KEY | From Cloudflare R2 | Secret |

### 3. Configure OAuth Redirect URIs

**Critical:** These must match exactly:
- **Google:** `https://elms.YOUR_RENDER_URL.com/auth/google/callback`
- **GitHub:** `https://elms.YOUR_RENDER_URL.com/auth/github/callback`
- **Clerk:** Add your Render URL in Clerk's redirect URIs

Set these in:
- Google Cloud Console → OAuth 2.0 Client → Authorized redirect URIs
- GitHub Developer Settings → OAuth Apps → Authorization callback URL
- Clerk Dashboard → Redirect URLs

### 4. Database Migration Setup

Update `.env` for PostgreSQL:
```bash
# In your local .env (for testing)
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=elms
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

Run migrations:
```bash
php artisan migrate --force
```

### 5. Deploy Process

```bash
# Push to GitHub (Render auto-deploys)
git push origin main
```

Render will:
- Build Docker image
- Run composer install
- Build Vite assets
- Start PHP-FPM + Nginx
- Execute migrations automatically

## Option 2: Custom Docker Image (More Control)

If you prefer full control, Render can build from your existing Dockerfile:

1. **Keep your current Dockerfile** (already optimized for production)
2. **Add `render.yaml`** as above
3. **Set `APP_URL`** to your Render URL in env vars
4. **Connect GitHub repo** → Render will build from Dockerfile

## Critical Post-Deploy Checklist

After first deploy, verify:

- [ ] **Health Check:** `https://your-url.com/health` returns JSON
- [ ] **Login Page:** `https://your-url.com/login` loads correctly
- [ ] **Google OAuth:** Redirects and callback work
- [ ] **GitHub OAuth:** Redirects and callback work
- [ ] **Telegram OAuth:** Bot login and callback work
- [ ] **Email OTP:** Send and verify flows work
- [ ] **CAPTCHA:** Turnstile verification works on backend
- [ ] **Session Persistence:** Login stays across page reloads
- [ ] **Database:** Data persists after redeploy (PostgreSQL)

## Render Free Plan vs Paid Plan

| Feature | Free Plan | Standard/Paid Plan |
|---------|-----------|-------------------|
| Always-on | ❌ Sleeps after 15 min | ✅ Always running |
| Resources | 512MB RAM, 1 vCPU | 1-2GB RAM, 2-4 vCPU |
| Database | PostgreSQL only | PostgreSQL/MySQL |
| Background Workers | ❌ | ✅ (for queue processing) |
| Custom Domain | ❌ | ✅ |
| SSL Certificate | ✅ (auto) | ✅ (auto) |

## Common Issues & Solutions

### Issue: OAuth Callback Never Returns
- **Cause:** Redirect URI mismatch
- **Fix:** Verify exact URL matches in provider dashboards

### Issue: Session Lost on Page Reload
- **Cause:** Session driver not set to `database`
- **Fix:** Ensure `SESSION_DRIVER=database` in env vars

### Issue: Database Connection Error
- **Cause:** Wrong DB credentials or missing PostgreSQL addon
- **Fix:** Check database service connection and env vars

### Issue: Assets Not Loading
- **Cause:** Vite build not completed or wrong APP_URL
- **Fix:** Run `npm run build` locally, verify `APP_URL` matches Render domain

## Production Recommendations

1. **Use Standard Plan** for production - avoid sleeping issues
2. **Set up custom domain** once verified on free plan
3. **Configure R2 storage** for file uploads (avatars, assignments)
4. **Set up Redis** if you need background job processing
5. **Monitor logs** in Render dashboard for errors
6. **Set up CI/CD** with GitHub Actions for automated testing before deploy

## Telegram Webhook Configuration

For Telegram OAuth to work:
1. Set `TELEGRAM_WEBHOOK_URL` to your Render domain
2. Configure webhook in @BotFather: `start -c <your-bot-token>`
3. Add webhook URL: `https://api.telegram.org/bot<token>/setWebhook?url=<your-render-url>/api/telegram/webhook`

## Final Notes

- Your existing `Dockerfile` is production-ready with Nginx, OPcache, and proper permissions
- Render's auto-deploy on GitHub push makes continuous deployment easy
- Test thoroughly on a **preview deploy** before promoting to production
- Remember to update `APP_URL` whenever you change domains

Happy deploying! 🚀

*For support, check Render docs or ask in the Discord community.*