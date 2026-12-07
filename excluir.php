<?php
/**
 * Exclui uma publicação e seu arquivo antes do encerramento do evento.
 */

require __DIR__ . '/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder_json(['ok' => false, 'erro' => 'Método não permitido.'], 405);
}

if (evento_encerrado()) {
    responder_json(['ok' => false, 'erro' => 'O prazo de exclusão terminou.'], 403);
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$senha = (string) ($_POST['senha'] ?? '');

if ($id === false || $id === null || $id < 1 || $senha === '' || strlen($senha) > 255) {
    responder_json(['ok' => false, 'erro' => 'Informe uma publicação e a senha de exclusão.'], 422);
}

try {
    $mysqli = conectar();
    $consultaSenha = $mysqli->prepare(
        "SELECT valor FROM configuracoes WHERE chave = 'senha_exclusao_hash' LIMIT 1"
    );
    $consultaSenha->execute();
    $resultadoSenha = $consultaSenha->get_result();
    $registroSenha = $resultadoSenha->fetch_assoc();
    $consultaSenha->close();

    if (!$registroSenha) {
        responder_json(['ok' => false, 'erro' => 'A exclusão ainda não foi configurada. Avise a organização.'], 503);
    }

    if (!password_verify($senha, $registroSenha['valor'])) {
        responder_json(['ok' => false, 'erro' => 'Senha incorreta.'], 403);
    }

    $mysqli->begin_transaction();
    try {
        $consultaFoto = $mysqli->prepare('SELECT arquivo FROM fotos WHERE id = ? FOR UPDATE');
        $consultaFoto->bind_param('i', $id);
        $consultaFoto->execute();
        $resultadoFoto = $consultaFoto->get_result();
        $foto = $resultadoFoto->fetch_assoc();
        $consultaFoto->close();

        if (!$foto) {
            $mysqli->rollback();
            responder_json(['ok' => false, 'erro' => 'Publicação não encontrada.'], 404);
        }

        if (evento_encerrado()) {
            $mysqli->rollback();
            responder_json(['ok' => false, 'erro' => 'O prazo de exclusão terminou.'], 403);
        }

        $remover = $mysqli->prepare('DELETE FROM fotos WHERE id = ?');
        $remover->bind_param('i', $id);
        $remover->execute();
        $remover->close();
        $mysqli->commit();
    } catch (Throwable $e) {
        $mysqli->rollback();
        throw $e;
    }

    $arquivo = $foto['arquivo'];
    if ($arquivo !== basename($arquivo)) {
        error_log('Arquivo de publicação com caminho inválido para o id ' . $id);
        responder_json(['ok' => false, 'erro' => 'A publicação foi removida, mas o arquivo não pôde ser limpo. Avise a organização.'], 500);
    }

    $caminho = UPLOAD_DIR . DIRECTORY_SEPARATOR . $arquivo;
    if (is_file($caminho) && !unlink($caminho)) {
        error_log('Não foi possível remover o arquivo de publicação do id ' . $id);
        responder_json(['ok' => false, 'erro' => 'A publicação foi removida, mas o arquivo não pôde ser limpo. Avise a organização.'], 500);
    }

    responder_json(['ok' => true]);
} catch (Throwable $e) {
    error_log('Falha ao excluir publicação: ' . $e->getMessage());
    responder_json([
        'ok' => false,
        'erro' => DEBUG ? $e->getMessage() : 'Não foi possível excluir a publicação agora. Tente novamente.',
    ], 500);
}
