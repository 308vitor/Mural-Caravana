<?php
/**
 * Mural da Caravana • Geração Atômika 2026
 * Página principal: cabeçalho, filtros por autor, feed masonry, modais de foto e de envio.
 */

require __DIR__ . '/config.php';

$encerrado    = evento_encerrado();
$msRestantes  = max(0, (timestamp_encerramento() - time()) * 1000);
$autores      = [];
$fotos        = [];
$erroBanco    = null;

try {
    $mysqli = conectar();

    $resultadoAutores = $mysqli->query('SELECT DISTINCT autor FROM fotos ORDER BY autor ASC');
    while ($linha = $resultadoAutores->fetch_assoc()) {
        $autores[] = $linha['autor'];
    }

    $resultadoFotos = $mysqli->query(
        'SELECT id, autor, arquivo, largura, altura, curtidas FROM fotos ORDER BY id DESC LIMIT 500'
    );
    while ($foto = $resultadoFotos->fetch_assoc()) {
        $fotos[] = $foto;
    }
} catch (Throwable $e) {
    $erroBanco = DEBUG
        ? $e->getMessage()
        : 'Não foi possível carregar o mural agora. Tente de novo em instantes.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0A0A0A">
    <title>Mural da Caravana • Geração Atômika 2026</title>
    <link rel="icon" type="image/png" href="assets/img/logo-atmk.png">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        fundo:   '#0A0A0A',
                        card:    '#161618',
                        borda:   '#27272A',
                        mostarda:'#EAB856',
                        laranja: '#DF642B',
                        carmim:  '#C62332'
                    }
                }
            }
        };
    </script>

    <style>
        @font-face {
            font-family: 'Sansgeo';
            src: url('assets/fonts/Sansgeo.otf') format('opentype');
            font-weight: normal;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: 'AndaleMono';
            src: url('assets/fonts/Andale Mono.ttf') format('truetype');
            font-weight: normal;
            font-style: normal;
            font-display: swap;
        }

        html { background: #0A0A0A; -webkit-tap-highlight-color: transparent; }
        body {
            margin: 0;
            min-height: 100vh;
            color: #F4F4F5;
            font-family: 'AndaleMono', ui-monospace, Menlo, Consolas, monospace;
            background-color: #0A0A0A;
            background-image:
                radial-gradient(circle at 15% 8%, rgba(223, 100, 43, .09), transparent 38%),
                radial-gradient(circle at 92% 55%, rgba(198, 35, 50, .08), transparent 42%);
            background-attachment: fixed;
        }

        .fonte-titulo { font-family: 'Sansgeo', system-ui, sans-serif; }
        .fonte-dados  { font-family: 'AndaleMono', ui-monospace, Menlo, Consolas, monospace; }

        .gradiente-marca { background: linear-gradient(135deg, #EAB856 0%, #DF642B 52%, #C62332 100%); }

        .sem-barra::-webkit-scrollbar { display: none; }
        .sem-barra { -ms-overflow-style: none; scrollbar-width: none; }

        :focus-visible { outline: 2px solid #EAB856; outline-offset: 2px; }

        /* Chips de filtro */
        .chip {
            flex: none;
            border: 1px solid #3F3F46;
            border-radius: 9999px;
            padding: .5rem 1.05rem;
            font-size: .95rem;
            color: #E4E4E7;
            background: transparent;
            white-space: nowrap;
            transition: background-color .15s, border-color .15s;
        }
        .chip:active { background: rgba(255, 255, 255, .06); }
        .chip-ativo {
            color: #fff;
            border-color: transparent;
            background: linear-gradient(135deg, #DF642B, #C62332);
        }

        /* Corações (cards e modal) */
        .coracao { display: inline-flex; line-height: 0; }
        .coracao svg { width: 1.15em; height: 1.15em; fill: none; stroke: #C62332; stroke-width: 2.2; }
        .curtido .coracao svg { fill: #C62332; }
        .btn-grande .coracao svg { stroke: #F26B76; }
        .btn-grande.curtido { border-color: #C62332; background: rgba(198, 35, 50, .2); }
        .btn-grande.curtido .coracao svg { fill: #C62332; stroke: #F26B76; }
        .coracao.pop svg { animation: pop .32s ease-out; }
        @keyframes pop { 0% { transform: scale(1); } 45% { transform: scale(1.45); } 100% { transform: scale(1); } }

        /* Botão flutuante */
        #fab {
            bottom: calc(1.25rem + env(safe-area-inset-bottom));
            box-shadow: 0 10px 28px rgba(223, 100, 43, .45), 0 2px 6px rgba(0, 0, 0, .6);
        }
        #fab:active { transform: scale(.94); }

        /* Barra de progresso do envio */
        #barraProgresso { transition: width .2s linear; }

        @media (prefers-reduced-motion: reduce) {
            .coracao.pop svg { animation: none; }
            #fab:active { transform: none; }
        }
    </style>
</head>
<body>

<!-- ===================== CABEÇALHO ===================== -->
<header class="bg-black" style="padding-top: env(safe-area-inset-top);">
    <div class="mx-auto flex max-w-5xl flex-col px-4 pb-4 pt-5 sm:flex-row sm:items-end sm:gap-6">
        <img src="assets/img/logo-26.png" alt="Geração Atômika 26" width="1181" height="294"
             fetchpriority="high" class="h-auto w-full max-w-[420px] sm:max-w-[380px]">
        <p class="fonte-titulo mt-1 text-right text-xl tracking-wide text-mostarda sm:mb-1 sm:text-2xl">MURAL DA CARAVANA</p>
    </div>
    <!-- Linha divisória tricolor -->
    <div aria-hidden="true">
        <div class="h-[3px] bg-mostarda"></div>
        <div class="h-[3px] bg-laranja"></div>
        <div class="h-[3px] bg-carmim"></div>
    </div>
</header>

<!-- ===================== AVISO DO PRAZO ===================== -->
<div class="fonte-dados border-b border-borda/60 px-4 py-3 text-center text-[13px] leading-snug text-mostarda sm:text-sm" role="status">
    <?php if ($encerrado): ?>
        MURAL ENCERRADO • GALERIA OFICIAL DE LEMBRANÇAS
    <?php else: ?>
        Encerramento dos envios na quarta-feira às 23:59! <span aria-hidden="true">⏳</span>
    <?php endif; ?>
</div>

<!-- ===================== FILTROS POR AUTOR ===================== -->
<nav class="sticky top-0 z-30 border-b border-borda/60 bg-fundo/90 backdrop-blur" aria-label="Filtrar por autor">
    <div id="filtros" class="sem-barra mx-auto flex max-w-5xl gap-2 overflow-x-auto px-4 py-3">
        <button type="button" class="chip chip-ativo fonte-dados" data-autor="" aria-pressed="true">Tudo</button>
        <?php foreach ($autores as $autor): ?>
            <button type="button" class="chip fonte-dados" data-autor="<?= h($autor) ?>" aria-pressed="false"><?= h($autor) ?></button>
        <?php endforeach; ?>
    </div>
</nav>

<!-- ===================== FEED ===================== -->
<main class="mx-auto max-w-5xl px-3 pb-32 pt-4 sm:px-4">

    <?php if ($erroBanco !== null): ?>
        <div class="fonte-dados rounded-2xl border border-carmim bg-carmim/10 p-4 text-sm text-zinc-200" role="alert">
            <p class="fonte-titulo mb-1 text-lg text-mostarda">Mural indisponível</p>
            <p><?= h($erroBanco) ?></p>
        </div>

    <?php elseif (empty($fotos)): ?>
        <div class="flex flex-col items-center px-6 py-16 text-center">
            <img src="assets/img/logo-foguete.png" alt="" width="1181" height="870" class="mb-4 h-auto w-44 opacity-90">
            <?php if ($encerrado): ?>
                <p class="fonte-titulo text-xl text-mostarda">Nenhuma foto foi enviada</p>
                <p class="fonte-dados mt-2 text-sm text-zinc-400">O prazo de envios já terminou.</p>
            <?php else: ?>
                <p class="fonte-titulo text-xl text-mostarda">O mural está vazio</p>
                <p class="fonte-dados mt-2 text-sm text-zinc-400">Toque no botão + e envie a primeira foto da caravana.</p>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <section id="grade" class="columns-2 gap-3 sm:columns-3 md:columns-4" aria-label="Fotos da caravana">
            <?php foreach ($fotos as $foto):
                $src = UPLOAD_URL . '/' . rawurlencode($foto['arquivo']);
                $id  = (int) $foto['id'];
                $extensao = strtolower(pathinfo($foto['arquivo'], PATHINFO_EXTENSION));
                if (!in_array($extensao, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'avif'], true)) {
                    $extensao = 'jpg';
                }
                ?>
                <figure class="foto-item group relative mb-3 cursor-pointer overflow-hidden rounded-2xl border border-borda bg-card break-inside-avoid"
                        tabindex="0" role="button"
                        aria-label="Abrir foto de <?= h($foto['autor']) ?>"
                        data-id="<?= $id ?>"
                        data-autor="<?= h($foto['autor']) ?>"
                        data-src="<?= h($src) ?>"
                        data-extensao="<?= h($extensao) ?>"
                        data-curtidas="<?= (int) $foto['curtidas'] ?>">
                    <img src="<?= h($src) ?>"
                         width="<?= (int) $foto['largura'] ?>" height="<?= (int) $foto['altura'] ?>"
                         alt="Foto enviada por <?= h($foto['autor']) ?>"
                         loading="lazy" decoding="async"
                         class="block h-auto w-full">
                    <figcaption class="absolute inset-x-0 bottom-0 flex items-center justify-between gap-2 bg-gradient-to-t from-black/85 via-black/40 to-transparent px-2 pb-2 pt-9">
                        <span class="fonte-dados min-w-0 truncate text-[12px] text-white"><?= h($foto['autor']) ?></span>
                        <span class="flex shrink-0 items-center gap-1.5">
                            <button type="button" data-curtir="<?= $id ?>" aria-pressed="false" <?= $encerrado ? 'disabled' : '' ?>
                                    aria-label="Curtir foto de <?= h($foto['autor']) ?>"
                                    class="fonte-dados flex h-8 items-center gap-1.5 rounded-full bg-zinc-100 px-2.5 text-[13px] text-zinc-900">
                                <span class="coracao"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg></span>
                                <span class="contador"><?= (int) $foto['curtidas'] ?></span>
                            </button>
                            <a href="<?= h($src) ?>" download="geracao-atomika-<?= $id ?>.<?= h($extensao) ?>"
                               aria-label="Baixar foto de <?= h($foto['autor']) ?>"
                               class="flex h-8 w-8 items-center justify-center rounded-full text-white">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                            </a>
                        </span>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <footer class="mt-10 flex flex-col items-center gap-2 text-center">
        <img src="assets/img/logo-atmk.png" alt="Geração ATMK" width="1122" height="869" class="h-auto w-14 opacity-90">
        <p class="fonte-dados text-[12px] text-zinc-500">Geração Atômika 2026 • 12 e 13 de dezembro</p>
    </footer>
</main>

<!-- ===================== BOTÃO FLUTUANTE (+) ===================== -->
<?php if (!$encerrado): ?>
    <button type="button" id="fab" aria-label="Enviar uma foto"
            class="gradiente-marca fixed right-5 z-40 flex h-16 w-16 items-center justify-center rounded-full text-white">
        <svg viewBox="0 0 24 24" class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
    </button>

    <!-- ===================== MODAL DE ENVIO ===================== -->
    <div id="modalEnvio" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="tituloEnvio">
        <div class="absolute inset-0 bg-black/80" data-fechar-envio></div>
        <div class="relative flex h-full items-end justify-center sm:items-center sm:p-4">
            <form id="formEnvio" novalidate
                  class="w-full max-w-md rounded-t-3xl border border-borda bg-card p-5 sm:rounded-3xl"
                  style="padding-bottom: calc(1.25rem + env(safe-area-inset-bottom));">
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="tituloEnvio" class="fonte-titulo text-2xl text-mostarda">Enviar foto</h2>
                    <button type="button" data-fechar-envio aria-label="Fechar"
                            class="flex h-10 w-10 items-center justify-center rounded-full text-zinc-300">
                        <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>

                <label for="inputNome" class="fonte-dados mb-1 block text-sm text-zinc-300">Seu nome</label>
                <input id="inputNome" name="nome" type="text" required minlength="2" maxlength="60"
                       autocomplete="name" autocapitalize="words" placeholder="Como você quer aparecer no mural"
                       class="fonte-dados mb-4 w-full rounded-xl border border-borda bg-fundo px-4 py-3 text-base text-white placeholder:text-zinc-600">

                <span class="fonte-dados mb-1 block text-sm text-zinc-300">Foto</span>
                <label for="inputFoto"
                       class="mb-4 flex min-h-[9rem] cursor-pointer flex-col items-center justify-center gap-2 overflow-hidden rounded-xl border border-dashed border-zinc-600 bg-fundo p-2 text-center">
                    <img id="previa" alt="Prévia da foto escolhida" class="hidden max-h-56 w-auto rounded-lg object-contain">
                    <span id="dicaFoto" class="fonte-dados text-sm text-zinc-400">Toque para tirar uma foto ou escolher da galeria</span>
                </label>
                <input id="inputFoto" name="foto" type="file" accept="image/*" required class="sr-only">

                <div id="progressoBox" class="mb-3 hidden">
                    <div class="h-2 overflow-hidden rounded-full bg-borda">
                        <div id="barraProgresso" class="gradiente-marca h-full w-0"></div>
                    </div>
                    <p id="textoProgresso" class="fonte-dados mt-1 text-xs text-zinc-400"></p>
                </div>

                <p id="erroEnvio" class="fonte-dados mb-3 hidden rounded-xl border border-carmim bg-carmim/10 px-3 py-2 text-sm text-zinc-100" role="alert"></p>

                <button id="btnEnviar" type="submit"
                        class="fonte-titulo gradiente-marca w-full rounded-full px-6 py-4 text-lg text-white disabled:opacity-60">
                    ENVIAR PARA O MURAL
                </button>
                <p class="fonte-dados mt-3 text-center text-xs text-zinc-500">O servidor reduz a foto quando possível; sem suporte, mantém o original e seus metadados.</p>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- ===================== MODAL DE VISUALIZAÇÃO ===================== -->
<div id="viewer" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-label="Foto ampliada">
    <div class="absolute inset-0 bg-black/90" data-fechar-viewer></div>
    <div class="relative flex h-full items-center justify-center p-3 sm:p-6">
        <div class="w-full max-w-3xl overflow-hidden rounded-3xl border border-borda bg-card">
            <div class="flex items-center justify-center bg-black">
                <img id="viewerImg" src="" alt="" class="block max-h-[66vh] w-auto max-w-full object-contain">
            </div>
            <div class="flex items-center justify-between gap-3 p-4">
                <div class="min-w-0">
                    <p class="fonte-dados text-[11px] text-zinc-500">Foto de</p>
                    <p id="viewerAutor" class="fonte-titulo truncate text-xl text-mostarda"></p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <button type="button" id="viewerCurtir" data-curtir="" aria-pressed="false" <?= $encerrado ? 'disabled' : '' ?>
                            class="btn-grande fonte-dados flex h-11 items-center gap-2 rounded-full border border-borda px-4 text-sm text-white">
                        <span class="coracao"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg></span>
                        <span>Curtir</span>
                        <span class="contador"></span>
                    </button>
                    <?php if (!$encerrado): ?>
                        <button type="button" id="viewerExcluir"
                                class="fonte-dados flex h-11 items-center gap-2 rounded-full border border-carmim px-4 text-sm text-white">
                            EXCLUIR
                        </button>
                    <?php endif; ?>
                    <a id="viewerBaixar" href="#" download
                       class="fonte-titulo gradiente-marca flex h-11 items-center gap-2 rounded-full px-4 text-sm text-white">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                        BAIXAR
                    </a>
                </div>
            </div>
        </div>
        <button type="button" id="viewerFechar" data-fechar-viewer aria-label="Fechar"
                class="absolute right-3 flex h-11 w-11 items-center justify-center rounded-full bg-black/70 text-white"
                style="top: calc(.75rem + env(safe-area-inset-top));">
            <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>
</div>

<?php if (!$encerrado): ?>
    <div id="modalExclusao" class="fixed inset-0 z-[60] hidden" role="dialog" aria-modal="true" aria-labelledby="tituloExclusao">
        <div class="absolute inset-0 bg-black/80" data-cancelar-exclusao></div>
        <div class="relative flex h-full items-center justify-center p-4">
            <form id="formExclusao" class="w-full max-w-sm rounded-3xl border border-borda bg-card p-5">
                <h2 id="tituloExclusao" class="fonte-titulo mb-2 text-xl text-mostarda">Excluir publicação</h2>
                <p class="fonte-dados mb-4 text-sm text-zinc-300">Esta ação é permanente. Informe a senha para confirmar.</p>
                <label for="senhaExclusao" class="fonte-dados mb-1 block text-sm text-zinc-300">Senha de exclusão</label>
                <input id="senhaExclusao" name="senha" type="password" required autocomplete="current-password"
                       class="fonte-dados mb-3 w-full rounded-xl border border-borda bg-fundo px-4 py-3 text-base text-white">
                <p id="erroExclusao" class="fonte-dados mb-3 hidden rounded-xl border border-carmim bg-carmim/10 px-3 py-2 text-sm text-zinc-100" role="alert"></p>
                <div class="flex gap-2">
                    <button type="button" data-cancelar-exclusao
                            class="fonte-dados w-full rounded-full border border-borda px-4 py-3 text-sm text-white">
                        CANCELAR
                    </button>
                    <button id="btnConfirmarExclusao" type="submit"
                            class="fonte-titulo w-full rounded-full bg-carmim px-4 py-3 text-sm text-white disabled:opacity-60">
                        EXCLUIR
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Aviso rápido -->
<div id="toast" class="fonte-dados pointer-events-none fixed left-1/2 z-[60] hidden -translate-x-1/2 rounded-full border border-borda bg-card px-4 py-2 text-sm text-white shadow-lg"
     style="bottom: calc(6.5rem + env(safe-area-inset-bottom));" role="status"></div>

<script>
(() => {
    'use strict';

    const ENCERRADO = <?= $encerrado ? 'true' : 'false' ?>;
    const MS_PARA_ENCERRAR = <?= (int) $msRestantes ?>;
    const LS_NOME = 'atmk_nome';
    const LS_CURTIDAS = 'atmk_curtidas';

    const $  = (seletor, raiz = document) => raiz.querySelector(seletor);
    const $$ = (seletor, raiz = document) => Array.from(raiz.querySelectorAll(seletor));

    /* ---------- localStorage seguro (modo anônimo pode bloquear) ---------- */
    const lsGet = (chave, padrao) => { try { const v = localStorage.getItem(chave); return v === null ? padrao : v; } catch (e) { return padrao; } };
    const lsSet = (chave, valor) => { try { localStorage.setItem(chave, valor); } catch (e) { /* ignora */ } };

    /* ---------- Virada automática à meia-noite do prazo ---------- */
    if (!ENCERRADO && MS_PARA_ENCERRAR > 0 && MS_PARA_ENCERRAR < 2147000000) {
        setTimeout(() => location.reload(), MS_PARA_ENCERRAR + 1500);
    }

    /* ---------- Aviso rápido ---------- */
    const toast = $('#toast');
    let toastTimer = null;
    function avisar(texto) {
        toast.textContent = texto;
        toast.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.add('hidden'), 2600);
    }

    /* ---------- Filtros por autor ---------- */
    const normalizar = (s) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    const chips = $$('.chip');
    const itens = $$('.foto-item');

    itens.forEach((el) => { el.dataset.chave = normalizar(el.dataset.autor); });
    chips.forEach((chip) => { chip.dataset.chave = normalizar(chip.dataset.autor); });

    function filtrar(chave) {
        chips.forEach((chip) => {
            const ativo = chip.dataset.chave === chave;
            chip.classList.toggle('chip-ativo', ativo);
            chip.setAttribute('aria-pressed', ativo ? 'true' : 'false');
            if (ativo) chip.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' });
        });
        itens.forEach((el) => el.classList.toggle('hidden', chave !== '' && el.dataset.chave !== chave));
        const grade = $('#grade');
        if (grade) {
            const topo = grade.getBoundingClientRect().top + window.scrollY - 70;
            if (window.scrollY > topo) window.scrollTo({ top: Math.max(0, topo), behavior: 'smooth' });
        }
    }
    chips.forEach((chip) => chip.addEventListener('click', () => filtrar(chip.dataset.chave)));

    /* ---------- Curtidas ---------- */
    let curtidas = new Set();
    try { curtidas = new Set(JSON.parse(lsGet(LS_CURTIDAS, '[]')).map(Number)); } catch (e) { curtidas = new Set(); }
    const salvarCurtidas = () => lsSet(LS_CURTIDAS, JSON.stringify(Array.from(curtidas)));

    const contagens = new Map();
    itens.forEach((el) => contagens.set(Number(el.dataset.id), Number(el.dataset.curtidas)));

    function renderCurtida(id, animar = false) {
        const n = contagens.get(id) ?? 0;
        const ligado = curtidas.has(id);
        $$('[data-curtir="' + id + '"]').forEach((btn) => {
            btn.classList.toggle('curtido', ligado);
            btn.setAttribute('aria-pressed', ligado ? 'true' : 'false');
            const c = $('.contador', btn);
            if (c) c.textContent = n;
            if (animar && ligado) {
                const cor = $('.coracao', btn);
                cor.classList.remove('pop');
                void cor.offsetWidth;
                cor.classList.add('pop');
            }
        });
    }
    itens.forEach((el) => renderCurtida(Number(el.dataset.id)));

    const ocupados = new Set();
    async function alternarCurtida(id) {
        if (ENCERRADO || !id || ocupados.has(id)) return;
        ocupados.add(id);

        const acao = curtidas.has(id) ? 'descurtir' : 'curtir';
        const antes = contagens.get(id) ?? 0;

        // Atualiza na hora (otimista); corrige com o valor real do servidor.
        if (acao === 'curtir') { curtidas.add(id); contagens.set(id, antes + 1); }
        else { curtidas.delete(id); contagens.set(id, Math.max(0, antes - 1)); }
        renderCurtida(id, acao === 'curtir');
        salvarCurtidas();

        try {
            const resposta = await fetch('curtir.php', {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: new URLSearchParams({ id: String(id), acao })
            });
            const dados = await resposta.json();
            if (!resposta.ok || !dados.ok) throw new Error(dados.erro || 'Falha ao curtir');
            contagens.set(id, Number(dados.curtidas));
        } catch (e) {
            // Desfaz a mudança visual se o servidor não confirmou.
            if (acao === 'curtir') curtidas.delete(id); else curtidas.add(id);
            contagens.set(id, antes);
            salvarCurtidas();
            avisar('Sem conexão. Tente curtir de novo.');
        } finally {
            ocupados.delete(id);
            renderCurtida(id);
        }
    }

    /* ---------- Modal de visualização ---------- */
    const viewer = $('#viewer');
    const viewerImg = $('#viewerImg');
    const viewerAutor = $('#viewerAutor');
    const viewerCurtir = $('#viewerCurtir');
    const viewerBaixar = $('#viewerBaixar');
    let fotoAtual = null;

    function abrirViewer(el) {
        fotoAtual = Number(el.dataset.id);
        viewerImg.src = el.dataset.src;
        viewerImg.alt = 'Foto enviada por ' + el.dataset.autor;
        viewerAutor.textContent = el.dataset.autor;
        viewerBaixar.href = el.dataset.src;
        viewerBaixar.setAttribute('download', 'geracao-atomika-' + fotoAtual + '.' + el.dataset.extensao);
        viewerCurtir.dataset.curtir = String(fotoAtual);
        renderCurtida(fotoAtual);
        viewer.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        $('#viewerFechar').focus();
    }
    function fecharViewer() {
        viewer.classList.add('hidden');
        viewerImg.removeAttribute('src');
        viewerCurtir.dataset.curtir = '';
        fotoAtual = null;
        document.body.classList.remove('overflow-hidden');
    }
    $$('[data-fechar-viewer]').forEach((el) => el.addEventListener('click', fecharViewer));
    viewerCurtir.addEventListener('click', () => alternarCurtida(fotoAtual));

    /* ---------- Exclusão de publicação (somente antes do prazo) ---------- */
    const modalExclusao = $('#modalExclusao');
    if (modalExclusao) {
        const formExclusao = $('#formExclusao');
        const senhaExclusao = $('#senhaExclusao');
        const erroExclusao = $('#erroExclusao');
        const btnConfirmarExclusao = $('#btnConfirmarExclusao');

        function fecharExclusao() {
            modalExclusao.classList.add('hidden');
            senhaExclusao.value = '';
            erroExclusao.classList.add('hidden');
            btnConfirmarExclusao.disabled = false;
        }

        $('#viewerExcluir').addEventListener('click', () => {
            if (!fotoAtual) return;
            senhaExclusao.value = '';
            erroExclusao.classList.add('hidden');
            modalExclusao.classList.remove('hidden');
            senhaExclusao.focus();
        });
        $$('[data-cancelar-exclusao]').forEach((el) => el.addEventListener('click', fecharExclusao));

        formExclusao.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!fotoAtual || !senhaExclusao.value) return;

            btnConfirmarExclusao.disabled = true;
            erroExclusao.classList.add('hidden');
            try {
                const resposta = await fetch('excluir.php', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json' },
                    body: new URLSearchParams({
                        id: String(fotoAtual),
                        senha: senhaExclusao.value
                    })
                });
                const dados = await resposta.json();
                if (!resposta.ok || !dados.ok) throw new Error(dados.erro || 'Não foi possível excluir a publicação.');
                location.reload();
            } catch (erro) {
                erroExclusao.textContent = erro.message || 'Falha ao excluir a publicação. Tente novamente.';
                erroExclusao.classList.remove('hidden');
                btnConfirmarExclusao.disabled = false;
                senhaExclusao.value = '';
                senhaExclusao.focus();
            }
        });
    }

    const grade = $('#grade');
    if (grade) {
        grade.addEventListener('click', (e) => {
            const btnCurtir = e.target.closest('[data-curtir]');
            if (btnCurtir) { e.stopPropagation(); alternarCurtida(Number(btnCurtir.dataset.curtir)); return; }
            if (e.target.closest('a[download]')) return; // deixa o download acontecer
            const foto = e.target.closest('.foto-item');
            if (foto) abrirViewer(foto);
        });
        grade.addEventListener('keydown', (e) => {
            if ((e.key === 'Enter' || e.key === ' ') && e.target.classList.contains('foto-item')) {
                e.preventDefault();
                abrirViewer(e.target);
            }
        });
    }

    /* ---------- Modal de envio (só existe antes do prazo) ---------- */
    const modalEnvio = $('#modalEnvio');
    if (modalEnvio) {
        const fab = $('#fab');
        const form = $('#formEnvio');
        const inputNome = $('#inputNome');
        const inputFoto = $('#inputFoto');
        const previa = $('#previa');
        const dicaFoto = $('#dicaFoto');
        const erroEnvio = $('#erroEnvio');
        const progressoBox = $('#progressoBox');
        const barra = $('#barraProgresso');
        const textoProgresso = $('#textoProgresso');
        const btnEnviar = $('#btnEnviar');
        let enviando = false;
        let urlPrevia = null;

        const mostrarErro = (msg) => { erroEnvio.textContent = msg; erroEnvio.classList.remove('hidden'); };
        const limparErro = () => erroEnvio.classList.add('hidden');

        function abrirEnvio() {
            inputNome.value = lsGet(LS_NOME, '');
            limparErro();
            modalEnvio.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            if (!inputNome.value) inputNome.focus();
        }
        function fecharEnvio() {
            if (enviando) return;
            modalEnvio.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        fab.addEventListener('click', abrirEnvio);
        $$('[data-fechar-envio]').forEach((el) => el.addEventListener('click', fecharEnvio));

        inputFoto.addEventListener('change', () => {
            limparErro();
            if (urlPrevia) { URL.revokeObjectURL(urlPrevia); urlPrevia = null; }
            const arquivo = inputFoto.files[0];
            if (!arquivo) {
                previa.classList.add('hidden');
                dicaFoto.textContent = 'Toque para tirar uma foto ou escolher da galeria';
                dicaFoto.classList.remove('hidden');
                return;
            }
            urlPrevia = URL.createObjectURL(arquivo);
            previa.src = urlPrevia;
            previa.classList.remove('hidden');
            dicaFoto.classList.add('hidden');
        });

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            if (enviando) return;
            limparErro();

            const nome = inputNome.value.replace(/\s+/g, ' ').trim();
            if (nome.length < 2) { mostrarErro('Digite seu nome para enviar a foto.'); inputNome.focus(); return; }
            if (!inputFoto.files.length) { mostrarErro('Escolha uma foto para enviar.'); return; }

            lsSet(LS_NOME, nome);

            const dados = new FormData();
            dados.append('nome', nome);
            dados.append('foto', inputFoto.files[0]);

            enviando = true;
            btnEnviar.disabled = true;
            btnEnviar.textContent = 'ENVIANDO...';
            progressoBox.classList.remove('hidden');
            barra.style.width = '0%';
            textoProgresso.textContent = 'Enviando...';

            const finalizarComErro = (msg) => {
                enviando = false;
                btnEnviar.disabled = false;
                btnEnviar.textContent = 'ENVIAR PARA O MURAL';
                progressoBox.classList.add('hidden');
                mostrarErro(msg);
            };

            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'upload.php');
            xhr.timeout = 180000;
            xhr.upload.onprogress = (ev) => {
                if (!ev.lengthComputable) return;
                const pct = Math.round((ev.loaded / ev.total) * 100);
                barra.style.width = pct + '%';
                textoProgresso.textContent = pct < 100 ? 'Enviando... ' + pct + '%' : 'Processando a foto...';
            };
            xhr.onload = () => {
                let resposta = null;
                try { resposta = JSON.parse(xhr.responseText); } catch (e) { /* resposta não era JSON */ }
                if (xhr.status >= 200 && xhr.status < 300 && resposta && resposta.ok) {
                    barra.style.width = '100%';
                    textoProgresso.textContent = 'Foto enviada!';
                    setTimeout(() => location.reload(), 700);
                } else {
                    finalizarComErro((resposta && resposta.erro) || 'Não foi possível enviar a foto. Tente de novo.');
                }
            };
            xhr.onerror   = () => finalizarComErro('Sem conexão. Verifique sua internet e tente de novo.');
            xhr.ontimeout = () => finalizarComErro('O envio demorou demais. Tente de novo com uma conexão melhor.');
            xhr.send(dados);
        });
    }

    /* ---------- Tecla Esc ---------- */
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (modalExclusao && !modalExclusao.classList.contains('hidden')) {
            modalExclusao.querySelector('[data-cancelar-exclusao]').click();
            return;
        }
        if (!viewer.classList.contains('hidden')) { fecharViewer(); return; }
        if (modalEnvio && !modalEnvio.classList.contains('hidden')) {
            if (!document.querySelector('#btnEnviar:disabled')) {
                modalEnvio.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        }
    });
})();
</script>
</body>
</html>
