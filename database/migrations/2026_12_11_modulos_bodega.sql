-- Módulos de bodega por operación: cada CD arma su propio layout.
-- (core/bodega.php también crea estas tablas si no existen)

CREATE TABLE IF NOT EXISTS mb_bodegas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    operacion_id INT NOT NULL,
    nombre VARCHAR(60) NOT NULL,
    letra VARCHAR(4) NOT NULL,
    filas TINYINT UNSIGNED NOT NULL DEFAULT 8,
    columnas TINYINT UNSIGNED NOT NULL DEFAULT 5,
    inicio_fila TINYINT UNSIGNED NULL,
    inicio_col TINYINT UNSIGNED NULL,
    orden INT NOT NULL DEFAULT 0,
    creado_en TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_op (operacion_id, orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mb_celdas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bodega_id INT NOT NULL,
    fila INT NOT NULL,
    col INT NOT NULL,
    tipo ENUM('modulo','pasillo','espacio') NOT NULL DEFAULT 'modulo',
    ancho TINYINT UNSIGNED NOT NULL DEFAULT 1,
    alto TINYINT UNSIGNED NOT NULL DEFAULT 1,
    codigo VARCHAR(12) NULL,
    clase VARCHAR(3) NULL,
    etiqueta VARCHAR(40) NULL,
    color CHAR(7) NULL,
    icono VARCHAR(30) NULL,
    estado ENUM('normal','bloqueado') NOT NULL DEFAULT 'normal',
    completo TINYINT(1) NOT NULL DEFAULT 1,
    estibas_faltantes INT NULL,
    actualizado_en DATETIME NULL,
    actualizado_por INT NULL,
    UNIQUE KEY uq_pos (bodega_id, fila, col),
    CONSTRAINT fk_mb_celda_bodega FOREIGN KEY (bodega_id) REFERENCES mb_bodegas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mb_modulo_productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    celda_id INT NOT NULL,
    id_material VARCHAR(20) NOT NULL,
    material VARCHAR(255) NOT NULL,
    estado ENUM('normal','gasto','bloqueado') NOT NULL DEFAULT 'normal',
    orden TINYINT NOT NULL DEFAULT 0,
    KEY idx_celda (celda_id),
    CONSTRAINT fk_mb_prod_celda FOREIGN KEY (celda_id) REFERENCES mb_celdas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mb_actividad (
    id INT AUTO_INCREMENT PRIMARY KEY,
    operacion_id INT NOT NULL,
    codigo VARCHAR(12) NOT NULL,
    accion VARCHAR(20) NOT NULL,
    usuario_id INT NULL,
    es_admin TINYINT(1) NOT NULL DEFAULT 0,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_op_fecha (operacion_id, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
