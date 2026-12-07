<?php
/**
 * Curtir / descurtir uma foto (chamado via fetch, sem recarregar a página).
 * Recebe por POST: id (int) e acao ("curtir" ou "descurtir").
 * Responde em JSON: { ok: true, curtidas: N }
 */

require __DIR__ . '/config.php';

ini_set('display_errors', '0');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder_json(['ok' => false, 'erro' => 'Método não permitido.'], 405);
}

if (evento_encerrado()) {
    responder_json(['ok' => false, 'erro' => 'O mural está encerrado e não aceita mais alterações.'], 403);
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$acao = $_POST['acao'] ?? '';

if ($id === false || $id === null || !in_array($acao, ['curtir', 'descurtir'], true)) {
    responder_json(['ok' => false, 'erro' => 'Requisição inválida.'], 400);
}

try {
    $mysqli = conectar();

    // Atualização atômica: nunca fica negativo e não perde curtidas simultâneas.
    $sql = $acao === 'curtir'
        ? 'UPDATE fotos SET curtidas = curtidas + 1 WHERE id = ?'
        : 'UPDATE fotos SET curtidas = IF(curtidas > 0, curtidas - 1, 0) WHERE id = ?';

    $atualiza = $mysqli->prepare($sql);
    $atualiza->bind_param('i', $id);
    $atualiza->execute();
    $atualiza->close();

    $consulta = $mysqli->prepare('SELECT curtidas FROM fotos WHERE id = ?');
    $consulta->bind_param('i', $id);
    $consulta->execute();
    $consulta->bind_result($curtidas);
    $encontrou = $consulta->fetch();
    $consulta->close();

    if (!$encontrou) {
        responder_json(['ok' => false, 'erro' => 'Foto não encontrada.'], 404);
    }

    responder_json(['ok' => true, 'curtidas' => (int) $curtidas]);
} catch (Throwable $e) {
    $erro = DEBUG ? $e->getMessage() : 'Não foi possível registrar a curtida agora.';
    responder_json(['ok' => false, 'erro' => $erro], 500);
}
