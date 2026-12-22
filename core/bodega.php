<?php
/**
 * Módulos de bodega: cada operación arma el layout de sus bodegas.
 * Administradores: crean bodegas y ubican módulos / pasillos / inicio.
 * Todos los de la operación: actualizan lo que hay en cada módulo.
 */

const MB_ROLES_ADMIN = ['super_admin', 'admin'];
const MB_ESTADOS = ['normal' => 'En espera', 'gasto' => 'Disponible para gasto', 'bloqueado' => 'Bloqueado'];
const MB_MAX_LADO = 40;   // máximo de filas / columnas por bodega
const MB_MAX_TAM = 12;    // máximo de casillas de ancho / alto de un módulo o espacio
// Íconos permitidos para los espacios que no son módulos (jaulas, zonas seguras…)
const MB_ICONOS = ['', 'fa-dungeon', 'fa-shield-halved', 'fa-triangle-exclamation', 'fa-battery-full', 'fa-fire-extinguisher',
    'fa-truck-ramp-box', 'fa-toilet', 'fa-building', 'fa-box-open', 'fa-recycle', 'fa-ban', 'fa-door-open', 'fa-dolly',
    'fa-pallet', 'fa-boxes-stacked', 'fa-kit-medical', 'fa-square'];

function mbEsAdmin(): bool
{
    return in_array($_SESSION['cargo'] ?? '', MB_ROLES_ADMIN, true);
}

/** Crea las tablas la primera vez (misma definición que la migración 2026_12_11_modulos_bodega.sql). */
function mbAsegurarTablas(PDO $pdo): void
{
    static $listo = false;
    if ($listo) return;
    $listo = true;
    if ($pdo->query("SHOW TABLES LIKE 'mb_actividad'")->fetchColumn()) return;
    $sql = file_get_contents(__DIR__ . '/../database/migrations/2026_12_11_modulos_bodega.sql');
    foreach (array_filter(array_map('trim', explode(';', preg_replace('/^--.*$/m', '', $sql)))) as $q) {
        $pdo->exec($q);
    }
}
