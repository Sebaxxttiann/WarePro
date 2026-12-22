<?php
/**
 * API de Módulos de bodega. Respuestas: {success, ...} o {success:false, message}.
 *
 * Todos:            datos, buscar_producto, guardar_modulo, vaciar_modulo, ultima_actualizacion
 * Administradores:  guardar_bodega, eliminar_bodega, ordenar_bodegas, guardar_layout
 */
require_once '../../core/config.php';
verificarLogin();
require_once '../../core/bodega.php';
date_default_timezone_set('America/Bogota');
header('Content-Type: application/json; charset=utf-8');

$op = (int)getOperacionActiva();
$yo = (int)$_SESSION['usuario_id'];
$accion = $_POST['action'] ?? $_GET['action'] ?? '';

function responder(array $data, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function fallar(string $mensaje, int $codigo = 400): void
{
    responder(['success' => false, 'message' => $mensaje], $codigo);
}
function exigirAdmin(): void
{
    if (!mbEsAdmin()) fallar('Solo los administradores pueden cambiar el layout.', 403);
}
function exigirPost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fallar('Método no permitido.', 405);
}

if (!$op) fallar('No hay una operación activa.');

// CSRF en toda escritura (el header.php inyecta X-CSRF-Token en fetch)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && function_exists('csrfToken')) {
    $token = (string)($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $token)) {
        fallar('La sesión de seguridad expiró. Recarga la página e intenta de nuevo.', 403);
    }
}

try {
    mbAsegurarTablas($pdo);
    $pdo->exec("SET time_zone = '-05:00'");
} catch (Throwable $e) {
    error_log('[modulos_bodega] tablas: ' . $e->getMessage());
    fallar('No se pudieron preparar las tablas de módulos.', 500);
}

/** Bodega de esta operación o error. */
function bodegaDeOp(PDO $pdo, int $op, int $id): array
{
    $st = $pdo->prepare("SELECT * FROM mb_bodegas WHERE id = ? AND operacion_id = ?");
    $st->execute([$id, $op]);
    $b = $st->fetch(PDO::FETCH_ASSOC);
    if (!$b) fallar('La bodega no existe en esta operación.', 404);
    return $b;
}

/** Módulo (celda tipo módulo) de esta operación por id. */
function moduloDeOp(PDO $pdo, int $op, int $id): array
{
    $st = $pdo->prepare("SELECT c.*, b.nombre AS bodega FROM mb_celdas c JOIN mb_bodegas b ON b.id = c.bodega_id
                         WHERE c.id = ? AND b.operacion_id = ? AND c.tipo = 'modulo'");
    $st->execute([$id, $op]);
    $m = $st->fetch(PDO::FETCH_ASSOC);
    if (!$m) fallar('El módulo no existe en esta operación.', 404);
    return $m;
}

/** Estado completo de un módulo para pintarlo en el navegador. */
function moduloJson(PDO $pdo, int $id): array
{
    $st = $pdo->prepare("SELECT c.id, c.codigo, c.estado, c.completo, c.estibas_faltantes, c.actualizado_en,
                                u.nombre AS usuario_nombre
                         FROM mb_celdas c LEFT JOIN usuarios u ON u.id = c.actualizado_por WHERE c.id = ?");
    $st->execute([$id]);
    $m = $st->fetch(PDO::FETCH_ASSOC);
    $st = $pdo->prepare("SELECT id_material, material, estado FROM mb_modulo_productos WHERE celda_id = ? ORDER BY orden, id");
    $st->execute([$id]);
    $m['productos'] = $st->fetchAll(PDO::FETCH_ASSOC);
    $m['id'] = (int)$m['id'];
    $m['completo'] = (int)$m['completo'];
    $m['estibas_faltantes'] = $m['estibas_faltantes'] === null ? null : (int)$m['estibas_faltantes'];
    return $m;
}

function registrarActividad(PDO $pdo, int $op, string $codigo, string $accion, int $yo): void
{
    $pdo->prepare("INSERT INTO mb_actividad (operacion_id, codigo, accion, usuario_id, es_admin) VALUES (?, ?, ?, ?, ?)")
        ->execute([$op, $codigo, $accion, $yo, mbEsAdmin() ? 1 : 0]);
}

/** Última actualización hecha por alguien que no es administrador + cuántas hubo hoy. */
function ultimaActividad(PDO $pdo, int $op): array
{
    $st = $pdo->prepare("SELECT a.codigo, a.accion, a.creado_en, u.nombre AS usuario_nombre
                         FROM mb_actividad a LEFT JOIN usuarios u ON u.id = a.usuario_id
                         WHERE a.operacion_id = ? AND a.es_admin = 0 ORDER BY a.id DESC LIMIT 1");
    $st->execute([$op]);
    $ultima = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    $st = $pdo->prepare("SELECT COUNT(*) FROM mb_actividad WHERE operacion_id = ? AND es_admin = 0 AND creado_en >= CURDATE()");
    $st->execute([$op]);
    return ['ultima' => $ultima, 'hoy' => (int)$st->fetchColumn(), 'ahora' => date('Y-m-d H:i:s')];
}

try {
    switch ($accion) {

        // ---------------------------------------------------------------- consulta
        case 'datos': {
            $st = $pdo->prepare("SELECT id, nombre, letra, filas, columnas, inicio_fila, inicio_col, orden
                                 FROM mb_bodegas WHERE operacion_id = ? ORDER BY orden, id");
            $st->execute([$op]);
            $bodegas = $st->fetchAll(PDO::FETCH_ASSOC);
            foreach ($bodegas as &$b) {
                foreach (['id', 'filas', 'columnas', 'orden'] as $k) $b[$k] = (int)$b[$k];
                $b['inicio_fila'] = $b['inicio_fila'] === null ? null : (int)$b['inicio_fila'];
                $b['inicio_col'] = $b['inicio_col'] === null ? null : (int)$b['inicio_col'];
                $b['celdas'] = [];
            }
            unset($b);
            $porId = array_column($bodegas, null, 'id');
            $idx = array_flip(array_keys($porId));

            if ($bodegas) {
                $st = $pdo->prepare("SELECT c.id, c.bodega_id, c.fila, c.col, c.tipo, c.ancho, c.alto, c.codigo, c.clase, c.etiqueta, c.color, c.icono, c.estado, c.completo,
                                            c.estibas_faltantes, c.actualizado_en, u.nombre AS usuario_nombre
                                     FROM mb_celdas c JOIN mb_bodegas b ON b.id = c.bodega_id
                                     LEFT JOIN usuarios u ON u.id = c.actualizado_por
                                     WHERE b.operacion_id = ? ORDER BY c.fila, c.col");
                $st->execute([$op]);
                $celdas = $st->fetchAll(PDO::FETCH_ASSOC);

                $st = $pdo->prepare("SELECT p.celda_id, p.id_material, p.material, p.estado
                                     FROM mb_modulo_productos p JOIN mb_celdas c ON c.id = p.celda_id
                                     JOIN mb_bodegas b ON b.id = c.bodega_id
                                     WHERE b.operacion_id = ? ORDER BY p.orden, p.id");
                $st->execute([$op]);
                $prods = [];
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p) {
                    $cid = (int)$p['celda_id'];
                    unset($p['celda_id']);
                    $prods[$cid][] = $p;
                }
                foreach ($celdas as $c) {
                    $c['id'] = (int)$c['id'];
                    foreach (['fila', 'col', 'ancho', 'alto', 'completo'] as $k) $c[$k] = (int)$c[$k];
                    $c['estibas_faltantes'] = $c['estibas_faltantes'] === null ? null : (int)$c['estibas_faltantes'];
                    $c['productos'] = $prods[$c['id']] ?? [];
                    $bid = (int)$c['bodega_id'];
                    unset($c['bodega_id']);
                    $bodegas[$idx[$bid]]['celdas'][] = $c;
                }
            }
            responder(['success' => true, 'bodegas' => $bodegas, 'actividad' => ultimaActividad($pdo, $op)]);
        }

        case 'ultima_actualizacion':
            responder(['success' => true] + ultimaActividad($pdo, $op));

        case 'buscar_producto': {
            $q = trim((string)($_GET['q'] ?? $_POST['q'] ?? ''));
            if (mb_strlen($q) < 2) responder(['success' => true, 'productos' => []]);
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $st = $pdo->prepare("SELECT id_material, material FROM productos
                                 WHERE id_material LIKE ? OR material LIKE ?
                                 ORDER BY (id_material = ?) DESC, material LIMIT 15");
            $st->execute([$like, $like, $q]);
            responder(['success' => true, 'productos' => $st->fetchAll(PDO::FETCH_ASSOC)]);
        }

        // ---------------------------------------------------------------- módulo
        case 'guardar_modulo': {
            exigirPost();
            $m = moduloDeOp($pdo, $op, (int)($_POST['id'] ?? 0));
            $productos = json_decode((string)($_POST['productos'] ?? '[]'), true);
            if (!is_array($productos)) fallar('Productos inválidos.');
            $bloqueado = ($_POST['bloqueado'] ?? '0') === '1';
            $completo = ($_POST['completo'] ?? '1') === '1';
            $estibas = null;
            if ($productos && !$completo) {
                $estibas = (int)($_POST['estibas'] ?? 0);
                if ($estibas < 1 || $estibas > 9999) fallar('Indica cuántas estibas le caben al módulo.');
            }
            if (!$productos && !$bloqueado) fallar('Agrega al menos un producto o marca el módulo como bloqueado.');
            if (count($productos) > 12) fallar('Máximo 12 productos por módulo.');

            // Los nombres salen de la tabla de productos, no del navegador
            $limpios = [];
            $buscar = $pdo->prepare("SELECT id_material, material FROM productos WHERE id_material = ?");
            foreach ($productos as $p) {
                $sku = trim((string)($p['id_material'] ?? ''));
                $est = (string)($p['estado'] ?? 'normal');
                if ($sku === '' || isset($limpios[$sku])) continue;
                if (!isset(MB_ESTADOS[$est])) $est = 'normal';
                $buscar->execute([$sku]);
                $fila = $buscar->fetch(PDO::FETCH_ASSOC);
                if (!$fila) fallar("El producto $sku no existe.");
                $limpios[$sku] = ['id_material' => $fila['id_material'], 'material' => $fila['material'], 'estado' => $est];
            }

            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM mb_modulo_productos WHERE celda_id = ?")->execute([$m['id']]);
            $ins = $pdo->prepare("INSERT INTO mb_modulo_productos (celda_id, id_material, material, estado, orden) VALUES (?, ?, ?, ?, ?)");
            $i = 0;
            foreach ($limpios as $p) $ins->execute([$m['id'], $p['id_material'], $p['material'], $p['estado'], $i++]);
            $pdo->prepare("UPDATE mb_celdas SET estado = ?, completo = ?, estibas_faltantes = ?, actualizado_en = NOW(), actualizado_por = ? WHERE id = ?")
                ->execute([$bloqueado && !$limpios ? 'bloqueado' : 'normal', $limpios && !$completo ? 0 : 1, $estibas, $yo, $m['id']]);
            registrarActividad($pdo, $op, (string)$m['codigo'], 'guardar', $yo);
            $pdo->commit();
            responder(['success' => true, 'modulo' => moduloJson($pdo, (int)$m['id'])]);
        }

        case 'vaciar_modulo': {
            exigirPost();
            $m = moduloDeOp($pdo, $op, (int)($_POST['id'] ?? 0));
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM mb_modulo_productos WHERE celda_id = ?")->execute([$m['id']]);
            $pdo->prepare("UPDATE mb_celdas SET estado = 'normal', completo = 1, estibas_faltantes = NULL, actualizado_en = NOW(), actualizado_por = ? WHERE id = ?")
                ->execute([$yo, $m['id']]);
            registrarActividad($pdo, $op, (string)$m['codigo'], 'vaciar', $yo);
            $pdo->commit();
            responder(['success' => true, 'modulo' => moduloJson($pdo, (int)$m['id'])]);
        }

        // ---------------------------------------------------------------- layout (administradores)
        case 'guardar_bodega': {
            exigirPost();
            exigirAdmin();
            $id = (int)($_POST['id'] ?? 0);
            $nombre = trim((string)($_POST['nombre'] ?? ''));
            $letra = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['letra'] ?? '')));
            $filas = (int)($_POST['filas'] ?? 8);
            $cols = (int)($_POST['columnas'] ?? 5);
            if ($nombre === '' || mb_strlen($nombre) > 60) fallar('Escribe el nombre de la bodega (máximo 60 letras).');
            if ($letra === '' || strlen($letra) > 4) fallar('La sigla debe tener de 1 a 4 letras o números.');
            if ($filas < 1 || $filas > MB_MAX_LADO || $cols < 1 || $cols > MB_MAX_LADO) fallar('Filas y columnas deben estar entre 1 y ' . MB_MAX_LADO . '.');

            $st = $pdo->prepare("SELECT COUNT(*) FROM mb_bodegas WHERE operacion_id = ? AND letra = ? AND id <> ?");
            $st->execute([$op, $letra, $id]);
            if ($st->fetchColumn()) fallar("Ya hay otra bodega con la sigla $letra.");

            if ($id) {
                $b = bodegaDeOp($pdo, $op, $id);
                if (!isset($_POST['filas'])) $filas = (int)$b['filas'];
                if (!isset($_POST['columnas'])) $cols = (int)$b['columnas'];
                $st = $pdo->prepare("SELECT COUNT(*) FROM mb_celdas WHERE bodega_id = ? AND (fila + alto > ? OR col + ancho > ?)");
                $st->execute([$id, $filas, $cols]);
                if ($st->fetchColumn()) fallar('Hay módulos o pasillos por fuera de ese tamaño. Muévelos antes de achicar la bodega.');
                $dentro = $b['inicio_fila'] !== null && (int)$b['inicio_fila'] < $filas && (int)$b['inicio_col'] < $cols;
                $pdo->prepare("UPDATE mb_bodegas SET nombre = ?, letra = ?, filas = ?, columnas = ?, inicio_fila = ?, inicio_col = ? WHERE id = ?")
                    ->execute([$nombre, $letra, $filas, $cols, $dentro ? $b['inicio_fila'] : null, $dentro ? $b['inicio_col'] : null, $id]);
            } else {
                $st = $pdo->prepare("SELECT COALESCE(MAX(orden), 0) + 1 FROM mb_bodegas WHERE operacion_id = ?");
                $st->execute([$op]);
                $pdo->prepare("INSERT INTO mb_bodegas (operacion_id, nombre, letra, filas, columnas, orden) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$op, $nombre, $letra, $filas, $cols, (int)$st->fetchColumn()]);
                $id = (int)$pdo->lastInsertId();
            }
            responder(['success' => true, 'id' => $id]);
        }

        case 'eliminar_bodega': {
            exigirPost();
            exigirAdmin();
            $b = bodegaDeOp($pdo, $op, (int)($_POST['id'] ?? 0));
            $pdo->prepare("DELETE FROM mb_bodegas WHERE id = ?")->execute([$b['id']]);
            responder(['success' => true]);
        }

        case 'ordenar_bodegas': {
            exigirPost();
            exigirAdmin();
            $ids = array_map('intval', (array)json_decode((string)($_POST['ids'] ?? '[]'), true));
            $up = $pdo->prepare("UPDATE mb_bodegas SET orden = ? WHERE id = ? AND operacion_id = ?");
            foreach ($ids as $i => $id) $up->execute([$i + 1, $id, $op]);
            responder(['success' => true]);
        }

        case 'guardar_layout': {
            exigirPost();
            exigirAdmin();
            $b = bodegaDeOp($pdo, $op, (int)($_POST['bodega_id'] ?? 0));
            $filas = (int)($_POST['filas'] ?? $b['filas']);
            $cols = (int)($_POST['columnas'] ?? $b['columnas']);
            if ($filas < 1 || $filas > MB_MAX_LADO || $cols < 1 || $cols > MB_MAX_LADO) fallar('Filas y columnas deben estar entre 1 y ' . MB_MAX_LADO . '.');
            $celdas = json_decode((string)($_POST['celdas'] ?? '[]'), true);
            $inicio = json_decode((string)($_POST['inicio'] ?? 'null'), true);
            if (!is_array($celdas)) fallar('Layout inválido.');

            $existentes = $pdo->prepare("SELECT id FROM mb_celdas WHERE bodega_id = ?");
            $existentes->execute([$b['id']]);
            $mias = array_map('intval', $existentes->fetchAll(PDO::FETCH_COLUMN));

            $ocupadas = [];
            $codigos = [];
            $limpias = [];
            foreach ($celdas as $c) {
                $f = (int)($c['fila'] ?? -1);
                $k = (int)($c['col'] ?? -1);
                $tipo = in_array($c['tipo'] ?? '', ['modulo', 'pasillo', 'espacio'], true) ? $c['tipo'] : 'modulo';
                $an = $tipo === 'pasillo' ? 1 : (int)($c['ancho'] ?? 1);
                $al = $tipo === 'pasillo' ? 1 : (int)($c['alto'] ?? 1);
                if ($an < 1 || $al < 1 || $an > MB_MAX_TAM || $al > MB_MAX_TAM) fallar('El tamaño de un módulo o espacio debe ser de 1 a ' . MB_MAX_TAM . ' casillas.');
                if ($f < 0 || $k < 0 || $f + $al > $filas || $k + $an > $cols) fallar('Hay un elemento por fuera de la bodega.');
                for ($i = $f; $i < $f + $al; $i++) {
                    for ($j = $k; $j < $k + $an; $j++) {
                        if (isset($ocupadas["$i-$j"])) fallar('Dos elementos quedaron uno encima del otro.');
                        $ocupadas["$i-$j"] = $tipo;
                    }
                }
                $id = (int)($c['id'] ?? 0);
                if ($id && !in_array($id, $mias, true)) $id = 0;
                $codigo = $clase = $etiqueta = $color = $icono = null;
                if ($tipo === 'modulo') {
                    $codigo = strtoupper(trim((string)($c['codigo'] ?? '')));
                    if (!preg_match('/^[A-Z0-9][A-Z0-9\-]{0,11}$/', $codigo)) fallar('Cada módulo necesita un código de hasta 12 letras o números (ej: B7).');
                    if (isset($codigos[$codigo])) fallar("El código $codigo está repetido.");
                    $codigos[$codigo] = true;
                    $clase = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string)($c['clase'] ?? '')), 0, 3)) ?: null;
                } elseif ($tipo === 'espacio') {
                    $etiqueta = trim((string)($c['etiqueta'] ?? ''));
                    if ($etiqueta === '' || mb_strlen($etiqueta) > 40) fallar('Cada espacio necesita un nombre de hasta 40 letras (ej: Jaula PNC).');
                    $color = strtolower((string)($c['color'] ?? ''));
                    if (!preg_match('/^#[0-9a-f]{6}$/', $color)) $color = '#6b7280';
                    $icono = (string)($c['icono'] ?? '');
                    if (!in_array($icono, MB_ICONOS, true)) $icono = '';
                    $icono = $icono ?: null;
                }
                $limpias[] = compact('id', 'f', 'k', 'tipo', 'an', 'al', 'codigo', 'clase', 'etiqueta', 'color', 'icono');
            }
            $ini = null;
            if (is_array($inicio) && count($inicio) === 2) {
                [$f, $k] = array_map('intval', $inicio);
                if ($f < 0 || $f >= $filas || $k < 0 || $k >= $cols) fallar('El inicio quedó por fuera de la bodega.');
                if (isset($ocupadas["$f-$k"]) && $ocupadas["$f-$k"] !== 'pasillo') {
                    fallar('El inicio debe ir en una casilla libre o en un pasillo.');
                }
                $ini = [$f, $k];
            }

            // El código no se puede repetir en otra bodega de la operación
            if ($codigos) {
                $marcas = implode(',', array_fill(0, count($codigos), '?'));
                $st = $pdo->prepare("SELECT c.codigo, b.nombre FROM mb_celdas c JOIN mb_bodegas b ON b.id = c.bodega_id
                                     WHERE b.operacion_id = ? AND b.id <> ? AND c.codigo IN ($marcas) LIMIT 1");
                $st->execute(array_merge([$op, $b['id']], array_keys($codigos)));
                if ($r = $st->fetch(PDO::FETCH_ASSOC)) fallar("El código {$r['codigo']} ya existe en {$r['nombre']}.");
            }

            $pdo->beginTransaction();
            $conservar = array_filter(array_column($limpias, 'id'));
            $borrar = array_diff($mias, $conservar);
            if ($borrar) {
                $pdo->prepare("DELETE FROM mb_celdas WHERE bodega_id = ? AND id IN (" . implode(',', array_map('intval', $borrar)) . ")")
                    ->execute([$b['id']]);
            }
            // Se mueven primero a posiciones temporales para poder intercambiar casillas sin chocar
            if ($conservar) {
                $pdo->prepare("UPDATE mb_celdas SET fila = -id, col = -1 WHERE bodega_id = ? AND id IN (" . implode(',', array_map('intval', $conservar)) . ")")
                    ->execute([$b['id']]);
            }
            $up = $pdo->prepare("UPDATE mb_celdas SET fila = ?, col = ?, tipo = ?, ancho = ?, alto = ?, codigo = ?, clase = ?, etiqueta = ?, color = ?, icono = ? WHERE id = ? AND bodega_id = ?");
            $ins = $pdo->prepare("INSERT INTO mb_celdas (bodega_id, fila, col, tipo, ancho, alto, codigo, clase, etiqueta, color, icono) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($limpias as $c) {
                $v = [$c['f'], $c['k'], $c['tipo'], $c['an'], $c['al'], $c['codigo'], $c['clase'], $c['etiqueta'], $c['color'], $c['icono']];
                if ($c['id']) $up->execute(array_merge($v, [$c['id'], $b['id']]));
                else $ins->execute(array_merge([$b['id']], $v));
            }
            // Solo los módulos guardan productos
            $pdo->prepare("DELETE p FROM mb_modulo_productos p JOIN mb_celdas c ON c.id = p.celda_id WHERE c.bodega_id = ? AND c.tipo <> 'modulo'")
                ->execute([$b['id']]);
            $pdo->prepare("UPDATE mb_bodegas SET filas = ?, columnas = ?, inicio_fila = ?, inicio_col = ? WHERE id = ?")
                ->execute([$filas, $cols, $ini[0] ?? null, $ini[1] ?? null, $b['id']]);
            $pdo->commit();
            responder(['success' => true]);
        }

        default:
            fallar('Acción no válida.');
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[modulos_bodega] ' . $accion . ': ' . $e->getMessage());
    fallar('Ocurrió un error en el servidor. Intenta de nuevo.', 500);
}
