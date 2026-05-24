<?php
// Portable database configuration resolver.
//
// Works across hosting platforms by checking, in order:
//   1. A full connection URL  (DATABASE_URL / MYSQL_URL / JAWSDB_URL / CLEARDB_DATABASE_URL)
//      e.g. mysql://user:pass@host:3306/dbname   — used by Heroku, Render, generic PaaS
//   2. Individual env vars     (DB_* / MYSQL* / MYSQL_*)  — Railway, Docker, custom setups
//   3. Local Docker Compose defaults                      — for local development
//
// Returns: ['host','port','user','pass','name'].
function myp_db_config() {
    $host = $port = $user = $pass = $name = null;

    $url = getenv('DATABASE_URL') ?: getenv('MYSQL_URL')
        ?: getenv('JAWSDB_URL')   ?: getenv('CLEARDB_DATABASE_URL') ?: '';
    if ($url !== '') {
        $p = parse_url($url);
        if ($p !== false) {
            $host = $p['host'] ?? null;
            $port = $p['port'] ?? null;
            $user = isset($p['user']) ? urldecode($p['user']) : null;
            $pass = isset($p['pass']) ? urldecode($p['pass']) : null;
            $name = isset($p['path']) ? ltrim($p['path'], '/') : null;
        }
    }

    return [
        'host' => $host ?: (getenv('DB_HOST')     ?: getenv('MYSQLHOST')     ?: getenv('MYSQL_HOST')     ?: 'db'),
        'port' => (int)($port ?: (getenv('DB_PORT') ?: getenv('MYSQLPORT')   ?: getenv('MYSQL_PORT')     ?: 3306)),
        'user' => $user ?: (getenv('DB_USER')     ?: getenv('MYSQLUSER')     ?: getenv('MYSQL_USER')     ?: 'user'),
        'pass' => $pass !== null ? $pass : (getenv('DB_PASSWORD') ?: getenv('MYSQLPASSWORD') ?: getenv('MYSQL_PASSWORD') ?: 'password'),
        'name' => $name ?: (getenv('DB_NAME')     ?: getenv('MYSQLDATABASE') ?: getenv('MYSQL_DATABASE') ?: 'myapp'),
    ];
}
