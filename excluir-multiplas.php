<?php
/** Exclui fotos selecionadas ou todas de um autor, sempre com a senha configurada. */
require __DIR__ . '/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') responder_json(['ok' => false, 'erro' => 'Método não permitido.'], 405);
if (evento_encerrado()) responder_json(['ok' => false, 'erro' => 'O prazo de exclusão terminou.'], 403);
$senha = (string) ($_POST['senha'] ?? '');
$autor = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($_POST['autor'] ?? ''))) ?? '');
$ids = [];
if (isset($_POST['ids'])) {
    $entrada = json_decode((string) $_POST['ids'], true);
    if (!is_array($entrada)) responder_json(['ok' => false, 'erro' => 'Seleção inválida.'], 422);
    foreach ($entrada as $valor) {
        $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null) responder_json(['ok' => false, 'erro' => 'Seleção inválida.'], 422);
        $ids[] = (int) $id;
    }
    $ids = array_values(array_unique($ids));
}
if ($senha === '' || strlen($senha) > 255 || (($autor === '') === empty($ids)) || count($ids) > 500) {
    responder_json(['ok' => false, 'erro' => 'Informe a senha e selecione um autor ou até 500 fotos.'], 422);
}

try {
    $mysqli = conectar();
    $consultaSenha = $mysqli->prepare("SELECT valor FROM configuracoes WHERE chave = 'senha_exclusao_hash' LIMIT 1");
    $consultaSenha->execute();
    $hash = $consultaSenha->get_result()->fetch_assoc();
    $consultaSenha->close();
    if (!$hash) responder_json(['ok' => false, 'erro' => 'A exclusão ainda não foi configurada. Avise a organização.'], 503);
    if (!password_verify($senha, $hash['valor'])) responder_json(['ok' => false, 'erro' => 'Senha incorreta.'], 403);

    $mysqli->begin_transaction();
    try {
        if ($autor !== '') {
            $consulta = $mysqli->prepare('SELECT id, arquivo FROM fotos WHERE autor = ? FOR UPDATE');
            $consulta->bind_param('s', $autor);
        } else {
            $listaIds = implode(',', $ids); // IDs validados como inteiros positivos acima.
            $consulta = $mysqli->prepare("SELECT id, arquivo FROM fotos WHERE id IN ($listaIds) FOR UPDATE");
        }
        $consulta->execute();
        $fotos = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
        $consulta->close();
        if (!$fotos) {
            $mysqli->rollback();
            responder_json(['ok' => false, 'erro' => 'Nenhuma foto correspondente foi encontrada.'], 404);
        }
        if (evento_encerrado()) {
            $mysqli->rollback();
            responder_json(['ok' => false, 'erro' => 'O prazo de exclusão terminou.'], 403);
        }
        $idsRemover = array_map(static fn(array $foto): int => (int) $foto['id'], $fotos);
        $listaIdsRemover = implode(',', $idsRemover); // IDs vêm do resultado do banco.
        $remover = $mysqli->prepare("DELETE FROM fotos WHERE id IN ($listaIdsRemover)");
        $remover->execute();
        $remover->close();
        $mysqli->commit();
    } catch (Throwable $e) {
        $mysqli->rollback();
        throw $e;
    }

    foreach ($fotos as $foto) {
        $arquivo = (string) $foto['arquivo'];
        if ($arquivo !== basename($arquivo)) {
            error_log('Arquivo de publicação com caminho inválido para o id ' . (int) $foto['id']);
            continue;
        }
        $caminho = UPLOAD_DIR . DIRECTORY_SEPARATOR . $arquivo;
        if (is_file($caminho) && !unlink($caminho)) error_log('Não foi possível remover o arquivo da publicação ' . (int) $foto['id']);
    }
    responder_json(['ok' => true, 'removidas' => count($fotos)]);
} catch (Throwable $e) {
    error_log('Falha ao excluir fotos em lote: ' . $e->getMessage());
    responder_json(['ok' => false, 'erro' => DEBUG ? $e->getMessage() : 'Não foi possível excluir as fotos agora.'], 500);
}
