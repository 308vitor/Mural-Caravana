<?php
/**
 * Configura a senha de exclusão sem armazenar a senha em arquivos do projeto.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/config.php';

echo "Digite a senha de exclusao: ";
$senha = trim((string) fgets(STDIN));
if ($senha === '' || strlen($senha) > 255) {
    fwrite(STDERR, "A senha deve ter entre 1 e 255 bytes.\n");
    exit(1);
}

try {
    $mysqli = conectar();
    $consulta = $mysqli->prepare(
        "SELECT 1 FROM configuracoes WHERE chave = 'senha_exclusao_hash' LIMIT 1"
    );
    $consulta->execute();
    $jaConfigurada = $consulta->get_result()->fetch_row() !== null;
    $consulta->close();

    if ($jaConfigurada) {
        fwrite(STDERR, "A senha de exclusao ja esta configurada. Nenhuma alteracao foi feita.\n");
        exit(1);
    }

    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $salvar = $mysqli->prepare(
        "INSERT INTO configuracoes (chave, valor) VALUES ('senha_exclusao_hash', ?)"
    );
    $salvar->bind_param('s', $hash);
    $salvar->execute();
    $salvar->close();
    unset($senha, $hash);

    echo "Hash da senha de exclusao salvo no banco.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Falha ao configurar senha: ' . $e->getMessage() . "\n");
    exit(1);
}
