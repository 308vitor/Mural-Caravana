<?php
/** Registra ou remove uma curtida identificada por nome. */

require __DIR__ . '/config.php';
ini_set('display_errors', '0');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder_json(['ok' => false, 'erro' => 'Método não permitido.'], 405);
}
if (evento_encerrado()) {
    responder_json(['ok' => false, 'erro' => 'O mural está encerrado e não aceita mais alterações.'], 403);
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$acao = (string) ($_POST['acao'] ?? '');
$nome = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($_POST['nome'] ?? ''))) ?? '');
$tamanho = function_exists('mb_strlen') ? mb_strlen($nome, 'UTF-8') : (preg_match_all('/./us', $nome, $m) ?: 0);
if ($id === false || $id === null || !in_array($acao, ['curtir', 'descurtir'], true)
    || $tamanho < 2 || $tamanho > 60 || !preg_match('/^[\p{L}\p{M}0-9 .\'-]+$/u', $nome)) {
    responder_json(['ok' => false, 'erro' => 'Informe um nome válido e uma ação de curtida.'], 422);
}

try {
    $mysqli = conectar();
    $mysqli->begin_transaction();
    try {
        $foto = $mysqli->prepare('SELECT id FROM fotos WHERE id = ? FOR UPDATE');
        $foto->bind_param('i', $id);
        $foto->execute();
        $existe = $foto->get_result()->fetch_assoc();
        $foto->close();
        if (!$existe) {
            $mysqli->rollback();
            responder_json(['ok' => false, 'erro' => 'Foto não encontrada.'], 404);
        }
        if (evento_encerrado()) {
            $mysqli->rollback();
            responder_json(['ok' => false, 'erro' => 'O mural está encerrado e não aceita mais alterações.'], 403);
        }

        if ($acao === 'curtir') {
            $salvar = $mysqli->prepare('INSERT IGNORE INTO curtidas_nomes (foto_id, nome) VALUES (?, ?)');
            $salvar->bind_param('is', $id, $nome);
            $salvar->execute();
            $novaCurtida = $salvar->affected_rows === 1;
            $salvar->close();
            if ($novaCurtida) {
                $alterar = $mysqli->prepare('UPDATE fotos SET curtidas = curtidas + 1 WHERE id = ?');
                $alterar->bind_param('i', $id);
                $alterar->execute();
                $alterar->close();
            }
        } else {
            $remover = $mysqli->prepare('DELETE FROM curtidas_nomes WHERE foto_id = ? AND nome = ?');
            $remover->bind_param('is', $id, $nome);
            $remover->execute();
            $removeuNome = $remover->affected_rows === 1;
            $remover->close();
            // Se for uma curtida antiga e anônima, mantém o comportamento de descurtir.
            $alterar = $mysqli->prepare('UPDATE fotos SET curtidas = IF(curtidas > 0, curtidas - 1, 0) WHERE id = ?');
            $alterar->bind_param('i', $id);
            $alterar->execute();
            $alterar->close();
        }

        $consulta = $mysqli->prepare('SELECT curtidas FROM fotos WHERE id = ?');
        $consulta->bind_param('i', $id);
        $consulta->execute();
        $consulta->bind_result($curtidas);
        $consulta->fetch();
        $consulta->close();
        $mysqli->commit();
    } catch (Throwable $e) {
        $mysqli->rollback();
        throw $e;
    }

    responder_json(['ok' => true, 'curtidas' => (int) $curtidas, 'curtido' => $acao === 'curtir']);
} catch (Throwable $e) {
    responder_json(['ok' => false, 'erro' => DEBUG ? $e->getMessage() : 'Não foi possível registrar a curtida agora.'], 500);
}
