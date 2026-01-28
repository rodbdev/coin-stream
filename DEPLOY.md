Deployment checklist for DigitalOcean (minimal & recommended steps)

1. Platform choices
- Managed App Platform: easiest, build + deploy from GitHub.
- Droplet + systemd/supervisor: more control (recommended for workers and Redis Managed).
- Use DigitalOcean Managed Redis for production (recommended for reliability).

2. Required environment variables
- Copy `.env.example` -> `.env` and set:
  - `APP_KEY`, `APP_URL`, DB_* values
  - `QUEUE_CONNECTION=redis`
  - `REDIS_*` for managed Redis
  - `BROADCAST_CONNECTION=reverb`
  - `REVERB_*` and `VITE_REVERB_*` (Reverb credentials)

3. Build / Deploy steps (Droplet)
- Pull code from GitHub
- Install PHP, composer, node, npm
- `composer install --no-dev --optimize-autoloader`
- `npm ci && npm run build`
- `php artisan migrate --force`
- `php artisan config:cache && php artisan route:cache` (optional)

4. Run queue workers
- Use Supervisor or systemd to run:
  - `php artisan queue:work redis --queue=bitcoin --sleep=3 --tries=3 --timeout=90`
- See `deploy/supervisor-queue.conf` for example Supervisor config.

5. Broadcasting / WebSockets
- This project uses Laravel Reverb (server) and Laravel Echo client.
- Provide `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_APP_ID`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME` in `.env`.
- Ensure Vite env variables are set for the frontend (`VITE_REVERB_*`).
- Rebuild frontend after env changes: `npm run build`.

6. DNS / HTTPS
- Configure domain and HTTPS (Let's Encrypt) for `APP_URL`.
- If using secure websockets (`wss`), ensure `REVERB_SCHEME=https` and ports are open.

7. GitHub
- Push code to GitHub and protect `main` branch.
- Add CI (optional) to run tests and build artifacts.

8. Extras
- Monitor logs and failed jobs (`php artisan queue:failed`)
- Set up process monitoring (Prometheus/Log aggregation)
 
**Production Service Examples**

Below are production-ready steps to run this app on a Droplet (Ubuntu 22.04) using self-hosted Reverb and managed Redis.

**Build & Deploy Steps (recap)**
1. Pull latest code from GitHub
2. `composer install --no-dev --optimize-autoloader`
3. Copy `.env` and set production env vars (DB, REDIS, REVERB_*, VITE_REVERB_*)
4. `php artisan migrate --force`
5. `npm ci && npm run build`
6. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
7. Ensure queue workers and the Reverb server are supervised (systemd or Supervisor)

**Process supervision (examples)**
- Use systemd units to run `php artisan reverb:start` and `php artisan queue:work` (recommended). Create units in `/etc/systemd/system/` and enable them.
- Alternatively use Supervisor and create configs under `/etc/supervisor/conf.d/`.

**Nginx & TLS**
- Use Nginx as a reverse proxy for HTTP and WebSocket traffic. Terminate TLS at Nginx and proxy WebSocket upgrades to the Reverb port (6001).

**Firewall**
- Open ports `80` and `443` only. Do not expose Reverb port directly to the public — proxy through Nginx.

If you want, I can produce ready-to-use `systemd` and `nginx` snippets tailored to your domain and CI pipeline (or a `deploy.sh` script). Let me know which target (Droplet or App Platform) you prefer.
