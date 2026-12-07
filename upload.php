<?php
/**
 * Recebe a foto enviada pelo participante.
 *  - bloqueia envios depois do prazo (ENCERRAMENTO_ENVIOS)
 *  - padroniza o nome (Iniciais Maiúsculas)
 *  - corrige a rotação de fotos de celular (EXIF)
 *  - redimensiona para no máximo 1280px de largura e salva em JPEG qualidade 80
 *  - grava no banco e responde em JSON
 */

require __DIR__ . '/config.php';

ini_set('display_errors', '0');
ini_set('memory_limit', '512M');
@set_time_limit(90);

function padronizar_nome_sem_mb(string $nome): string
{
    $letrasAcentuadas = [
        'À' => 'à', 'Á' => 'á', 'Â' => 'â', 'Ã' => 'ã', 'Ä' => 'ä', 'Å' => 'å',
        'Æ' => 'æ', 'Ç' => 'ç', 'È' => 'è', 'É' => 'é', 'Ê' => 'ê', 'Ë' => 'ë',
        'Ì' => 'ì', 'Í' => 'í', 'Î' => 'î', 'Ï' => 'ï', 'Ð' => 'ð', 'Ñ' => 'ñ',
        'Ò' => 'ò', 'Ó' => 'ó', 'Ô' => 'ô', 'Õ' => 'õ', 'Ö' => 'ö', 'Ø' => 'ø',
        'Ù' => 'ù', 'Ú' => 'ú', 'Û' => 'û', 'Ü' => 'ü', 'Ý' => 'ý', 'Þ' => 'þ',
    ];
    $nome = ucwords(
        strtr(strtolower($nome), $letrasAcentuadas),
        " \t\n\r\0\x0B.-'"
    );
    $letrasMaiusculas = array_flip($letrasAcentuadas);

    return preg_replace_callback(
        '/(^|[\s\p{P}])([\p{L}])/u',
        static function (array $partes) use ($letrasMaiusculas): string {
            $letra = $partes[2];
            return $partes[1] . ($letrasMaiusculas[$letra] ?? strtoupper($letra));
        },
        $nome
    ) ?? $nome;
}

function extensao_imagem(int $tipo): ?string
{
    switch ($tipo) {
        case IMAGETYPE_JPEG:
            return 'jpg';
        case IMAGETYPE_PNG:
            return 'png';
        case IMAGETYPE_GIF:
            return 'gif';
        case IMAGETYPE_WEBP:
            return 'webp';
        case IMAGETYPE_BMP:
            return 'bmp';
    }

    if (defined('IMAGETYPE_AVIF') && $tipo === constant('IMAGETYPE_AVIF')) {
        return 'avif';
    }

    return null;
}

/** Lê a orientação EXIF (1-8) direto dos bytes do JPEG, sem depender da extensão exif. */
function orientacao_exif(string $arquivo): int
{
    $fh = @fopen($arquivo, 'rb');
    if (!$fh) {
        return 1;
    }
    $dados = (string) fread($fh, 131072);
    fclose($fh);

    $len = strlen($dados);
    if ($len < 12 || substr($dados, 0, 2) !== "\xFF\xD8") {
        return 1;
    }

    $pos = 2;
    while ($pos + 4 <= $len) {
        if ($dados[$pos] !== "\xFF") {
            break;
        }
        $marcador = ord($dados[$pos + 1]);
        if ($marcador === 0xDA || $marcador === 0xD9) { // início dos dados da imagem / fim
            break;
        }
        $tamanho = (ord($dados[$pos + 2]) << 8) | ord($dados[$pos + 3]);

        if ($marcador === 0xE1 && substr($dados, $pos + 4, 6) === "Exif\0\0") {
            $tiff = $pos + 10;
            $ordem = substr($dados, $tiff, 2);
            if ($ordem !== 'II' && $ordem !== 'MM') {
                return 1;
            }
            $little = $ordem === 'II';

            $u16 = function (int $o) use ($dados, $len, $little): int {
                if ($o < 0 || $o + 2 > $len) {
                    return 0;
                }
                return unpack($little ? 'v' : 'n', substr($dados, $o, 2))[1];
            };
            $u32 = function (int $o) use ($dados, $len, $little): int {
                if ($o < 0 || $o + 4 > $len) {
                    return 0;
                }
                return unpack($little ? 'V' : 'N', substr($dados, $o, 4))[1];
            };

            $ifd = $tiff + $u32($tiff + 4);
            $entradas = $u16($ifd);
            for ($i = 0; $i < $entradas && $i < 64; $i++) {
                $entrada = $ifd + 2 + $i * 12;
                if ($u16($entrada) === 0x0112) {
                    $valor = $u16($entrada + 8);
                    return $valor >= 1 && $valor <= 8 ? $valor : 1;
                }
            }
            return 1;
        }

        $pos += 2 + $tamanho;
    }

    return 1;
}

/** Aplica a orientação EXIF numa imagem já reduzida. */
function aplicar_orientacao($img, int $orientacao)
{
    switch ($orientacao) {
        case 2:
            imageflip($img, IMG_FLIP_HORIZONTAL);
            return $img;
        case 3:
            return imagerotate($img, 180, 0) ?: $img;
        case 4:
            imageflip($img, IMG_FLIP_VERTICAL);
            return $img;
        case 5:
            imageflip($img, IMG_FLIP_HORIZONTAL);
            return imagerotate($img, 90, 0) ?: $img;
        case 6:
            return imagerotate($img, 270, 0) ?: $img;
        case 7:
            imageflip($img, IMG_FLIP_HORIZONTAL);
            return imagerotate($img, 270, 0) ?: $img;
        case 8:
            return imagerotate($img, 90, 0) ?: $img;
        default:
            return $img;
    }
}

/* ------------------------------------------------------------
 * Validações iniciais
 * ---------------------------------------------------------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder_json(['ok' => false, 'erro' => 'Método não permitido.'], 405);
}

// Bloqueio do congelamento pós-evento (vale mesmo para quem tentar enviar direto, sem a página).
if (evento_encerrado()) {
    responder_json([
        'ok'   => false,
        'erro' => 'Os envios foram encerrados. O mural agora é a galeria oficial de lembranças.',
    ], 403);
}

// post_max_size estourado: o PHP descarta $_POST e $_FILES por completo.
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    responder_json(['ok' => false, 'erro' => 'A foto é grande demais para o servidor. Tente uma foto menor.'], 413);
}

/* ------------------------------------------------------------
 * Nome do autor
 * ---------------------------------------------------------- */
$nome = strip_tags((string) ($_POST['nome'] ?? ''));
$nome = trim(preg_replace('/\s+/u', ' ', $nome) ?? '');

$comprimentoNome = function_exists('mb_strlen')
    ? mb_strlen($nome, 'UTF-8')
    : (preg_match_all('/./us', $nome, $caracteres) ?: 0);

if ($comprimentoNome < 2 || $comprimentoNome > 60) {
    responder_json(['ok' => false, 'erro' => 'Digite seu nome (de 2 a 60 caracteres).'], 422);
}
if (!preg_match('/^[\p{L}\p{M}0-9 .\'’-]+$/u', $nome)) {
    responder_json(['ok' => false, 'erro' => 'Use apenas letras, números, espaços, ponto, hífen ou apóstrofo no nome.'], 422);
}

// Evita abas duplicadas por diferença de maiúsculas/minúsculas: "joão SILVA" -> "João Silva"
$nome = function_exists('mb_convert_case')
    ? mb_convert_case($nome, MB_CASE_TITLE, 'UTF-8')
    : padronizar_nome_sem_mb($nome);

/* ------------------------------------------------------------
 * Arquivo enviado
 * ---------------------------------------------------------- */
if (!isset($_FILES['foto']) || !is_array($_FILES['foto'])) {
    responder_json(['ok' => false, 'erro' => 'Escolha uma foto para enviar.'], 422);
}

$arquivo = $_FILES['foto'];

if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $mensagens = [
        UPLOAD_ERR_INI_SIZE   => 'A foto é grande demais para o servidor. Tente uma foto menor.',
        UPLOAD_ERR_FORM_SIZE  => 'A foto é grande demais. Tente uma foto menor.',
        UPLOAD_ERR_PARTIAL    => 'O envio foi interrompido. Tente de novo.',
        UPLOAD_ERR_NO_FILE    => 'Escolha uma foto para enviar.',
        UPLOAD_ERR_NO_TMP_DIR => 'Servidor sem pasta temporária. Avise a organização.',
        UPLOAD_ERR_CANT_WRITE => 'O servidor não conseguiu gravar o arquivo. Avise a organização.',
    ];
    responder_json(['ok' => false, 'erro' => $mensagens[$arquivo['error']] ?? 'Falha no envio da foto.'], 422);
}

if (!is_uploaded_file($arquivo['tmp_name'])) {
    responder_json(['ok' => false, 'erro' => 'Arquivo inválido.'], 400);
}

$info = @getimagesize($arquivo['tmp_name']);
if ($info === false) {
    responder_json(['ok' => false, 'erro' => 'Esse arquivo não é uma imagem válida. Envie uma foto em formato compatível.'], 422);
}

[$largura, $altura, $tipo] = $info;
$extensaoOriginal = extensao_imagem($tipo);

if ($extensaoOriginal === null) {
    responder_json(['ok' => false, 'erro' => 'Formato não suportado. Envie JPEG, PNG, GIF, WebP, BMP ou AVIF.'], 422);
}

if ($largura < 1 || $altura < 1 || $largura * $altura > 64000000) {
    responder_json(['ok' => false, 'erro' => 'Resolução da foto fora do limite suportado.'], 422);
}

/* ------------------------------------------------------------
 * Processamento da imagem
 * ---------------------------------------------------------- */
$origem = false;
$destino = null;
$processada = false;
$caminho = null;

try {
    if (function_exists('imagecreatefromstring')) {
        $dadosImagem = @file_get_contents($arquivo['tmp_name']);
        if ($dadosImagem !== false) {
            $origem = @imagecreatefromstring($dadosImagem);
        }
        unset($dadosImagem);
    }

    // Pasta de destino
    if (!is_dir(UPLOAD_DIR) && !@mkdir(UPLOAD_DIR, 0755, true)) {
        responder_json(['ok' => false, 'erro' => 'Não foi possível criar a pasta de fotos. Avise a organização.'], 500);
    }
    if (!is_writable(UPLOAD_DIR)) {
        responder_json(['ok' => false, 'erro' => 'A pasta de fotos não tem permissão de escrita. Avise a organização.'], 500);
    }

    if ($origem) {
        $orientacao = $tipo === IMAGETYPE_JPEG ? orientacao_exif($arquivo['tmp_name']) : 1;

        // Em fotos rotacionadas 90°, a largura final é a altura original.
        $larguraFinal = in_array($orientacao, [5, 6, 7, 8], true) ? $altura : $largura;
        $escala = $larguraFinal > LARGURA_MAXIMA ? LARGURA_MAXIMA / $larguraFinal : 1.0;

        $novaLargura = max(1, (int) round($largura * $escala));
        $novaAltura  = max(1, (int) round($altura * $escala));

        // Reduz primeiro (economiza memória) e só depois gira.
        $reduzida = @imagecreatetruecolor($novaLargura, $novaAltura);
        if ($reduzida) {
            imagefill($reduzida, 0, 0, imagecolorallocate($reduzida, 255, 255, 255));
            if (@imagecopyresampled($reduzida, $origem, 0, 0, 0, 0, $novaLargura, $novaAltura, $largura, $altura)) {
                unset($origem);
                $destino = aplicar_orientacao($reduzida, $orientacao);
                unset($reduzida);

                $nomeArquivo = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.jpg';
                $caminho = UPLOAD_DIR . '/' . $nomeArquivo;
                imageinterlace($destino, true);

                if (@imagejpeg($destino, $caminho, QUALIDADE_JPEG)) {
                    $larguraSalva = imagesx($destino);
                    $alturaSalva = imagesy($destino);
                    $processada = true;
                } else {
                    @unlink($caminho);
                }
                unset($destino);
            } else {
                unset($reduzida);
            }
        }
    }

    if (!$processada) {
        unset($origem, $destino);
        $larguraSalva = $largura;
        $alturaSalva = $altura;
        $nomeArquivo = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extensaoOriginal;
        $caminho = UPLOAD_DIR . '/' . $nomeArquivo;
        if (!move_uploaded_file($arquivo['tmp_name'], $caminho)) {
            responder_json(['ok' => false, 'erro' => 'Não foi possível salvar a foto. Tente de novo.'], 500);
        }
    }

    // A conversão para JPEG remove metadados; o fallback mantém o arquivo original.
    try {
        $mysqli = conectar();
        $insere = $mysqli->prepare(
            'INSERT INTO fotos (autor, arquivo, largura, altura) VALUES (?, ?, ?, ?)'
        );
        $insere->bind_param('ssii', $nome, $nomeArquivo, $larguraSalva, $alturaSalva);
        $insere->execute();
        $idNovo = (int) $mysqli->insert_id;
        $insere->close();
    } catch (Throwable $e) {
        @unlink($caminho);
        throw $e;
    }

    responder_json([
        'ok'      => true,
        'id'      => $idNovo,
        'autor'   => $nome,
        'arquivo' => UPLOAD_URL . '/' . $nomeArquivo,
    ]);
} catch (Throwable $e) {
    if ($caminho !== null && is_file($caminho)) {
        @unlink($caminho);
    }
    unset($origem, $destino);
    $erro = DEBUG ? $e->getMessage() : 'Não foi possível enviar a foto agora. Tente de novo em instantes.';
    responder_json(['ok' => false, 'erro' => $erro], 500);
}
