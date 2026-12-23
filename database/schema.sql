CREATE TABLE IF NOT EXISTS usuarios (
    cedula VARCHAR(20) NOT NULL PRIMARY KEY,
    llave VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clientes (
    cedula VARCHAR(20) NOT NULL PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    telefono VARCHAR(30) NULL,
    correo VARCHAR(254) NULL,
    direccion VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS proveedor (
    cedula VARCHAR(20) NOT NULL PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    telefono VARCHAR(30) NULL,
    correo VARCHAR(254) NULL,
    direccion VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categoria (
    id INT UNSIGNED NOT NULL PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO usuarios (cedula, llave, password_hash)
VALUES (
    '1000000001',
    'demo-only-encryption-key-not-for-production',
    '$2y$10$h9HFhhJ/plunO/oJfQenc.4Yh7SMZBixQYfq14z2iyfbeba/f5tEe'
);

INSERT IGNORE INTO clientes (cedula, nombre, telefono, correo, direccion)
VALUES ('2000000001', 'Cliente de demostración', '555-0101', 'cliente@example.test', 'Dirección ficticia');

INSERT IGNORE INTO proveedor (cedula, nombre, telefono, correo, direccion)
VALUES ('3000000001', 'Proveedor de demostración', '555-0102', 'proveedor@example.test', 'Dirección ficticia');

INSERT IGNORE INTO categoria (id, nombre)
VALUES (1, 'Categoría de demostración');
