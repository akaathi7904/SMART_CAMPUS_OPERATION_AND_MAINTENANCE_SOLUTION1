# Smart Campus O&M Portal

PHP/MySQL ticketing and blueprint management app that now supports:

- Local XAMPP with default fallback settings
- `.env`-based database configuration
- TiDB/MySQL imports through `import_db.js`
- Render deployment through Docker

## 1. Local XAMPP

If you do nothing, the app still falls back to this local setup:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=forge_db
DB_USER=root
DB_PASS=
DB_CREATE_DATABASE=true
DB_SSL_MODE=disable
```

Steps:

1. Copy `.env.example` to `.env` only if you want custom settings.
2. Put the project in `C:/xampp/htdocs/`.
3. Open `http://localhost/web%201/setup.php`.
4. Login with `admin@gmail.com / admin123`.

## 2. TiDB / Remote MySQL

Set your `.env` or Render environment variables with your TiDB connection values:

```env
DB_HOST=your-tidb-host
DB_PORT=4000
DB_NAME=forge_db
DB_USER=your_user
DB_PASS=your_password
DB_CREATE_DATABASE=false
DB_SSL_MODE=require
DB_SSL_VERIFY_SERVER_CERT=true
DB_SSL_CA=/etc/ssl/certs/ca-certificates.crt
```

You can also use a single URL:

```env
DATABASE_URL=mysql://user:password@host:4000/forge_db
```

To import the SQL dump:

```bash
npm install
npm run import:db
```

Or choose a different dump file:

```bash
node import_db.js ./forge_db.sql
```

## 3. Render Deployment

This repo includes:

- `Dockerfile`
- `render.yaml`
- `docker/render-entrypoint.sh`

Deploy flow:

1. Push this repo to GitHub.
2. Create a new Render web service from the repo.
3. Render will detect `render.yaml`.
4. Set the required DB environment variables in Render.
5. After deploy, open `/setup.php` once if the schema is not imported yet.

Recommended Render env values for TiDB:

```env
DB_HOST=...
DB_PORT=4000
DB_NAME=forge_db
DB_USER=...
DB_PASS=...
DB_CREATE_DATABASE=false
DB_SSL_MODE=require
DB_SSL_VERIFY_SERVER_CERT=true
DB_SSL_CA=/etc/ssl/certs/ca-certificates.crt
```

## 4. Files of Interest

- `config.php` - env-aware DB config and schema compatibility helpers
- `setup.php` - schema bootstrap for local or hosted MySQL/TiDB
- `import_db.js` - SQL import utility for TiDB/MySQL
- `render.yaml` - Render service definition
- `Dockerfile` - Render-compatible PHP/Apache image

## 5. Note on InfinityFree

For this project, Render is the better target. InfinityFree is a poor fit for TiDB-backed deployments because external MySQL access on free hosting is restricted and remote databases need the default MySQL port, while TiDB commonly uses port `4000`.
