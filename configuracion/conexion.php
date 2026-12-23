<?php

require_once __DIR__ . '/bootstrap.php';

class Conectar
{
    protected $conexion_bd;

    protected function conectar_bd(): PDO
    {
        $host = api_env_required('DB_HOST');
        $dbname = api_env_required('DB_NAME');
        $user = api_env_required('DB_USER');
        $pass = api_env_required('DB_PASS', true);

        $dsn = sprintf(
            'mysql:host=%s;port=3306;dbname=%s;charset=utf8mb4',
            $host,
            $dbname
        );

        $this->conexion_bd = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        return $this->conexion_bd;
    }

    public function establecer_codificacion(): void
    {
        $this->conexion_bd->exec("SET NAMES utf8mb4");
    }
}
