<?php
mysqli_report(MYSQLI_REPORT_OFF);

function app_env_load()
{
    static $loaded = false;
    static $values = [];

    if ($loaded) {
        return $values;
    }

    $loaded = true;
    $path = __DIR__ . DIRECTORY_SEPARATOR . '.env';
    if (!is_readable($path)) {
        return $values;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return $values;
    }

    foreach ($lines as $line) {
        $trimmed = trim((string)$line);
        if ($trimmed === '' || strpos($trimmed, '#') === 0) {
            continue;
        }
        if (strpos($trimmed, '=') === false) {
            continue;
        }

        list($key, $value) = explode('=', $trimmed, 2);
        $key = trim((string)$key);
        $value = trim((string)$value);
        if ($key === '') {
            continue;
        }

        $len = strlen($value);
        if ($len >= 2) {
            $first = $value[0];
            $last = $value[$len - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        $values[$key] = $value;
    }

    return $values;
}

function app_env($key, $default = null)
{
    $runtime = getenv($key);
    if ($runtime !== false && $runtime !== '') {
        return $runtime;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return $_SERVER[$key];
    }

    $loaded = app_env_load();
    if (array_key_exists($key, $loaded) && $loaded[$key] !== '') {
        return $loaded[$key];
    }

    return $default;
}

function app_env_bool($key, $default = false)
{
    $value = app_env($key, null);
    if ($value === null) {
        return $default;
    }

    $normalized = strtolower(trim((string)$value));
    if ($normalized === '') {
        return $default;
    }

    if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
        return true;
    }
    if (in_array($normalized, ['0', 'false', 'no', 'off'], true)) {
        return false;
    }

    return $default;
}

function app_env_db_url_config()
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $config = [];
    $database_url = app_env('DATABASE_URL', app_env('MYSQL_URL', app_env('TIDB_URL', '')));
    if (!is_string($database_url) || trim($database_url) === '') {
        return $config;
    }

    $parts = parse_url($database_url);
    if (!is_array($parts)) {
        return $config;
    }

    if (isset($parts['host'])) {
        $config['host'] = $parts['host'];
    }
    if (isset($parts['port'])) {
        $config['port'] = (int)$parts['port'];
    }
    if (isset($parts['user'])) {
        $config['user'] = rawurldecode((string)$parts['user']);
    }
    if (isset($parts['pass'])) {
        $config['pass'] = rawurldecode((string)$parts['pass']);
    }
    if (isset($parts['path'])) {
        $config['name'] = ltrim((string)$parts['path'], '/');
    }

    if (!empty($parts['query'])) {
        parse_str((string)$parts['query'], $query);
        if (isset($query['sslmode'])) {
            $config['ssl_mode'] = trim((string)$query['sslmode']);
        }
    }

    return $config;
}

function db_config()
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $url = app_env_db_url_config();

    $host = trim((string)($url['host'] ?? app_env('DB_HOST', '127.0.0.1')));
    if ($host === '') {
        $host = '127.0.0.1';
    }

    $port_raw = $url['port'] ?? app_env('DB_PORT', '');
    $port = (int)$port_raw;
    if ($port <= 0) {
        $port = 3306;
    }

    $name = trim((string)($url['name'] ?? app_env('DB_NAME', 'forge_db')));
    if ($name === '') {
        $name = 'forge_db';
    }

    $user = (string)($url['user'] ?? app_env('DB_USER', 'root'));
    $pass = (string)($url['pass'] ?? app_env('DB_PASS', ''));
    $socket = trim((string)app_env('DB_SOCKET', ''));
    $charset = trim((string)app_env('DB_CHARSET', 'utf8mb4'));
    if ($charset === '') {
        $charset = 'utf8mb4';
    }

    $ssl_mode = strtolower(trim((string)app_env('DB_SSL_MODE', (string)($url['ssl_mode'] ?? ''))));
    $ssl_ca = trim((string)app_env('DB_SSL_CA', ''));
    $ssl_cert = trim((string)app_env('DB_SSL_CERT', ''));
    $ssl_key = trim((string)app_env('DB_SSL_KEY', ''));
    $ssl_capath = trim((string)app_env('DB_SSL_CAPATH', ''));
    $ssl_cipher = trim((string)app_env('DB_SSL_CIPHER', ''));

    $is_local = in_array(strtolower($host), ['127.0.0.1', 'localhost'], true);
    $ssl_enabled = false;
    if (!app_env_bool('DB_SSL_DISABLED', false)) {
        $ssl_enabled = in_array($ssl_mode, ['require', 'required', 'verify_ca', 'verify_identity', 'preferred'], true)
            || $ssl_ca !== ''
            || $ssl_cert !== ''
            || $ssl_key !== ''
            || (!$is_local && $port === 4000);
    }

    $verify_server_cert = app_env_bool('DB_SSL_VERIFY_SERVER_CERT', $ssl_ca !== '');
    if ($ssl_mode === 'verify_ca' || $ssl_mode === 'verify_identity') {
        $verify_server_cert = true;
    }

    $config = [
        'host' => $host,
        'port' => $port,
        'name' => $name,
        'user' => $user,
        'pass' => $pass,
        'socket' => $socket,
        'charset' => $charset,
        'is_local' => $is_local,
        'ssl' => [
            'enabled' => $ssl_enabled,
            'ca' => $ssl_ca,
            'cert' => $ssl_cert,
            'key' => $ssl_key,
            'capath' => $ssl_capath,
            'cipher' => $ssl_cipher,
            'verify_server_cert' => $verify_server_cert
        ]
    ];

    return $config;
}

function db_connect($with_database = true)
{
    $config = db_config();
    $mysqli = mysqli_init();
    if (!$mysqli) {
        return false;
    }

    mysqli_options($mysqli, MYSQLI_OPT_CONNECT_TIMEOUT, 10);

    if ($config['ssl']['enabled']) {
        if (defined('MYSQLI_OPT_SSL_VERIFY_SERVER_CERT')) {
            mysqli_options($mysqli, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, $config['ssl']['verify_server_cert'] ? 1 : 0);
        }
        mysqli_ssl_set(
            $mysqli,
            $config['ssl']['key'] !== '' ? $config['ssl']['key'] : null,
            $config['ssl']['cert'] !== '' ? $config['ssl']['cert'] : null,
            $config['ssl']['ca'] !== '' ? $config['ssl']['ca'] : null,
            $config['ssl']['capath'] !== '' ? $config['ssl']['capath'] : null,
            $config['ssl']['cipher'] !== '' ? $config['ssl']['cipher'] : null
        );
    }

    $flags = 0;
    if ($config['ssl']['enabled']) {
        $flags |= MYSQLI_CLIENT_SSL;
        if (!$config['ssl']['verify_server_cert'] && defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')) {
            $flags |= MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
        }
    }

    $database_name = $with_database ? $config['name'] : null;
    $connected = @mysqli_real_connect(
        $mysqli,
        $config['host'],
        $config['user'],
        $config['pass'],
        $database_name,
        $config['port'],
        $config['socket'] !== '' ? $config['socket'] : null,
        $flags
    );

    if (!$connected) {
        return $mysqli;
    }

    if ($with_database && $config['charset'] !== '') {
        @mysqli_set_charset($mysqli, $config['charset']);
    }

    return $mysqli;
}

function db()
{
    global $mysqli;
    if (!isset($mysqli) || !$mysqli || $mysqli->connect_error) {
        $mysqli = db_connect(true);
        if (!$mysqli || $mysqli->connect_error) {
            $message = $mysqli && isset($mysqli->connect_error) ? $mysqli->connect_error : 'Unknown database error';
            die('DB connection error: ' . $message);
        }
    }
    return $mysqli;
}

function db_server_connection()
{
    $mysqli = db_connect(false);
    if (!$mysqli || $mysqli->connect_error) {
        $message = $mysqli && isset($mysqli->connect_error) ? $mysqli->connect_error : 'Unknown database error';
        die('DB connection error: ' . $message);
    }
    return $mysqli;
}

function db_should_create_database()
{
    $config = db_config();
    return app_env_bool('DB_CREATE_DATABASE', $config['is_local']);
}

function db_stmt_bind_values($stmt, $values)
{
    if (!$stmt || !is_array($values) || empty($values)) {
        return false;
    }

    $types = '';
    $refs = [];
    foreach ($values as $index => $value) {
        if (is_int($value)) {
            $types .= 'i';
        } elseif (is_float($value)) {
            $types .= 'd';
        } else {
            $types .= 's';
        }
        $refs[$index] = $values[$index];
    }

    $params = [$types];
    foreach ($refs as $index => &$value) {
        $params[] = &$value;
    }

    return call_user_func_array([$stmt, 'bind_param'], $params);
}

function db_table_has_column($table, $column)
{
    static $cache = [];
    $cache_key = $table . ':' . $column;
    if (array_key_exists($cache_key, $cache)) {
        return $cache[$cache_key];
    }

    $mysqli = db();
    $table_name = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$table);
    $column_name = $mysqli->real_escape_string((string)$column);
    $res = $mysqli->query("SHOW COLUMNS FROM `{$table_name}` LIKE '{$column_name}'");
    $cache[$cache_key] = (bool)($res && $res->num_rows > 0);
    return $cache[$cache_key];
}

$__db_config = db_config();
$DB_HOST = $__db_config['host'];
$DB_PORT = $__db_config['port'];
$DB_USER = $__db_config['user'];
$DB_PASS = $__db_config['pass'];
$DB_NAME = $__db_config['name'];
$DB_SOCKET = $__db_config['socket'];
$DB_CHARSET = $__db_config['charset'];

$mysqli = db_connect(true);

function blueprints_db_available()
{
    static $available = null;
    if ($available !== null) {
        return $available;
    }

    $mysqli = db();
    $blueprints_ok = false;
    $components_ok = false;

    $res = $mysqli->query("SHOW TABLES LIKE 'blueprints'");
    if ($res && $res->num_rows > 0) {
        $blueprints_ok = true;
    }
    $res = $mysqli->query("SHOW TABLES LIKE 'blueprint_components'");
    if ($res && $res->num_rows > 0) {
        $components_ok = true;
    }

    $available = $blueprints_ok && $components_ok;
    return $available;
}

function blueprint_components_db_column()
{
    static $column = null;
    if ($column !== null) {
        return $column;
    }

    $mysqli = db();
    $candidates = ['components_json', 'components', 'components_data'];
    foreach ($candidates as $candidate) {
        $res = $mysqli->query("SHOW COLUMNS FROM blueprint_components LIKE '{$candidate}'");
        if ($res && $res->num_rows > 0) {
            $column = $candidate;
            return $column;
        }
    }

    $altered = false;
    try {
        $altered = $mysqli->query('ALTER TABLE blueprint_components ADD COLUMN components_json LONGTEXT NULL');
    } catch (Throwable $e) {
        $altered = false;
    }
    if ($altered) {
        $column = 'components_json';
        return $column;
    }

    $column = '';
    return $column;
}

function blueprints_db_insert_plan_record($id, $display_name, $svg_markup, $uploaded_by, $is_active, $department, $uploaded_at = null)
{
    $mysqli = db();

    $fields = [
        'id' => trim((string)$id),
        'name' => trim((string)$display_name) !== '' ? trim((string)$display_name) : trim((string)$id) . '.svg',
        'department' => blueprints_normalize_department($department),
        'svg_markup' => (string)$svg_markup,
        'uploaded_at' => $uploaded_at !== null && trim((string)$uploaded_at) !== '' ? trim((string)$uploaded_at) : date('Y-m-d H:i:s'),
        'uploaded_by' => trim((string)$uploaded_by) !== '' ? trim((string)$uploaded_by) : 'designer',
        'is_active' => (int)$is_active
    ];

    if (db_table_has_column('blueprints', 'file_path')) {
        $fields['file_path'] = '';
    }
    if (db_table_has_column('blueprints', 'source_format')) {
        $fields['source_format'] = 'svg';
    }
    if (db_table_has_column('blueprints', 'trace_mode')) {
        $fields['trace_mode'] = 'direct';
    }

    $columns = array_keys($fields);
    $quoted_columns = array_map(function ($column) {
        return '`' . $column . '`';
    }, $columns);
    $placeholders = array_fill(0, count($columns), '?');

    $sql = 'INSERT INTO blueprints (' . implode(', ', $quoted_columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return false;
    }

    if (!db_stmt_bind_values($stmt, array_values($fields))) {
        return false;
    }

    return $stmt->execute();
}

function blueprint_components_db_upsert_payload($plan_id, $payload, $updated_at, $updated_by)
{
    $column = blueprint_components_db_column();
    if ($column === '') {
        return false;
    }

    $mysqli = db();
    $fields = [
        'plan_id' => trim((string)$plan_id)
    ];

    if (db_table_has_column('blueprint_components', 'zone_id')) {
        $fields['zone_id'] = '';
    }
    if (db_table_has_column('blueprint_components', 'name')) {
        $fields['name'] = '';
    }
    if (db_table_has_column('blueprint_components', 'type')) {
        $fields['type'] = '';
    }
    if (db_table_has_column('blueprint_components', 'description')) {
        $fields['description'] = '';
    }
    if (db_table_has_column('blueprint_components', 'component_id')) {
        $fields['component_id'] = '';
    }
    if (db_table_has_column('blueprint_components', 'status')) {
        $fields['status'] = 'open';
    }
    if (db_table_has_column('blueprint_components', 'main_point')) {
        $fields['main_point'] = '';
    }

    $fields[$column] = (string)$payload;
    $fields['updated_at'] = trim((string)$updated_at);
    $fields['updated_by'] = trim((string)$updated_by) !== '' ? trim((string)$updated_by) : 'designer';

    $columns = array_keys($fields);
    $quoted_columns = array_map(function ($field) {
        return '`' . $field . '`';
    }, $columns);
    $placeholders = array_fill(0, count($columns), '?');

    $updates = [];
    foreach ($columns as $field) {
        if ($field === 'plan_id' || $field === 'zone_id') {
            continue;
        }
        $updates[] = '`' . $field . '` = VALUES(`' . $field . '`)';
    }

    $sql = 'INSERT INTO blueprint_components (' . implode(', ', $quoted_columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
    if (!empty($updates)) {
        $sql .= ' ON DUPLICATE KEY UPDATE ' . implode(', ', $updates);
    }

    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return false;
    }

    if (!db_stmt_bind_values($stmt, array_values($fields))) {
        return false;
    }

    return $stmt->execute();
}

function blueprints_db_row_count()
{
    $mysqli = db();
    $res = $mysqli->query('SELECT COUNT(*) AS c FROM blueprints');
    if (!$res) {
        return 0;
    }
    $row = $res->fetch_assoc();
    return (int)($row['c'] ?? 0);
}

function blueprints_db_list()
{
    $mysqli = db();
    $plans = [];
    $res = $mysqli->query('SELECT id, name, department, uploaded_at, uploaded_by, is_active FROM blueprints ORDER BY uploaded_at ASC, id ASC');
    if (!$res) {
        return $plans;
    }

    while ($row = $res->fetch_assoc()) {
        $uploaded_at = trim((string)($row['uploaded_at'] ?? ''));
        if ($uploaded_at !== '') {
            $ts = strtotime($uploaded_at);
            $uploaded_at = $ts ? date('c', $ts) : $uploaded_at;
        }
        $plans[] = [
            'id' => trim((string)($row['id'] ?? '')),
            'name' => trim((string)($row['name'] ?? '')),
            'file' => '',
            'uploaded_at' => $uploaded_at,
            'uploaded_by' => trim((string)($row['uploaded_by'] ?? '')),
            'department' => blueprints_normalize_department($row['department'] ?? 'General')
        ];
    }

    return $plans;
}

function blueprints_db_get_active_plan_id()
{
    $mysqli = db();
    $res = $mysqli->query('SELECT id FROM blueprints WHERE is_active = 1 LIMIT 1');
    if ($res && ($row = $res->fetch_assoc())) {
        $id = blueprints_normalize_plan_id($row['id'] ?? '');
        if ($id !== '') {
            return $id;
        }
    }

    $res = $mysqli->query('SELECT id FROM blueprints ORDER BY uploaded_at ASC, id ASC LIMIT 1');
    if ($res && ($row = $res->fetch_assoc())) {
        $id = blueprints_normalize_plan_id($row['id'] ?? '');
        if ($id !== '') {
            return $id;
        }
    }

    return null;
}

function blueprints_db_find_plan($plan_id)
{
    $wanted = blueprints_normalize_plan_id($plan_id);
    if ($wanted === '') {
        return null;
    }

    $mysqli = db();
    $stmt = $mysqli->prepare('SELECT id, name, department, uploaded_at, uploaded_by FROM blueprints WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('s', $wanted);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res) {
        return null;
    }
    $row = $res->fetch_assoc();
    if (!$row) {
        return null;
    }

    $uploaded_at = trim((string)($row['uploaded_at'] ?? ''));
    if ($uploaded_at !== '') {
        $ts = strtotime($uploaded_at);
        $uploaded_at = $ts ? date('c', $ts) : $uploaded_at;
    }

    return [
        'id' => trim((string)($row['id'] ?? '')),
        'name' => trim((string)($row['name'] ?? '')),
        'file' => '',
        'uploaded_at' => $uploaded_at,
        'uploaded_by' => trim((string)($row['uploaded_by'] ?? '')),
        'department' => blueprints_normalize_department($row['department'] ?? 'General')
    ];
}

function blueprints_db_get_svg_markup($plan_id)
{
    $wanted = blueprints_normalize_plan_id($plan_id);
    if ($wanted === '') {
        return null;
    }
    $mysqli = db();
    $stmt = $mysqli->prepare('SELECT svg_markup FROM blueprints WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('s', $wanted);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res) {
        return null;
    }
    $row = $res->fetch_assoc();
    if (!$row) {
        return null;
    }
    return (string)($row['svg_markup'] ?? '');
}

function blueprints_db_update_svg_markup($plan_id, $svg_markup)
{
    $wanted = blueprints_normalize_plan_id($plan_id);
    if ($wanted === '' || !is_string($svg_markup)) {
        return false;
    }

    $mysqli = db();
    $stmt = $mysqli->prepare('UPDATE blueprints SET svg_markup = ? WHERE id = ?');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('ss', $svg_markup, $wanted);
    return $stmt->execute();
}

function blueprints_db_set_active_plan($plan_id)
{
    $wanted = blueprints_normalize_plan_id($plan_id);
    if ($wanted === '') {
        return false;
    }
    $mysqli = db();
    $mysqli->query('UPDATE blueprints SET is_active = 0');
    $stmt = $mysqli->prepare('UPDATE blueprints SET is_active = 1 WHERE id = ?');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('s', $wanted);
    return $stmt->execute();
}

function blueprints_db_register_plan($id, $display_name, $svg_markup, $uploaded_by, $set_active, $department)
{
    if (!is_string($svg_markup) || trim($svg_markup) === '') {
        return false;
    }

    $mysqli = db();
    if ($set_active) {
        $mysqli->query('UPDATE blueprints SET is_active = 0');
    }

    $is_active = $set_active ? 1 : 0;
    return blueprints_db_insert_plan_record($id, $display_name, $svg_markup, $uploaded_by, $is_active, $department);
}

function blueprints_db_delete_plan($plan_id)
{
    $wanted = blueprints_normalize_plan_id($plan_id);
    if ($wanted === '') {
        return false;
    }

    $mysqli = db();
    $stmt = $mysqli->prepare('DELETE FROM blueprint_components WHERE plan_id = ?');
    if ($stmt) {
        $stmt->bind_param('s', $wanted);
        $stmt->execute();
    }

    $stmt = $mysqli->prepare('DELETE FROM blueprints WHERE id = ?');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('s', $wanted);
    if (!$stmt->execute()) {
        return false;
    }

    $res = $mysqli->query('SELECT id FROM blueprints WHERE is_active = 1 LIMIT 1');
    if (!$res || !$res->fetch_assoc()) {
        $res = $mysqli->query('SELECT id FROM blueprints ORDER BY uploaded_at ASC, id ASC LIMIT 1');
        if ($res && ($row = $res->fetch_assoc())) {
            blueprints_db_set_active_plan($row['id']);
        }
    }
    return true;
}

function blueprints_db_bootstrap_from_files()
{
    static $bootstrapped = false;
    if ($bootstrapped) {
        return;
    }
    $bootstrapped = true;

    if (!blueprints_db_available()) {
        return;
    }
    if (blueprints_db_row_count() > 0) {
        return;
    }

    $mysqli = db();

    $index = blueprints_load_index_raw();
    $plans = is_array($index['plans'] ?? null) ? $index['plans'] : [];
    $active_plan_id = blueprints_normalize_plan_id($index['active_plan_id'] ?? '');

    if (empty($plans)) {
        $legacy_plan_path = __DIR__ . DIRECTORY_SEPARATOR . 'plan.svg';
        if (is_readable($legacy_plan_path)) {
            $legacy_svg = file_get_contents($legacy_plan_path);
            if (is_string($legacy_svg) && trim($legacy_svg) !== '') {
                $legacy_id = 'plan-' . substr(sha1($legacy_svg), 0, 12);
                $legacy_id = blueprints_normalize_plan_id($legacy_id);
                if ($legacy_id !== '') {
                    blueprints_db_register_plan($legacy_id, 'Default Classroom Plan', $legacy_svg, 'legacy', true, 'General');
                    $plans = [[
                        'id' => $legacy_id,
                        'name' => 'Default Classroom Plan',
                        'department' => 'General'
                    ]];
                    $active_plan_id = $legacy_id;
                }
            }
        }
    }

    foreach ($plans as $plan) {
        $id = blueprints_normalize_plan_id($plan['id'] ?? '');
        if ($id === '') {
            continue;
        }
        $file = trim((string)($plan['file'] ?? ''));
        $svg_markup = '';
        if ($file !== '') {
            $abs = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file);
            if (is_readable($abs)) {
                $svg_markup = (string)file_get_contents($abs);
            }
        }
        if ($svg_markup === '') {
            continue;
        }

        $name = trim((string)($plan['name'] ?? $id));
        $department = blueprints_normalize_department($plan['department'] ?? 'General');
        $uploaded_by = trim((string)($plan['uploaded_by'] ?? 'designer'));
        $uploaded_at_raw = trim((string)($plan['uploaded_at'] ?? ''));
        $uploaded_at = date('Y-m-d H:i:s');
        if ($uploaded_at_raw !== '') {
            $ts = strtotime($uploaded_at_raw);
            if ($ts) {
                $uploaded_at = date('Y-m-d H:i:s', $ts);
            }
        }

        $set_active = $active_plan_id !== '' && $id === $active_plan_id;
        if ($set_active) {
            $mysqli->query('UPDATE blueprints SET is_active = 0');
        }
        blueprints_db_insert_plan_record($id, $name, $svg_markup, $uploaded_by, $set_active ? 1 : 0, $department, $uploaded_at);

        $components = blueprint_components_config_from_file($id);
        if (empty($components)) {
            $legacy_path = __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'blueprint_components.json';
            if (is_readable($legacy_path)) {
                $legacy_raw = file_get_contents($legacy_path);
                if ($legacy_raw !== false && $legacy_raw !== '') {
                    $legacy_decoded = json_decode($legacy_raw, true);
                    if (is_array($legacy_decoded)) {
                        if (isset($legacy_decoded['components']) && is_array($legacy_decoded['components'])) {
                            $components = $legacy_decoded['components'];
                        } else {
                            $components = $legacy_decoded;
                        }
                    }
                }
            }
        }
        if (!empty($components)) {
            $payload = json_encode($components, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            if ($payload === false) {
                continue;
            }
            $updated_at = date('Y-m-d H:i:s');
            $updated_by = 'legacy';
            blueprint_components_db_upsert_payload($id, $payload, $updated_at, $updated_by);
        }
    }

    if ($active_plan_id === '') {
        $res = $mysqli->query('SELECT id FROM blueprints ORDER BY uploaded_at ASC, id ASC LIMIT 1');
        if ($res && ($row = $res->fetch_assoc())) {
            blueprints_db_set_active_plan($row['id']);
        }
    }
}

function blueprints_storage_dir()
{
    return __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'blueprints';
}

function blueprint_components_dir()
{
    return __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'blueprint_components';
}

function blueprints_index_path()
{
    return __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'blueprints_index.json';
}

function blueprints_normalize_plan_id($plan_id)
{
    $id = strtolower(trim((string)$plan_id));
    $id = preg_replace('/[^a-z0-9\-_]/', '-', $id);
    $id = trim((string)$id, '-_');
    return $id;
}

function blueprints_normalize_department($department)
{
    $value = trim((string)$department);
    if ($value === '') {
        return 'General';
    }
    $value = preg_replace('/[^a-zA-Z0-9 \-_&\/]/', '', $value);
    $value = trim((string)$value);
    return $value !== '' ? $value : 'General';
}

function blueprints_ensure_storage_dirs()
{
    $dirs = [blueprints_storage_dir(), blueprint_components_dir()];
    foreach ($dirs as $dir) {
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            return false;
        }
    }
    return true;
}

function blueprints_load_index_raw()
{
    $path = blueprints_index_path();
    if (!is_readable($path)) {
        return ['active_plan_id' => null, 'plans' => []];
    }

    $raw = file_get_contents($path);
    if (!is_string($raw) || trim($raw) === '') {
        return ['active_plan_id' => null, 'plans' => []];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return ['active_plan_id' => null, 'plans' => []];
    }

    $plans = [];
    if (isset($decoded['plans']) && is_array($decoded['plans'])) {
        foreach ($decoded['plans'] as $plan) {
            if (!is_array($plan)) {
                continue;
            }
            $id = blueprints_normalize_plan_id($plan['id'] ?? '');
            $file = trim((string)($plan['file'] ?? ''));
            if ($id === '' || $file === '') {
                continue;
            }
            $plans[] = [
                'id' => $id,
                'name' => trim((string)($plan['name'] ?? $id)),
                'file' => $file,
                'uploaded_at' => trim((string)($plan['uploaded_at'] ?? '')),
                'uploaded_by' => trim((string)($plan['uploaded_by'] ?? 'designer')),
                'department' => blueprints_normalize_department($plan['department'] ?? 'General')
            ];
        }
    }

    $active = blueprints_normalize_plan_id($decoded['active_plan_id'] ?? '');
    if ($active === '' && !empty($plans)) {
        $active = $plans[0]['id'];
    }

    return [
        'active_plan_id' => $active !== '' ? $active : null,
        'plans' => $plans
    ];
}

function blueprints_save_index_raw($index)
{
    if (!blueprints_ensure_storage_dirs()) {
        return false;
    }
    $path = blueprints_index_path();
    $payload = [
        'active_plan_id' => $index['active_plan_id'] ?? null,
        'plans' => array_values(is_array($index['plans'] ?? null) ? $index['plans'] : [])
    ];
    return file_put_contents($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) !== false;
}

function blueprints_bootstrap_legacy()
{
    static $bootstrapped = false;
    if ($bootstrapped) {
        return;
    }
    $bootstrapped = true;

    // Only migrate once when the index file does not exist yet.
    if (file_exists(blueprints_index_path())) {
        return;
    }

    $index = blueprints_load_index_raw();
    if (!empty($index['plans'])) {
        return;
    }

    $legacy_plan_path = __DIR__ . DIRECTORY_SEPARATOR . 'plan.svg';
    if (!is_readable($legacy_plan_path)) {
        return;
    }
    $legacy_svg = file_get_contents($legacy_plan_path);
    if (!is_string($legacy_svg) || trim($legacy_svg) === '') {
        return;
    }

    if (!blueprints_ensure_storage_dirs()) {
        return;
    }

    $legacy_id = 'plan-' . substr(sha1($legacy_svg), 0, 12);
    $legacy_file = 'data/blueprints/' . $legacy_id . '.svg';
    $legacy_target = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $legacy_file);
    if (!is_readable($legacy_target)) {
        @file_put_contents($legacy_target, $legacy_svg);
    }

    $index = [
        'active_plan_id' => $legacy_id,
        'plans' => [[
            'id' => $legacy_id,
            'name' => 'Default Classroom Plan',
            'file' => $legacy_file,
            'uploaded_at' => date('c'),
            'uploaded_by' => 'legacy',
            'department' => 'General'
        ]]
    ];
    blueprints_save_index_raw($index);

    $legacy_config = __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'blueprint_components.json';
    $new_config = blueprint_components_dir() . DIRECTORY_SEPARATOR . $legacy_id . '.json';
    if (is_readable($legacy_config) && !is_readable($new_config)) {
        @copy($legacy_config, $new_config);
    }
}

function blueprints_index()
{
    if (isset($GLOBALS['__blueprints_index_cache']) && is_array($GLOBALS['__blueprints_index_cache'])) {
        return $GLOBALS['__blueprints_index_cache'];
    }

    if (blueprints_db_available()) {
        blueprints_db_bootstrap_from_files();
        $GLOBALS['__blueprints_index_cache'] = [
            'active_plan_id' => blueprints_db_get_active_plan_id(),
            'plans' => blueprints_db_list()
        ];
        return $GLOBALS['__blueprints_index_cache'];
    }

    blueprints_bootstrap_legacy();
    $GLOBALS['__blueprints_index_cache'] = blueprints_load_index_raw();
    return $GLOBALS['__blueprints_index_cache'];
}

function blueprints_index_reset_cache()
{
    unset($GLOBALS['__blueprints_index_cache']);
}

function blueprints_list()
{
    $index = blueprints_index();
    return is_array($index['plans'] ?? null) ? $index['plans'] : [];
}

function blueprints_group_by_department($plans = null)
{
    $records = is_array($plans) ? $plans : blueprints_list();
    $grouped = [];
    foreach ($records as $plan) {
        if (!is_array($plan)) {
            continue;
        }
        $department = blueprints_normalize_department($plan['department'] ?? 'General');
        $plan['department'] = $department;
        if (!isset($grouped[$department])) {
            $grouped[$department] = [];
        }
        $grouped[$department][] = $plan;
    }
    if (!empty($grouped)) {
        ksort($grouped, SORT_NATURAL | SORT_FLAG_CASE);
    }
    return $grouped;
}

function blueprints_find_plan($plan_id)
{
    $wanted = blueprints_normalize_plan_id($plan_id);
    if ($wanted === '') {
        return null;
    }
    $plans = blueprints_list();
    foreach ($plans as $plan) {
        if (($plan['id'] ?? '') === $wanted) {
            return $plan;
        }
    }
    return null;
}

function blueprints_get_active_plan_id()
{
    $index = blueprints_index();
    $active = blueprints_normalize_plan_id($index['active_plan_id'] ?? '');
    if ($active !== '') {
        return $active;
    }
    $plans = blueprints_list();
    return !empty($plans) ? $plans[0]['id'] : null;
}

function blueprints_get_active_plan()
{
    $active_id = blueprints_get_active_plan_id();
    if ($active_id === null) {
        return null;
    }
    return blueprints_find_plan($active_id);
}

function blueprints_set_active_plan($plan_id)
{
    if (blueprints_db_available()) {
        if (!blueprints_find_plan($plan_id)) {
            return false;
        }
        if (!blueprints_db_set_active_plan($plan_id)) {
            return false;
        }
        blueprints_index_reset_cache();
        return true;
    }

    $plan = blueprints_find_plan($plan_id);
    if (!$plan) {
        return false;
    }
    $index = blueprints_index();
    $index['active_plan_id'] = $plan['id'];
    if (!blueprints_save_index_raw($index)) {
        return false;
    }
    blueprints_index_reset_cache();
    return true;
}

function blueprints_register_plan($display_name, $svg_markup, $uploaded_by = 'designer', $set_active = true, $department = 'General')
{
    if (!is_string($svg_markup) || trim($svg_markup) === '') {
        return null;
    }

    $id = 'plan-' . date('YmdHis') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
    $id = blueprints_normalize_plan_id($id);
    if ($id === '') {
        return null;
    }

    if (blueprints_db_available()) {
        if (!blueprints_db_register_plan($id, $display_name, $svg_markup, $uploaded_by, $set_active, $department)) {
            return null;
        }
        blueprints_index_reset_cache();
        return $id;
    }

    if (!blueprints_ensure_storage_dirs()) {
        return null;
    }

    $file = 'data/blueprints/' . $id . '.svg';
    $abs = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file);
    if (file_put_contents($abs, $svg_markup) === false) {
        return null;
    }

    $name = trim((string)$display_name);
    if ($name === '') {
        $name = $id . '.svg';
    }
    $department_name = blueprints_normalize_department($department);

    $index = blueprints_index();
    $index['plans'][] = [
        'id' => $id,
        'name' => $name,
        'file' => $file,
        'uploaded_at' => date('c'),
        'uploaded_by' => trim((string)$uploaded_by) !== '' ? trim((string)$uploaded_by) : 'designer',
        'department' => $department_name
    ];
    if ($set_active || empty($index['active_plan_id'])) {
        $index['active_plan_id'] = $id;
    }

    if (!blueprints_save_index_raw($index)) {
        @unlink($abs);
        return null;
    }
    blueprints_index_reset_cache();

    return $id;
}

function blueprints_delete_plan($plan_id)
{
    $wanted = blueprints_normalize_plan_id($plan_id);
    if ($wanted === '') {
        return false;
    }

    if (blueprints_db_available()) {
        if (!blueprints_db_delete_plan($wanted)) {
            return false;
        }
        blueprints_cleanup_legacy_files($wanted);
        blueprints_index_reset_cache();
        return true;
    }

    $index = blueprints_index();
    $plans = [];
    $deleted = null;
    foreach ($index['plans'] as $plan) {
        if (($plan['id'] ?? '') === $wanted) {
            $deleted = $plan;
            continue;
        }
        $plans[] = $plan;
    }
    if ($deleted === null) {
        return false;
    }

    $index['plans'] = $plans;
    if (($index['active_plan_id'] ?? null) === $wanted) {
        $index['active_plan_id'] = !empty($plans) ? $plans[0]['id'] : null;
    }

    if (!blueprints_save_index_raw($index)) {
        return false;
    }
    blueprints_index_reset_cache();

    $file = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string)($deleted['file'] ?? ''));
    if (is_file($file)) {
        @unlink($file);
    }

    $component_file = blueprint_components_dir() . DIRECTORY_SEPARATOR . $wanted . '.json';
    if (is_file($component_file)) {
        @unlink($component_file);
    }

    return true;
}

function blueprints_cleanup_legacy_files($plan_id)
{
    $wanted = blueprints_normalize_plan_id($plan_id);
    if ($wanted === '') {
        return;
    }

    $legacy_file = '';
    $index_path = blueprints_index_path();
    if (is_readable($index_path)) {
        $index = blueprints_load_index_raw();
        $plans = [];
        foreach ($index['plans'] as $plan) {
            if (($plan['id'] ?? '') === $wanted) {
                $legacy_file = trim((string)($plan['file'] ?? ''));
                continue;
            }
            $plans[] = $plan;
        }

        if (count($plans) !== count($index['plans'] ?? [])) {
            $index['plans'] = $plans;
            if (blueprints_normalize_plan_id($index['active_plan_id'] ?? '') === $wanted) {
                $index['active_plan_id'] = !empty($plans) ? ($plans[0]['id'] ?? null) : null;
            }
            blueprints_save_index_raw($index);
        }
    }

    if ($legacy_file !== '') {
        $abs = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $legacy_file);
        if (is_file($abs)) {
            @unlink($abs);
        }
    } else {
        $default_file = blueprints_storage_dir() . DIRECTORY_SEPARATOR . $wanted . '.svg';
        if (is_file($default_file)) {
            @unlink($default_file);
        }
    }

    $component_file = blueprint_components_dir() . DIRECTORY_SEPARATOR . $wanted . '.json';
    if (is_file($component_file)) {
        @unlink($component_file);
    }
}

function blueprint_components_config_path($plan_id = null)
{
    $normalized = blueprints_normalize_plan_id($plan_id);
    if ($normalized === '') {
        $normalized = blueprints_get_active_plan_id();
    }

    if ($normalized) {
        return blueprint_components_dir() . DIRECTORY_SEPARATOR . $normalized . '.json';
    }

    if (file_exists(blueprints_index_path())) {
        return blueprint_components_dir() . DIRECTORY_SEPARATOR . '__none__.json';
    }

    // Legacy fallback path.
    return __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'blueprint_components.json';
}

function blueprint_plan_markup($plan_id = null)
{
    $normalized = blueprints_normalize_plan_id($plan_id);
    if ($normalized === '') {
        $normalized = blueprints_get_active_plan_id();
    }

    if ($normalized === '' || $normalized === null) {
        return '';
    }

    if (blueprints_db_available()) {
        $markup = blueprints_db_get_svg_markup($normalized);
        return is_string($markup) ? $markup : '';
    }

    $plan_path = blueprint_plan_path($normalized);
    if (!is_readable($plan_path)) {
        return '';
    }
    $markup = file_get_contents($plan_path);
    return is_string($markup) ? $markup : '';
}

function blueprint_plan_save_markup($plan_id, $svg_markup)
{
    $normalized = blueprints_normalize_plan_id($plan_id);
    if ($normalized === '' || !is_string($svg_markup)) {
        return false;
    }

    if (blueprints_db_available()) {
        return blueprints_db_update_svg_markup($normalized, $svg_markup);
    }

    $plan_path = blueprint_plan_path($normalized);
    if ($plan_path === '' || !is_string($plan_path)) {
        return false;
    }
    return file_put_contents($plan_path, $svg_markup) !== false;
}

function blueprint_plan_path($plan_id = null)
{
    $normalized = blueprints_normalize_plan_id($plan_id);
    if ($normalized === '') {
        $normalized = blueprints_get_active_plan_id();
    }

    if (blueprints_db_available()) {
        if ($normalized === '' || $normalized === null) {
            return '';
        }
        $markup = blueprints_db_get_svg_markup($normalized);
        if (!is_string($markup) || trim($markup) === '') {
            return '';
        }
        static $cache = [];
        $hash = sha1($markup);
        if (isset($cache[$normalized]) && $cache[$normalized]['hash'] === $hash && is_readable($cache[$normalized]['path'])) {
            return $cache[$normalized]['path'];
        }
        $tmp_name = 'blueprint_' . $normalized . '_' . substr($hash, 0, 8) . '.svg';
        $tmp_path = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $tmp_name;
        if (file_put_contents($tmp_path, $markup) === false) {
            return '';
        }
        $cache[$normalized] = ['hash' => $hash, 'path' => $tmp_path];
        return $tmp_path;
    }

    if ($normalized !== '') {
        $plan = blueprints_find_plan($normalized);
        if ($plan && !empty($plan['file'])) {
            $file = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $plan['file']);
            if (is_readable($file)) {
                return $file;
            }
        }
    }

    if (file_exists(blueprints_index_path())) {
        return blueprints_storage_dir() . DIRECTORY_SEPARATOR . '__none__.svg';
    }

    // Legacy fallback.
    return __DIR__ . DIRECTORY_SEPARATOR . 'plan.svg';
}

function blueprint_extract_svg_ids_from_markup($svg_markup)
{
    $ids = [];
    if (!is_string($svg_markup) || $svg_markup === '') {
        return $ids;
    }

    if (!preg_match_all('/\sid\s*=\s*"([^"]+)"/i', $svg_markup, $matches)) {
        return $ids;
    }

    foreach ($matches[1] as $raw_id) {
        $id = trim((string)$raw_id);
        if ($id !== '') {
            $ids[$id] = true;
        }
    }

    return array_keys($ids);
}

function blueprint_extract_svg_ids_from_file($file_path = null)
{
    if ($file_path === null) {
        $file_path = blueprint_plan_path();
    }
    if (!is_readable($file_path)) {
        return [];
    }

    $svg_markup = file_get_contents($file_path);
    if ($svg_markup === false) {
        return [];
    }

    return blueprint_extract_svg_ids_from_markup($svg_markup);
}

function blueprint_parse_svg_number($value)
{
    if ($value === null || $value === '') {
        return null;
    }

    if (is_numeric($value)) {
        return (float)$value;
    }

    if (preg_match('/-?\d+(?:\.\d+)?/', (string)$value, $matches)) {
        return (float)$matches[0];
    }

    return null;
}

function blueprint_svg_elements_indexed_by_id($file_path = null)
{
    static $cache = [];

    if ($file_path === null) {
        $file_path = blueprint_plan_path();
    }
    if (!is_readable($file_path) || !class_exists('DOMDocument')) {
        return [];
    }

    $cache_key = realpath($file_path) ?: $file_path;
    $mtime = @filemtime($file_path);
    if (isset($cache[$cache_key]) && $cache[$cache_key]['mtime'] === $mtime) {
        return $cache[$cache_key]['data'];
    }

    $svg_markup = file_get_contents($file_path);
    if (!is_string($svg_markup) || trim($svg_markup) === '') {
        return [];
    }

    $doc = new DOMDocument();
    $prev_errors = libxml_use_internal_errors(true);
    $loaded = $doc->loadXML($svg_markup);
    libxml_clear_errors();
    libxml_use_internal_errors($prev_errors);
    if (!$loaded) {
        return [];
    }

    $svg_root = $doc->getElementsByTagName('svg')->item(0);
    $canvas_area = 0.0;
    if ($svg_root instanceof DOMElement) {
        $view_box = trim((string)$svg_root->getAttribute('viewBox'));
        $vb_width = null;
        $vb_height = null;
        if ($view_box !== '') {
            $parts = preg_split('/[\s,]+/', $view_box);
            if (is_array($parts) && count($parts) === 4) {
                $vb_width = blueprint_parse_svg_number($parts[2]);
                $vb_height = blueprint_parse_svg_number($parts[3]);
            }
        }

        if ($vb_width === null || $vb_height === null) {
            $vb_width = blueprint_parse_svg_number($svg_root->getAttribute('width'));
            $vb_height = blueprint_parse_svg_number($svg_root->getAttribute('height'));
        }

        if ($vb_width !== null && $vb_height !== null && $vb_width > 0 && $vb_height > 0) {
            $canvas_area = $vb_width * $vb_height;
        }
    }

    $xpath = new DOMXPath($doc);
    $nodes = $xpath->query('//*[@id]');
    $indexed = [];
    if ($nodes !== false) {
        foreach ($nodes as $node) {
            if (!($node instanceof DOMElement)) {
                continue;
            }

            $zone_id = trim((string)$node->getAttribute('id'));
            if ($zone_id === '') {
                continue;
            }

            $tag = strtolower((string)($node->localName ?: $node->tagName));
            $shape_area = null;
            if ($tag === 'rect') {
                $width = blueprint_parse_svg_number($node->getAttribute('width'));
                $height = blueprint_parse_svg_number($node->getAttribute('height'));
                if ($width !== null && $height !== null && $width > 0 && $height > 0) {
                    $shape_area = $width * $height;
                }
            } elseif ($tag === 'circle') {
                $r = blueprint_parse_svg_number($node->getAttribute('r'));
                if ($r !== null && $r > 0) {
                    $shape_area = pi() * $r * $r;
                }
            } elseif ($tag === 'ellipse') {
                $rx = blueprint_parse_svg_number($node->getAttribute('rx'));
                $ry = blueprint_parse_svg_number($node->getAttribute('ry'));
                if ($rx !== null && $ry !== null && $rx > 0 && $ry > 0) {
                    $shape_area = pi() * $rx * $ry;
                }
            }

            $area_ratio = null;
            if ($shape_area !== null && $canvas_area > 0) {
                $area_ratio = $shape_area / $canvas_area;
            }

            $indexed[$zone_id] = [
                'tag' => $tag,
                'area_ratio' => $area_ratio,
                'fill' => strtolower(trim((string)$node->getAttribute('fill')))
            ];
        }
    }

    $cache[$cache_key] = [
        'mtime' => $mtime,
        'data' => $indexed
    ];

    return $indexed;
}

function blueprint_svg_elements_indexed_by_markup($svg_markup)
{
    static $cache = [];

    if (!is_string($svg_markup) || trim($svg_markup) === '' || !class_exists('DOMDocument')) {
        return [];
    }

    $hash = sha1($svg_markup);
    if (isset($cache[$hash])) {
        return $cache[$hash];
    }

    $doc = new DOMDocument();
    $prev_errors = libxml_use_internal_errors(true);
    $loaded = $doc->loadXML($svg_markup);
    libxml_clear_errors();
    libxml_use_internal_errors($prev_errors);
    if (!$loaded) {
        return [];
    }

    $svg_root = $doc->getElementsByTagName('svg')->item(0);
    $canvas_area = 0.0;
    if ($svg_root instanceof DOMElement) {
        $view_box = trim((string)$svg_root->getAttribute('viewBox'));
        $vb_width = null;
        $vb_height = null;
        if ($view_box !== '') {
            $parts = preg_split('/[\s,]+/', $view_box);
            if (is_array($parts) && count($parts) === 4) {
                $vb_width = blueprint_parse_svg_number($parts[2]);
                $vb_height = blueprint_parse_svg_number($parts[3]);
            }
        }

        if ($vb_width === null || $vb_height === null) {
            $vb_width = blueprint_parse_svg_number($svg_root->getAttribute('width'));
            $vb_height = blueprint_parse_svg_number($svg_root->getAttribute('height'));
        }

        if ($vb_width !== null && $vb_height !== null && $vb_width > 0 && $vb_height > 0) {
            $canvas_area = $vb_width * $vb_height;
        }
    }

    $xpath = new DOMXPath($doc);
    $nodes = $xpath->query('//*[@id]');
    $indexed = [];
    if ($nodes !== false) {
        foreach ($nodes as $node) {
            if (!($node instanceof DOMElement)) {
                continue;
            }

            $zone_id = trim((string)$node->getAttribute('id'));
            if ($zone_id === '') {
                continue;
            }

            $tag = strtolower((string)($node->localName ?: $node->tagName));
            $shape_area = null;
            if ($tag === 'rect') {
                $width = blueprint_parse_svg_number($node->getAttribute('width'));
                $height = blueprint_parse_svg_number($node->getAttribute('height'));
                if ($width !== null && $height !== null && $width > 0 && $height > 0) {
                    $shape_area = $width * $height;
                }
            } elseif ($tag === 'circle') {
                $r = blueprint_parse_svg_number($node->getAttribute('r'));
                if ($r !== null && $r > 0) {
                    $shape_area = pi() * $r * $r;
                }
            } elseif ($tag === 'ellipse') {
                $rx = blueprint_parse_svg_number($node->getAttribute('rx'));
                $ry = blueprint_parse_svg_number($node->getAttribute('ry'));
                if ($rx !== null && $ry !== null && $rx > 0 && $ry > 0) {
                    $shape_area = pi() * $rx * $ry;
                }
            }

            $area_ratio = null;
            if ($shape_area !== null && $canvas_area > 0) {
                $area_ratio = $shape_area / $canvas_area;
            }

            $indexed[$zone_id] = [
                'tag' => $tag,
                'area_ratio' => $area_ratio,
                'fill' => strtolower(trim((string)$node->getAttribute('fill')))
            ];
        }
    }

    $cache[$hash] = $indexed;
    return $indexed;
}

function blueprint_assign_ids_to_svg_components($svg_markup)
{
    if (!is_string($svg_markup) || $svg_markup === '') {
        return $svg_markup;
    }

    $counter = 1;
    return preg_replace_callback('/<(rect|circle|ellipse|path|polygon|polyline|line|text)\\b([^>]*)>/i', function ($matches) use (&$counter) {
        $tag = $matches[1];
        $attrs = $matches[2];

        if (preg_match('/\\sid\\s*=\\s*\"[^\"]+\"/i', $attrs)) {
            return $matches[0];
        }

        $id = 'component-' . $counter;
        $counter++;

        $attrs_trimmed = rtrim($attrs);
        $self_closing = '';
        if (substr($attrs_trimmed, -1) === '/') {
            $self_closing = ' /';
            $attrs_trimmed = rtrim(substr($attrs_trimmed, 0, -1));
        }

        return '<' . $tag . $attrs_trimmed . ' id="' . $id . '"' . $self_closing . '>';
    }, $svg_markup);
}

function blueprint_infer_default_type_for_svg_id($zone_id, $svg_meta = [])
{
    $id = strtolower(trim((string)$zone_id));
    $tag = strtolower(trim((string)($svg_meta['tag'] ?? '')));
    $fill = strtolower(trim((string)($svg_meta['fill'] ?? '')));
    $area_ratio = isset($svg_meta['area_ratio']) && is_numeric($svg_meta['area_ratio'])
        ? (float)$svg_meta['area_ratio']
        : null;

    if ($id === 'component-1') {
        return 'Layout';
    }

    if (preg_match('/boundary|border|outline|wall|room|label|legend|text|title|floor|background|layout/', $id)) {
        return in_array($tag, ['text', 'tspan', 'title', 'desc'], true) ? 'Label' : 'Layout';
    }

    if (in_array($tag, ['text', 'tspan', 'title', 'desc'], true)) {
        return 'Label';
    }

    // Very large regions are usually floor/background/layout zones.
    if ($area_ratio !== null && $area_ratio >= 0.55) {
        return 'Layout';
    }

    // Large filled shapes are usually plan base regions, not appliances.
    if ($area_ratio !== null && $area_ratio >= 0.35 && $fill !== '' && $fill !== 'none') {
        return 'Layout';
    }

    return 'Component';
}

function blueprint_default_component_meta_for_id($zone_id, $svg_meta = [])
{
    $label = str_replace(['-', '_'], ' ', (string)$zone_id);
    $label = ucwords(trim($label));
    if ($label === '') {
        $label = 'Component';
    }

    return [
        'name' => $label,
        'type' => blueprint_infer_default_type_for_svg_id($zone_id, $svg_meta),
        'description' => '',
        'component_id' => '',
        'status' => 'open',
        'main_point' => ''
    ];
}

function blueprint_default_zone_catalog()
{
    return [
        'ac-top-1' => ['name' => 'Top AC Unit 1', 'type' => 'AC', 'main_point' => ''],
        'ac-top-2' => ['name' => 'Top AC Unit 2', 'type' => 'AC', 'main_point' => ''],
        'ac-right-1' => ['name' => 'Right AC Unit 1', 'type' => 'AC', 'main_point' => ''],
        'ac-right-2' => ['name' => 'Right AC Unit 2', 'type' => 'AC', 'main_point' => ''],
        'ac-right-3' => ['name' => 'Right AC Unit 3', 'type' => 'AC', 'main_point' => ''],
        'ac-bottom-1' => ['name' => 'Bottom AC Unit', 'type' => 'AC', 'main_point' => ''],
        'light-r1-1' => ['name' => 'Light Row 1, Unit 1', 'type' => 'Lights', 'main_point' => ''],
        'light-r1-2' => ['name' => 'Light Row 1, Unit 2', 'type' => 'Lights', 'main_point' => ''],
        'light-r1-3' => ['name' => 'Light Row 1, Unit 3', 'type' => 'Lights', 'main_point' => ''],
        'light-r2-1' => ['name' => 'Light Row 2, Unit 1', 'type' => 'Lights', 'main_point' => ''],
        'light-r2-2' => ['name' => 'Light Row 2, Unit 2', 'type' => 'Lights', 'main_point' => ''],
        'light-r2-3' => ['name' => 'Light Row 2, Unit 3', 'type' => 'Lights', 'main_point' => ''],
        'light-r3-1' => ['name' => 'Light Row 3, Unit 1', 'type' => 'Lights', 'main_point' => ''],
        'light-r3-2' => ['name' => 'Light Row 3, Unit 2', 'type' => 'Lights', 'main_point' => ''],
        'light-r3-3' => ['name' => 'Light Row 3, Unit 3', 'type' => 'Lights', 'main_point' => '']
    ];
}

function blueprint_components_config_from_file($plan_id = null)
{
    $path = blueprint_components_config_path($plan_id);
    if (!is_readable($path)) {
        $requested_plan_id = blueprints_normalize_plan_id($plan_id);
        if ($requested_plan_id !== '') {
            return [];
        }
        // Legacy fallback for previously single-plan setups.
        $legacy_path = __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'blueprint_components.json';
        if (!is_readable($legacy_path)) {
            return [];
        }
        $path = $legacy_path;
    }

    $raw = file_get_contents($path);
    if ($raw === false || $raw === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }

    if (isset($decoded['components']) && is_array($decoded['components'])) {
        return $decoded['components'];
    }

    return $decoded;
}

function blueprint_components_config($plan_id = null)
{
    if (blueprints_db_available()) {
        $normalized = blueprints_normalize_plan_id($plan_id);
        if ($normalized === '') {
            $normalized = blueprints_get_active_plan_id();
        }
        if ($normalized === '' || $normalized === null) {
            return [];
        }
        $column = blueprint_components_db_column();
        if ($column === '') {
            return [];
        }
        $mysqli = db();
        $sql = "SELECT {$column} AS components_json FROM blueprint_components WHERE plan_id = ?";
        if (db_table_has_column('blueprint_components', 'zone_id')) {
            $sql .= " AND zone_id = ''";
        }
        $sql .= ' ORDER BY updated_at DESC LIMIT 1';
        $stmt = $mysqli->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('s', $normalized);
        $stmt->execute();
        $res = $stmt->get_result();
        if (!$res) {
            return [];
        }
        $row = $res->fetch_assoc();
        if (!$row || trim((string)($row['components_json'] ?? '')) === '') {
            return [];
        }
        $decoded = json_decode((string)$row['components_json'], true);
        return is_array($decoded) ? $decoded : [];
    }

    return blueprint_components_config_from_file($plan_id);
}

function blueprint_metadata($plan_id = null)
{
    if (blueprints_db_available()) {
        $normalized = blueprints_normalize_plan_id($plan_id);
        if ($normalized === '') {
            $normalized = blueprints_get_active_plan_id();
        }
        if ($normalized === '' || $normalized === null) {
            return ['updated_at' => null, 'updated_by' => null];
        }
        $mysqli = db();
        $sql = 'SELECT updated_at, updated_by FROM blueprint_components WHERE plan_id = ?';
        if (db_table_has_column('blueprint_components', 'zone_id')) {
            $sql .= " AND zone_id = ''";
        }
        $sql .= ' ORDER BY updated_at DESC LIMIT 1';
        $stmt = $mysqli->prepare($sql);
        if (!$stmt) {
            return ['updated_at' => null, 'updated_by' => null];
        }
        $stmt->bind_param('s', $normalized);
        $stmt->execute();
        $res = $stmt->get_result();
        if (!$res) {
            return ['updated_at' => null, 'updated_by' => null];
        }
        $row = $res->fetch_assoc();
        if (!$row) {
            return ['updated_at' => null, 'updated_by' => null];
        }
        return [
            'updated_at' => $row['updated_at'] ?? null,
            'updated_by' => $row['updated_by'] ?? null
        ];
    }

    $path = blueprint_components_config_path($plan_id);
    if (!is_readable($path)) {
        return ['updated_at' => null, 'updated_by' => null];
    }

    $raw = file_get_contents($path);
    if ($raw === false || $raw === '') {
        return ['updated_at' => null, 'updated_by' => null];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return ['updated_at' => null, 'updated_by' => null];
    }

    return [
        'updated_at' => $decoded['updated_at'] ?? null,
        'updated_by' => $decoded['updated_by'] ?? null
    ];
}

function blueprint_components_config_save($components, $updated_by = 'designer', $plan_id = null)
{
    if (!is_array($components)) {
        return false;
    }
    if (blueprints_db_available()) {
        $normalized = blueprints_normalize_plan_id($plan_id);
        if ($normalized === '') {
            $normalized = blueprints_get_active_plan_id();
        }
        if ($normalized === '' || $normalized === null) {
            return false;
        }
        $payload = json_encode($components, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            return false;
        }
        $updated_at = date('Y-m-d H:i:s');
        $updated_by = trim((string)$updated_by) !== '' ? trim((string)$updated_by) : 'designer';
        return blueprint_components_db_upsert_payload($normalized, $payload, $updated_at, $updated_by);
    }

    $path = blueprint_components_config_path($plan_id);
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
        return false;
    }

    $payload = [
        'updated_at' => date('c'),
        'updated_by' => trim((string)$updated_by) !== '' ? trim((string)$updated_by) : 'designer',
        'components' => $components
    ];
    return file_put_contents($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) !== false;
}

function classroom_zone_catalog($plan_id = null)
{
    $defaults = blueprint_default_zone_catalog();
    $catalog = [];
    $configured = blueprint_components_config($plan_id);
    $svg_markup = blueprint_plan_markup($plan_id);
    if (!is_string($svg_markup) || trim($svg_markup) === '') {
        return [];
    }
    $svg_ids = blueprint_extract_svg_ids_from_markup($svg_markup);
    $svg_elements = blueprint_svg_elements_indexed_by_markup($svg_markup);
    $zone_ids = !empty($svg_ids) ? $svg_ids : array_keys($defaults);

    foreach ($zone_ids as $zone_id) {
        $svg_meta = isset($svg_elements[$zone_id]) ? $svg_elements[$zone_id] : [];
        if (isset($defaults[$zone_id])) {
            $catalog[$zone_id] = $defaults[$zone_id];
        } else {
            $catalog[$zone_id] = blueprint_default_component_meta_for_id($zone_id, $svg_meta);
        }

        if (!empty($svg_meta)) {
            $catalog[$zone_id]['_svg_tag'] = $svg_meta['tag'] ?? '';
            $catalog[$zone_id]['_svg_area_ratio'] = $svg_meta['area_ratio'] ?? null;
            $catalog[$zone_id]['_svg_fill'] = $svg_meta['fill'] ?? '';
        }

        if (!isset($catalog[$zone_id]['description'])) {
            $catalog[$zone_id]['description'] = '';
        }
        if (!isset($catalog[$zone_id]['component_id'])) {
            $catalog[$zone_id]['component_id'] = '';
        }
        if (!isset($catalog[$zone_id]['status'])) {
            $catalog[$zone_id]['status'] = 'open';
        }

        if (!isset($configured[$zone_id]) || !is_array($configured[$zone_id])) {
            continue;
        }
        $custom = $configured[$zone_id];
        $custom_name = trim((string)($custom['name'] ?? ''));
        $custom_type = trim((string)($custom['type'] ?? ''));
        $custom_description = trim((string)($custom['description'] ?? ''));
        $custom_component_id = trim((string)($custom['component_id'] ?? ''));
        $custom_status = strtolower(trim((string)($custom['status'] ?? '')));
        $custom_main_point = trim((string)($custom['main_point'] ?? ''));
        if ($custom_name !== '') {
            $catalog[$zone_id]['name'] = $custom_name;
        }
        if ($custom_type !== '') {
            $catalog[$zone_id]['type'] = $custom_type;
        }
        if ($custom_description !== '') {
            $catalog[$zone_id]['description'] = $custom_description;
        }
        if ($custom_component_id !== '') {
            $catalog[$zone_id]['component_id'] = $custom_component_id;
        }
        if ($custom_status !== '') {
            $catalog[$zone_id]['status'] = $custom_status;
        }
        $catalog[$zone_id]['main_point'] = $custom_main_point;
    }

    return $catalog;
}

function classroom_is_status_component($zone_id, $meta = [])
{
    $id = strtolower(trim((string)$zone_id));
    $type = strtolower(trim((string)($meta['type'] ?? '')));
    $name = strtolower(trim((string)($meta['name'] ?? '')));
    $svg_tag = strtolower(trim((string)($meta['_svg_tag'] ?? '')));
    $svg_fill = strtolower(trim((string)($meta['_svg_fill'] ?? '')));
    $svg_area_ratio = isset($meta['_svg_area_ratio']) && is_numeric($meta['_svg_area_ratio'])
        ? (float)$meta['_svg_area_ratio']
        : null;

    if ($id === '') {
        return false;
    }

    // Common auto-generated first shape (often room outline/border) should not be status-colored.
    if ($id === 'component-1') {
        return false;
    }

    if (preg_match('/boundary|border|outline|wall|room|label|legend|text|title|floor|background/', $id)) {
        return false;
    }

    if (preg_match('/boundary|border|outline|wall|room|label|legend|text|title|floor|background|layout/', $name)) {
        return false;
    }

    if (in_array($type, ['border', 'boundary', 'layout', 'label', 'text', 'room', 'floor', 'background'], true)) {
        return false;
    }

    if (in_array($svg_tag, ['text', 'tspan', 'title', 'desc', 'defs', 'metadata', 'symbol'], true)) {
        return false;
    }

    // Large shapes are typically floor/background regions and must stay neutral.
    if ($svg_area_ratio !== null && $svg_area_ratio >= 0.55) {
        return false;
    }

    // Large filled layout blocks should not be status-colored.
    if ($svg_area_ratio !== null && $svg_area_ratio >= 0.35 && $svg_fill !== '' && $svg_fill !== 'none') {
        return false;
    }

    // Keep component-1 excluded (usually main room boundary), allow other components.

    return true;
}

function classroom_state_label($state)
{
    switch ($state) {
        case 'fault':
            return 'Fault';
        case 'in_progress':
            return 'In Progress';
        default:
            return 'Working';
    }
}

function classroom_is_valid_component_status($status)
{
    $normalized = strtolower(trim((string)$status));
    return in_array($normalized, ['open', 'resolved', 'in_progress', 'closed', 'fault'], true);
}

function classroom_component_status_to_state($status)
{
    $normalized = strtolower(trim((string)$status));
    if ($normalized === 'in_progress') {
        return 'in_progress';
    }
    if ($normalized === 'closed' || $normalized === 'fault') {
        return 'fault';
    }
    return 'working';
}

function classroom_ticket_status_to_state($ticket_status)
{
    switch ($ticket_status) {
        case 'in_progress':
            return 'in_progress';
        case 'closed':
        case 'fault':
            return 'fault';
        case 'open':
        case 'resolved':
        default:
            return 'working';
    }
}

function classroom_zone_state_from_ticket_row($ticket_status, $description = '', $title = '')
{
    $status = strtolower(trim((string)$ticket_status));
    $desc = strtolower((string)$description);
    $title_text = strtolower((string)$title);

    if ($status === 'in_progress') {
        return 'in_progress';
    }

    if ($status === 'closed' || $status === 'fault') {
        return 'fault';
    }

    if ($status === 'resolved') {
        return 'working';
    }

    if ($status === 'open') {
        // Student fault reports are open initially and should be shown as red until technician changes state.
        $is_student_fault_report = (
            strpos($desc, 'fault description') !== false ||
            strpos($desc, 'reported via classroom plan') !== false ||
            strpos($desc, 'fault report:') !== false ||
            strpos($title_text, 'fault report:') !== false
        );

        // Technician explicitly setting open should show green (working/open state).
        $technician_marked_open = (
            strpos($desc, 'status changed to open') !== false ||
            strpos($desc, 'status set to open') !== false
        );

        if ($is_student_fault_report && !$technician_marked_open) {
            return 'fault';
        }

        return 'working';
    }

    return 'working';
}

function classroom_ticket_status_label($ticket_status, $fallback_state = 'working')
{
    switch ($ticket_status) {
        case 'fault':
            return 'Fault';
        case 'open':
            return 'Open';
        case 'in_progress':
            return 'In Progress';
        case 'resolved':
            return 'Resolved';
        case 'closed':
            return 'Closed';
        default:
            return classroom_state_label($fallback_state);
    }
}

function classroom_zone_latest_ticket_rows($mysqli, $plan_id = null)
{
    $catalog = classroom_zone_catalog($plan_id);
    $latest_rows = [];
    $catalog_lookup = [];
    $active_plan_id = blueprints_normalize_plan_id($plan_id);
    if ($active_plan_id === '') {
        $active_plan_id = blueprints_get_active_plan_id();
    }
    foreach ($catalog as $zone_id => $meta) {
        $latest_rows[$zone_id] = null;
        $catalog_lookup[strtolower((string)$zone_id)] = $zone_id;
    }

    $sql = "SELECT id,status,title,description FROM tickets WHERE description LIKE '%Component ID:%' ORDER BY id DESC";
    $res = $mysqli->query($sql);
    if (!$res) {
        return $latest_rows;
    }

    while ($row = $res->fetch_assoc()) {
        $description = $row['description'] ?? '';
        $ticket_plan_id = '';
        if (preg_match('/Plan ID:\s*([^\r\n]+)/i', (string)$description, $plan_matches)) {
            $ticket_plan_id = blueprints_normalize_plan_id(trim((string)$plan_matches[1]));
        }
        if ($active_plan_id && $ticket_plan_id !== '' && $ticket_plan_id !== $active_plan_id) {
            continue;
        }
        if (!preg_match('/Component ID:\s*([^\r\n]+)/i', $description, $matches)) {
            continue;
        }

        $zone_id_raw = trim((string)$matches[1]);
        if ($zone_id_raw === '') {
            continue;
        }
        $zone_key = strtolower($zone_id_raw);
        if (!isset($catalog_lookup[$zone_key])) {
            continue;
        }
        $zone_id = $catalog_lookup[$zone_key];
        if ($latest_rows[$zone_id] !== null) {
            continue;
        }

        $latest_rows[$zone_id] = [
            'status' => $row['status'] ?? null,
            'title' => $row['title'] ?? '',
            'description' => $description
        ];
    }

    return $latest_rows;
}

function classroom_zone_latest_ticket_statuses($mysqli, $plan_id = null)
{
    $catalog = classroom_zone_catalog($plan_id);
    $latest_status = [];
    foreach ($catalog as $zone_id => $meta) {
        $latest_status[$zone_id] = null;
    }

    $latest_rows = classroom_zone_latest_ticket_rows($mysqli, $plan_id);
    foreach ($catalog as $zone_id => $meta) {
        $latest_status[$zone_id] = is_array($latest_rows[$zone_id]) ? ($latest_rows[$zone_id]['status'] ?? null) : null;
    }

    return $latest_status;
}

function classroom_zone_states($mysqli, $plan_id = null)
{
    $catalog = classroom_zone_catalog($plan_id);
    $states = [];
    $latest_rows = classroom_zone_latest_ticket_rows($mysqli, $plan_id);
    foreach ($catalog as $zone_id => $meta) {
        if (!classroom_is_status_component($zone_id, $meta)) {
            $states[$zone_id] = 'neutral';
            continue;
        }
        if (is_array($latest_rows[$zone_id])) {
            $ticket_status = $latest_rows[$zone_id]['status'] ?? null;
            $title = $latest_rows[$zone_id]['title'] ?? '';
            $description = $latest_rows[$zone_id]['description'] ?? '';
            $states[$zone_id] = classroom_zone_state_from_ticket_row($ticket_status, $description, $title);
            continue;
        }

        $manual_status = strtolower(trim((string)($meta['status'] ?? 'open')));
        if (!classroom_is_valid_component_status($manual_status)) {
            $manual_status = 'open';
        }
        $states[$zone_id] = classroom_component_status_to_state($manual_status);
    }

    return $states;
}

?>
