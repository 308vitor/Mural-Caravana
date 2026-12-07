<?php
/** Retorna os nomes públicos de quem curtiu uma foto. */
require __DIR__ . '/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') responder_json(['ok' => false, 'erro' => 'Método não permitido.'], 405);
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) responder_json(['ok' => false, 'erro' => 'Foto inválida.'], 422);

try {
    $mysqli = conectar();
    $consulta = $mysqli->prepare('SELECT nome FROM curtidas_nomes WHERE foto_id = ? ORDER BY nome');
    $consulta->bind_param('i', $id);
    $consulta->execute();
    $curtidas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
    $consulta->close();

    responder_json(['ok' => true, 'curtidas' => array_column($curtidas, 'nome')]);
} catch (Throwable $e) {
    responder_json(['ok' => false, 'erro' => DEBUG ? $e->getMessage() : 'Não foi possível carregar os votos.'], 500);
}
