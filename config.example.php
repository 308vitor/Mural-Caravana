<?php
/**
 * Copie este arquivo para config.php e ajuste as credenciais do MySQL.
 */

date_default_timezone_set('America/Sao_Paulo');

const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'mural_evento';
const DB_USER = 'root';
const DB_PASS = '';

const DEBUG = false;
const ENCERRAMENTO_ENVIOS = '2026-12-17 00:00:00';

const UPLOAD_DIR     = __DIR__ . '/uploads';
const UPLOAD_URL     = 'uploads';
const LARGURA_MAXIMA = 1280;
const QUALIDADE_JPEG = 80;

function conectar(): mysqli
{
    static $mysqli = null;

    if ($mysqli === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        $mysqli->set_charset('utf8mb4');
        $mysqli->query("SET time_zone = '-03:00'");
    }

    return $mysqli;
}

function timestamp_encerramento(): int
{
    $limite = new DateTimeImmutable(ENCERRAMENTO_ENVIOS, new DateTimeZone('America/Sao_Paulo'));
    return $limite->getTimestamp();
}

function evento_encerrado(): bool
{
    return time() >= timestamp_encerramento();
}

function h($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function responder_json(array $dados, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}
