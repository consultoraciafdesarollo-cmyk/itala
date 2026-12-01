<?php
declare(strict_types=1);

// Crea o actualiza las tablas. Se puede correr las veces que haga falta.

require __DIR__ . '/../src/bootstrap.php';

$pasos = [
    1 => [
        'CREATE TABLE IF NOT EXISTS articulos (c TEXT PRIMARY KEY, d TEXT, u TEXT, x REAL, co REAL, p REAL, cl TEXT)',
        'CREATE TABLE IF NOT EXISTS importaciones (id TEXT PRIMARY KEY, tipo TEXT, creado TEXT, datos TEXT)',
        'CREATE TABLE IF NOT EXISTS importacion_cambios (imp_id TEXT, c TEXT, antes REAL, despues REAL)',
        'CREATE INDEX IF NOT EXISTS ix_cambios_imp ON importacion_cambios (imp_id)',
        'CREATE TABLE IF NOT EXISTS foto0_items (c TEXT PRIMARY KEY, x REAL, co REAL, d TEXT)',
        'CREATE TABLE IF NOT EXISTS sesiones (id TEXT PRIMARY KEY, origen TEXT, creado TEXT, actualizado TEXT, user TEXT, responsable TEXT, archivo TEXT, guardado TEXT)',
        'CREATE TABLE IF NOT EXISTS lineas (n INTEGER PRIMARY KEY AUTOINCREMENT, k TEXT UNIQUE, sesion_id TEXT, c TEXT, datos TEXT, eliminada INTEGER NOT NULL DEFAULT 0)',
        'CREATE INDEX IF NOT EXISTS ix_lineas_sesion ON lineas (sesion_id)',
        'CREATE TABLE IF NOT EXISTS ajustes (id TEXT PRIMARY KEY, creado TEXT, datos TEXT)',
        'CREATE TABLE IF NOT EXISTS salida_planilla (id INTEGER PRIMARY KEY AUTOINCREMENT, tipo TEXT, k TEXT, payload TEXT, creado TEXT, intentos INTEGER NOT NULL DEFAULT 0, ultimo_error TEXT, enviado_el TEXT)',
        'CREATE INDEX IF NOT EXISTS ix_salida_pendiente ON salida_planilla (enviado_el)',
        'CREATE TABLE IF NOT EXISTS sync_estado (clave TEXT PRIMARY KEY, valor TEXT)',
    ],
    2 => [
        'DROP TABLE IF EXISTS articulos_carga', // el maestro ya no se carga desde la web
    ],
    3 => [
        // Detalle de cada lectura de la planilla con cambios: qué línea entró, cambió o salió, antes y después.
        'CREATE TABLE IF NOT EXISTS lectura_cambios (imp_id TEXT NOT NULL, tipo TEXT NOT NULL, k TEXT, c TEXT, antes TEXT, despues TEXT)',
        'CREATE INDEX IF NOT EXISTS ix_lectura_cambios_imp ON lectura_cambios (imp_id)',
    ],
    4 => [
        // Cada informe de existencias completo, tal como se cargó. Arranca con el vigente.
        'CREATE TABLE IF NOT EXISTS existencias_items (imp_id TEXT NOT NULL, c TEXT, d TEXT, u TEXT, x REAL, co REAL, p REAL, cl TEXT)',
        'CREATE INDEX IF NOT EXISTS ix_existencias_items_imp ON existencias_items (imp_id)',
        "INSERT INTO existencias_items (imp_id, c, d, u, x, co, p, cl)
            SELECT m.imp, a.c, a.d, a.u, a.x, a.co, a.p, a.cl
            FROM articulos a, (SELECT json_extract(valor, '$.importacion') AS imp FROM sync_estado WHERE clave = 'maestro') m
            WHERE m.imp IS NOT NULL AND m.imp <> ''",
        "UPDATE importaciones SET datos = json_set(datos, '$.completo', json('true'))
            WHERE id = (SELECT json_extract(valor, '$.importacion') FROM sync_estado WHERE clave = 'maestro')",
    ],
];

$pdo = db();
$actual = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
foreach ($pasos as $version => $sentencias) {
    if ($version <= $actual) {
        continue;
    }
    tx(function (PDO $pdo) use ($sentencias, $version) {
        foreach ($sentencias as $sql) {
            $pdo->exec($sql);
        }
        $pdo->exec('PRAGMA user_version = ' . $version);
    });
    echo "Migración $version aplicada\n";
}
echo 'Base en versión ' . (int) $pdo->query('PRAGMA user_version')->fetchColumn() . "\n";
