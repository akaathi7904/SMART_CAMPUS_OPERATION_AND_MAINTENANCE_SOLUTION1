const fs = require('fs');
const path = require('path');
const mysql = require('mysql2/promise');

function loadDotEnv(filePath) {
  const values = {};
  if (!fs.existsSync(filePath)) {
    return values;
  }

  const content = fs.readFileSync(filePath, 'utf8');
  for (const rawLine of content.split(/\r?\n/)) {
    const line = rawLine.trim();
    if (!line || line.startsWith('#') || !line.includes('=')) {
      continue;
    }

    const separatorIndex = line.indexOf('=');
    const key = line.slice(0, separatorIndex).trim();
    let value = line.slice(separatorIndex + 1).trim();
    if (!key) {
      continue;
    }

    if (
      (value.startsWith('"') && value.endsWith('"')) ||
      (value.startsWith("'") && value.endsWith("'"))
    ) {
      value = value.slice(1, -1);
    }

    values[key] = value;
  }

  return values;
}

const envFileValues = loadDotEnv(path.join(__dirname, '.env'));

function envValue(...keys) {
  for (const key of keys) {
    const runtimeValue = process.env[key];
    if (runtimeValue !== undefined && runtimeValue !== '') {
      return runtimeValue;
    }

    if (envFileValues[key] !== undefined && envFileValues[key] !== '') {
      return envFileValues[key];
    }
  }

  return '';
}

function envBool(keys, defaultValue) {
  const raw = envValue(...keys);
  if (!raw) {
    return defaultValue;
  }

  const normalized = raw.trim().toLowerCase();
  if (['1', 'true', 'yes', 'on'].includes(normalized)) {
    return true;
  }
  if (['0', 'false', 'no', 'off'].includes(normalized)) {
    return false;
  }

  return defaultValue;
}

function parseDatabaseUrl(rawUrl) {
  if (!rawUrl) {
    return {};
  }

  try {
    const parsed = new URL(rawUrl);
    const config = {};

    if (parsed.hostname) {
      config.host = parsed.hostname;
    }
    if (parsed.port) {
      config.port = Number(parsed.port);
    }
    if (parsed.username) {
      config.user = decodeURIComponent(parsed.username);
    }
    if (parsed.password) {
      config.password = decodeURIComponent(parsed.password);
    }
    if (parsed.pathname && parsed.pathname !== '/') {
      config.database = parsed.pathname.replace(/^\//, '');
    }
    if (parsed.searchParams.has('sslmode')) {
      config.sslMode = parsed.searchParams.get('sslmode');
    }

    return config;
  } catch (error) {
    throw new Error(`Invalid DATABASE_URL: ${error.message}`);
  }
}

function resolveOptionalFile(filePath) {
  if (!filePath) {
    return '';
  }

  if (path.isAbsolute(filePath)) {
    return filePath;
  }

  return path.resolve(__dirname, filePath);
}

function buildConnectionConfig() {
  const urlConfig = parseDatabaseUrl(envValue('DATABASE_URL', 'MYSQL_URL', 'TIDB_URL'));

  const host = urlConfig.host || envValue('DB_HOST', 'TIDB_HOST') || '127.0.0.1';
  const port = Number(urlConfig.port || envValue('DB_PORT', 'TIDB_PORT') || 3306);
  const user = urlConfig.user || envValue('DB_USER', 'TIDB_USER') || 'root';
  const password = urlConfig.password || envValue('DB_PASS', 'TIDB_PASS') || '';
  const database = urlConfig.database || envValue('DB_NAME', 'TIDB_DATABASE') || 'forge_db';
  const sslMode = (envValue('DB_SSL_MODE', 'TIDB_SSL_MODE') || urlConfig.sslMode || '').trim().toLowerCase();
  const sslDisabled = envBool(['DB_SSL_DISABLED'], false);
  const sslCaPath = resolveOptionalFile(envValue('DB_SSL_CA', 'TIDB_SSL_CA'));
  const sslCertPath = resolveOptionalFile(envValue('DB_SSL_CERT'));
  const sslKeyPath = resolveOptionalFile(envValue('DB_SSL_KEY'));
  const verifyServerCert = envBool(['DB_SSL_VERIFY_SERVER_CERT', 'DB_SSL_REJECT_UNAUTHORIZED'], Boolean(sslCaPath));
  const isLocal = host === '127.0.0.1' || host === 'localhost';

  const requiresSsl =
    !sslDisabled &&
    (
      ['require', 'required', 'verify_ca', 'verify_identity', 'preferred'].includes(sslMode) ||
      Boolean(sslCaPath) ||
      Boolean(sslCertPath) ||
      Boolean(sslKeyPath) ||
      (!isLocal && port === 4000)
    );

  const connectionConfig = {
    host,
    port,
    user,
    password,
    database,
    multipleStatements: true
  };

  if (requiresSsl) {
    const ssl = {
      minVersion: 'TLSv1.2',
      rejectUnauthorized: verifyServerCert
    };

    if (sslCaPath) {
      ssl.ca = fs.readFileSync(sslCaPath, 'utf8');
    }
    if (sslCertPath) {
      ssl.cert = fs.readFileSync(sslCertPath, 'utf8');
    }
    if (sslKeyPath) {
      ssl.key = fs.readFileSync(sslKeyPath, 'utf8');
    }

    connectionConfig.ssl = ssl;
  }

  return connectionConfig;
}

async function main() {
  const sqlFile = process.argv[2]
    ? path.resolve(process.cwd(), process.argv[2])
    : path.join(__dirname, 'forge_db.sql');

  if (!fs.existsSync(sqlFile)) {
    throw new Error(`SQL file not found: ${sqlFile}`);
  }

  const sql = fs.readFileSync(sqlFile, 'utf8').replace(/^\uFEFF/, '');
  if (!sql.trim()) {
    throw new Error(`SQL file is empty: ${sqlFile}`);
  }

  const connectionConfig = buildConnectionConfig();
  const createDatabase = envBool(['DB_CREATE_DATABASE'], connectionConfig.host === '127.0.0.1' || connectionConfig.host === 'localhost');

  const adminConnection = await mysql.createConnection({
    ...connectionConfig,
    database: undefined
  });

  try {
    if (createDatabase) {
      const escapedName = String(connectionConfig.database).replace(/`/g, '``');
      await adminConnection.query(
        `CREATE DATABASE IF NOT EXISTS \`${escapedName}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`
      );
    }

    const escapedName = String(connectionConfig.database).replace(/`/g, '``');
    await adminConnection.query(`USE \`${escapedName}\``);
    await adminConnection.query(sql);
  } finally {
    await adminConnection.end();
  }

  console.log(`Imported ${path.basename(sqlFile)} into ${connectionConfig.host}:${connectionConfig.port}/${connectionConfig.database}`);
}

main().catch((error) => {
  console.error(error.message);
  process.exitCode = 1;
});
