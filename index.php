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
$placarCurtidas = [];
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

    if ($encerrado) {
        $resultadoPlacar = $mysqli->query(
            'SELECT id, autor, arquivo, curtidas FROM fotos ORDER BY curtidas DESC, id DESC LIMIT 20'
        );
        while ($linha = $resultadoPlacar->fetch_assoc()) $placarCurtidas[] = $linha;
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
        .chip { transition: background-color .18s, border-color .18s, color .18s, transform .18s; }
        .chip:hover { border-color: #EAB856; }
        .chip:active { transform: scale(.97); }

        /* Revelações escalonadas para conteúdo e cards. */
        .reveal-ready [data-reveal] { opacity: 0; transform: translateY(20px) scale(.985); filter: blur(4px); transition: opacity .7s cubic-bezier(.2,.7,.2,1), transform .7s cubic-bezier(.2,.7,.2,1), filter .7s ease; }
        .reveal-ready [data-reveal].visivel { opacity: 1; transform: none; filter: none; }
        .reveal-ready .foto-item[data-reveal] { transition-duration: .78s; }
        .foto-item.filtrando-saida { opacity: 0 !important; transform: translateY(7px) scale(.98) !important; filter: blur(2px) !important; transition: opacity .2s ease, transform .2s ease, filter .2s ease !important; }
        .foto-item.filtrando-entrada { animation: card-filtro .28s ease both; }
        @keyframes card-filtro { from { opacity: .25; transform: translateY(6px) scale(.985); } to { opacity: 1; transform: none; } }

        /* Brilho acompanha o ponteiro apenas nos controles coloridos. */
        .gradiente-marca, .chip { --pointer-x: 50%; --pointer-y: 50%; }
        .gradiente-marca:not(#fab), .chip { position: relative; overflow: hidden; }
        .gradiente-marca::after, .chip::after { content: ''; position: absolute; inset: 0; pointer-events: none; opacity: 0; background: radial-gradient(110px circle at var(--pointer-x) var(--pointer-y), rgba(255,255,255,.24), transparent 72%); transition: opacity .2s; }
        .gradiente-marca:hover::after, .chip:hover::after { opacity: 1; }

        /* Corações (cards e modal) */
        .coracao { display: inline-flex; line-height: 0; }
        .coracao svg { width: 1.15em; height: 1.15em; fill: none; stroke: #C62332; stroke-width: 2.2; }
        .curtido .coracao svg { fill: #C62332; }
        .btn-grande .coracao svg { stroke: #F26B76; }
        .btn-grande.curtido { border-color: #C62332; background: rgba(198, 35, 50, .2); }
        .btn-grande.curtido .coracao svg { fill: #C62332; stroke: #F26B76; }
        .coracao.pop svg { animation: pop .32s ease-out; }
        @keyframes pop { 0% { transform: scale(1); } 45% { transform: scale(1.45); } 100% { transform: scale(1); } }

        /* Entrada leve dos cards: só aplicada quando o navegador suporta observação. */
        .foto-item.revelar { opacity: 0; transform: translateY(12px); transition: opacity .42s ease, transform .42s ease; }
        .foto-item.revelar.visivel { opacity: 1; transform: translateY(0); }
        [data-curtir]:not(:disabled) { transition: transform .18s, box-shadow .18s, background-color .18s; }
        [data-curtir]:not(:disabled):hover { box-shadow: 0 0 0 2px rgba(234, 184, 86, .22); }
        [data-curtir]:not(:disabled):active { transform: scale(.96); }
        .gradiente-marca { transition: filter .2s, box-shadow .2s; }
        .gradiente-marca:hover { filter: brightness(1.08); }
        #viewerImg { animation: revelar-foto .24s ease-out both; }
        @keyframes revelar-foto { from { opacity: .82; transform: scale(.99); } to { opacity: 1; transform: scale(1); } }
        .faixa-marca { transition: filter .25s; }
        header:hover .faixa-marca { filter: brightness(1.12); }

        /* Modais entram por camadas; o envio parte visualmente do botão +. */
        .modal-entrando > .absolute:first-child { animation: fundo-modal .32s ease both; }
        .modal-saindo > .absolute:first-child { animation: fundo-modal-saida .28s ease both; }
        #modalEnvio.modal-entrando #formEnvio { animation: envio-do-fab .56s cubic-bezier(.18,.8,.22,1) both; }
        #modalEnvio.modal-saindo #formEnvio { animation: envio-ao-fab .34s cubic-bezier(.4,0,.8,.2) both; }
        #viewer.modal-entrando > div:nth-child(2) > div:first-child,
        #modalExclusao.modal-entrando form { animation: conteudo-modal .38s cubic-bezier(.2,.75,.25,1) both; }
        #viewer.modal-saindo > div:nth-child(2) > div:first-child,
        #modalExclusao.modal-saindo form { animation: conteudo-modal-saida .26s ease both; }
        @keyframes fundo-modal { from { opacity: 0; } to { opacity: 1; } }
        @keyframes fundo-modal-saida { to { opacity: 0; } }
        @keyframes envio-do-fab { from { opacity: .55; transform: translate(var(--origem-x, 0px), var(--origem-y, 0px)) scale(var(--origem-escala, .12)); } to { opacity: 1; transform: translate(0,0) scale(1); } }
        @keyframes envio-ao-fab { to { opacity: .35; transform: translate(var(--origem-x, 0px), var(--origem-y, 0px)) scale(var(--origem-escala, .12)); } }
        @keyframes conteudo-modal { from { opacity: 0; transform: translateY(16px) scale(.975); } to { opacity: 1; transform: none; } }
        @keyframes conteudo-modal-saida { to { opacity: 0; transform: translateY(10px) scale(.985); } }

        #efeitosCanvas { position: fixed; inset: 0; z-index: 100; width: 100%; height: 100%; pointer-events: none; }
        #toast.toast-entrada { animation: toast-pousar .24s ease both; }
        @keyframes toast-pousar { from { opacity: 0; translate: 0 8px; } to { opacity: 1; translate: 0 0; } }
        #previa:not(.hidden), #progressoBox:not(.hidden), #erroEnvio:not(.hidden), #erroExclusao:not(.hidden) { animation: conteudo-modal .28s ease both; }

        /* Botão flutuante */
        #fab {
            position: fixed;
            bottom: calc(1.25rem + env(safe-area-inset-bottom));
            pointer-events: auto;
            touch-action: manipulation;
            box-shadow: 0 10px 28px rgba(223, 100, 43, .45), 0 2px 6px rgba(0, 0, 0, .6);
        }
        #fab:active { transform: scale(.94); }

        /* Barra de progresso do envio */
        #barraProgresso { transition: width .2s linear; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
            .coracao.pop svg { animation: none; }
            #fab:active { transform: none; }
            .reveal-ready [data-reveal], .foto-item.revelar { opacity: 1; transform: none; filter: none; }
        }
    </style>
</head>
<body>

<!-- ===================== CABEÇALHO ===================== -->
<header class="bg-black" style="padding-top: env(safe-area-inset-top);">
    <div data-reveal class="mx-auto flex max-w-5xl flex-col px-4 pb-4 pt-5 sm:flex-row sm:items-end sm:gap-6">
        <img src="assets/img/logo-26.png" alt="Geração Atômika 26" width="1181" height="294"
             fetchpriority="high" class="h-auto w-full max-w-[420px] sm:max-w-[380px]">
        <p class="fonte-titulo mt-1 text-right text-xl tracking-wide text-mostarda sm:mb-1 sm:text-2xl">MURAL DA CARAVANA</p>
    </div>
    <!-- Linha divisória tricolor -->
    <div class="faixa-marca" aria-hidden="true">
        <div class="h-[3px] bg-mostarda"></div>
        <div class="h-[3px] bg-laranja"></div>
        <div class="h-[3px] bg-carmim"></div>
    </div>
</header>

<!-- ===================== AVISO DO PRAZO ===================== -->
<div data-reveal class="fonte-dados border-b border-borda/60 px-4 py-3 text-center text-[13px] leading-snug text-mostarda sm:text-sm" role="status">
    <?php if ($encerrado): ?>
        MURAL ENCERRADO • GALERIA OFICIAL DE LEMBRANÇAS
    <?php else: ?>
        Encerramento dos envios na quarta-feira às 23:59! <span aria-hidden="true">⏳</span>
        <span id="contagemPrazo" class="ml-1 inline-block text-zinc-300" aria-live="off"></span>
    <?php endif; ?>
</div>

<!-- ===================== FILTROS POR AUTOR ===================== -->
<nav data-reveal class="sticky top-0 z-30 border-b border-borda/60 bg-fundo/90 backdrop-blur" aria-label="Filtrar por autor">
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
        <?php if ($encerrado): ?>
            <section class="mb-6 rounded-2xl border border-mostarda/40 bg-card/80 p-4 sm:p-5" aria-label="Fotos mais curtidas">
                <h2 class="fonte-titulo mb-3 text-xl text-mostarda">As fotos mais curtidas pela galera</h2>
                <?php if (!$placarCurtidas): ?>
                    <p class="fonte-dados text-sm text-zinc-400">Ainda não há fotos para montar o placar.</p>
                <?php else: ?>
                    <ol class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <?php foreach ($placarCurtidas as $posicao => $linha): ?>
                            <li class="flex items-center gap-3 rounded-xl bg-fundo/70 p-2">
                                <img src="<?= h(UPLOAD_URL . '/' . rawurlencode($linha['arquivo'])) ?>" alt="Foto enviada por <?= h($linha['autor']) ?>" loading="lazy" class="h-20 w-20 rounded-lg object-cover">
                                <span class="min-w-0">
                                    <span class="block fonte-dados text-xs text-mostarda">#<?= $posicao + 1 ?> · <?= (int) $linha['curtidas'] ?> curtidas</span>
                                    <span class="block truncate fonte-dados text-sm text-white"><?= h($linha['autor']) ?></span>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <section id="barraGerencia" class="mb-4 rounded-2xl border border-borda bg-card p-3" aria-label="Gerenciar exclusões" hidden>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <label class="fonte-dados flex-1 text-xs text-zinc-300" for="autorParaExcluir">Selecionar fotos pelo nome do autor
                        <select id="autorParaExcluir" class="mt-1 w-full rounded-xl border border-borda bg-fundo px-3 py-2 text-sm text-white">
                            <option value="">Escolha uma pessoa</option>
                            <?php foreach ($autores as $autor): ?><option value="<?= h($autor) ?>"><?= h($autor) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <button type="button" id="selecionarAutor" class="chip fonte-dados">Excluir todas deste nome</button>
                    <button type="button" id="limparSelecao" class="chip fonte-dados">Limpar seleção</button>
                    <button type="button" id="excluirSelecionadas" class="fonte-dados rounded-full bg-carmim px-4 py-2 text-sm text-white disabled:opacity-50" disabled>Excluir selecionadas (0)</button>
                </div>
                <p class="fonte-dados mt-2 text-[11px] text-zinc-500">Marque fotos individualmente para excluir uma quantidade específica. A senha de exclusão será solicitada.</p>
            </section>
        <?php endif; ?>
        <section id="grade" class="columns-2 gap-3 sm:columns-3 md:columns-4" aria-label="Fotos da caravana">
            <?php foreach ($fotos as $foto):
                $src = UPLOAD_URL . '/' . rawurlencode($foto['arquivo']);
                $id  = (int) $foto['id'];
                $extensao = strtolower(pathinfo($foto['arquivo'], PATHINFO_EXTENSION));
                if (!in_array($extensao, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'avif'], true)) {
                    $extensao = 'jpg';
                }
                ?>
                <figure data-reveal class="foto-item group relative mb-3 cursor-pointer overflow-hidden rounded-2xl border border-borda bg-card break-inside-avoid"
                        tabindex="0" role="button"
                        aria-label="Abrir foto de <?= h($foto['autor']) ?>"
                        data-id="<?= $id ?>"
                        data-autor="<?= h($foto['autor']) ?>"
                        data-src="<?= h($src) ?>"
                        data-extensao="<?= h($extensao) ?>"
                        data-curtidas="<?= (int) $foto['curtidas'] ?>">
                    <label class="selecao-foto-wrap absolute left-2 top-2 z-10 hidden rounded-full bg-black/80 p-2" aria-label="Selecionar foto para exclusão">
                        <input class="selecao-foto h-5 w-5 accent-carmim" type="checkbox" value="<?= $id ?>" aria-label="Selecionar foto de <?= h($foto['autor']) ?>">
                    </label>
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

    <footer data-reveal class="mt-10 flex flex-col items-center gap-2 text-center">
        <img src="assets/img/logo-atmk.png" alt="Geração ATMK" width="1122" height="869" class="h-auto w-14 opacity-90">
        <p class="fonte-dados text-[12px] text-zinc-500">Geração Atômika 2026 • 12 e 13 de dezembro</p>
    </footer>
</main>

<!-- ===================== BOTÃO FLUTUANTE (+) ===================== -->
<?php if (!$encerrado): ?>
    <button type="button" id="btnGerenciar" aria-pressed="false"
            class="fixed bottom-5 left-5 z-40 rounded-full border border-mostarda/50 bg-card/95 px-4 py-3 fonte-dados text-xs text-mostarda shadow-lg"
            style="bottom: calc(1.25rem + env(safe-area-inset-bottom));" <?= empty($fotos) ? 'hidden' : '' ?>>GERENCIAR FOTOS</button>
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

                <span class="fonte-dados mb-1 block text-sm text-zinc-300">Fotos (você pode selecionar mais de uma)</span>
                <label for="inputFoto"
                       class="mb-4 flex min-h-[9rem] cursor-pointer flex-col items-center justify-center gap-2 overflow-hidden rounded-xl border border-dashed border-zinc-600 bg-fundo p-2 text-center">
                    <img id="previa" alt="Prévia da foto escolhida" class="hidden max-h-56 w-auto rounded-lg object-contain">
                    <span id="dicaFoto" class="fonte-dados text-sm text-zinc-400">Toque para tirar uma foto ou escolher várias da galeria</span>
                </label>
                <input id="inputFoto" name="foto" type="file" accept="image/*" multiple required class="sr-only">
                <p id="quantidadeFotos" class="fonte-dados mb-3 hidden text-xs text-mostarda" aria-live="polite"></p>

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
            <div class="border-t border-borda px-4 py-3">
                <div class="grid gap-2 text-xs">
                    <p class="fonte-dados text-zinc-400">Curtiram: <span id="nomesCurtiram" class="text-zinc-200">Ainda sem curtidas identificadas</span></p>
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
    <div id="modalNomeCurtida" class="fixed inset-0 z-[70] hidden" role="dialog" aria-modal="true" aria-labelledby="tituloNomeCurtida">
        <div class="absolute inset-0 bg-black/80" data-cancelar-nome-curtida></div>
        <div class="relative flex h-full items-center justify-center p-4">
            <form id="formNomeCurtida" class="w-full max-w-sm rounded-3xl border border-borda bg-card p-5">
                <h2 id="tituloNomeCurtida" class="fonte-titulo mb-2 text-xl text-mostarda">Identifique sua curtida</h2>
                <p class="fonte-dados mb-4 text-sm text-zinc-300">Seu nome aparecerá junto à curtida. O nome é informado pelo próprio participante.</p>
                <label for="nomeCurtida" class="fonte-dados mb-1 block text-sm text-zinc-300">Seu nome</label>
                <input id="nomeCurtida" type="text" required minlength="2" maxlength="60" autocomplete="name" class="fonte-dados mb-3 w-full rounded-xl border border-borda bg-fundo px-4 py-3 text-base text-white">
                <p id="erroNomeCurtida" class="mb-3 hidden rounded-xl border border-carmim bg-carmim/10 px-3 py-2 fonte-dados text-sm text-white" role="alert"></p>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <button type="button" data-cancelar-nome-curtida class="chip min-w-0 w-full fonte-dados">CANCELAR</button>
                    <button type="submit" class="gradiente-marca min-w-0 w-full rounded-full px-4 py-3 fonte-dados text-sm text-white">CONTINUAR</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalExclusaoLote" class="fixed inset-0 z-[70] hidden" role="dialog" aria-modal="true" aria-labelledby="tituloExclusaoLote">
        <div class="absolute inset-0 bg-black/80" data-cancelar-lote></div>
        <div class="relative flex h-full items-center justify-center p-4">
            <form id="formExclusaoLote" class="w-full max-w-sm rounded-3xl border border-borda bg-card p-5">
                <h2 id="tituloExclusaoLote" class="fonte-titulo mb-2 text-xl text-mostarda">Excluir fotos selecionadas</h2>
                <p id="resumoExclusaoLote" class="fonte-dados mb-4 text-sm text-zinc-300"></p>
                <label for="senhaExclusaoLote" class="fonte-dados mb-1 block text-sm text-zinc-300">Senha de exclusão</label>
                <input id="senhaExclusaoLote" type="password" required autocomplete="current-password" class="fonte-dados mb-3 w-full rounded-xl border border-borda bg-fundo px-4 py-3 text-base text-white">
                <p id="erroExclusaoLote" class="mb-3 hidden rounded-xl border border-carmim bg-carmim/10 px-3 py-2 fonte-dados text-sm text-white" role="alert"></p>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <button type="button" data-cancelar-lote class="chip min-w-0 w-full fonte-dados">CANCELAR</button>
                    <button id="confirmarExclusaoLote" type="submit" class="min-w-0 w-full rounded-full bg-carmim px-4 py-3 fonte-titulo text-sm text-white disabled:opacity-60">EXCLUIR</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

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
    let prazoEncerrado = ENCERRADO || MS_PARA_ENCERRAR <= 0;
    const LS_NOME = 'atmk_nome';
    const LS_NOME_CURTIDA = 'atmk_nome_curtidas';
    const LS_CURTIDAS = 'atmk_curtidas';

    const $  = (seletor, raiz = document) => raiz.querySelector(seletor);
    const $$ = (seletor, raiz = document) => Array.from(raiz.querySelectorAll(seletor));

    /* ---------- localStorage seguro (modo anônimo pode bloquear) ---------- */
    const lsGet = (chave, padrao) => { try { const v = localStorage.getItem(chave); return v === null ? padrao : v; } catch (e) { return padrao; } };
    const lsSet = (chave, valor) => { try { localStorage.setItem(chave, valor); } catch (e) { /* ignora */ } };

    /* ---------- Contagem regressiva e trava local no encerramento ---------- */
    const contadorPrazo = $('#contagemPrazo');
    let prazoTimer = null;
    function bloquearAcoesPorPrazo() {
        prazoEncerrado = true;
        const fab = $('#fab');
        if (fab) { fab.disabled = true; fab.setAttribute('aria-disabled', 'true'); }
        ['#viewerCurtir', '#viewerExcluir', '#btnEnviar', '#btnConfirmarExclusao', '#btnGerenciar', '#selecionarAutor', '#limparSelecao', '#excluirSelecionadas', '#confirmarExclusaoLote', '#nomeCurtida', '#senhaExclusaoLote'].forEach((seletor) => {
            const botao = $(seletor);
            if (botao) botao.disabled = true;
        });
        ['#inputNome', '#inputFoto', '#senhaExclusao', '#autorParaExcluir'].forEach((seletor) => {
            const campo = $(seletor);
            if (campo) campo.disabled = true;
        });
        $$('.selecao-foto').forEach((caixa) => { caixa.disabled = true; });
        if (contadorPrazo) contadorPrazo.textContent = 'Envios encerrados';
        if (prazoTimer) clearInterval(prazoTimer);
        setTimeout(() => location.reload(), 1500);
    }
    if (!prazoEncerrado && contadorPrazo) {
        const limiteCliente = Date.now() + MS_PARA_ENCERRAR;
        const atualizarPrazo = () => {
            const restante = limiteCliente - Date.now();
            if (restante <= 0) { bloquearAcoesPorPrazo(); return; }
            const totalSegundos = Math.floor(restante / 1000);
            const dias = Math.floor(totalSegundos / 86400);
            const horas = Math.floor((totalSegundos % 86400) / 3600);
            const minutos = Math.floor((totalSegundos % 3600) / 60);
            const segundos = totalSegundos % 60;
            const dois = (n) => String(n).padStart(2, '0');
            contadorPrazo.textContent = 'Envios encerram em ' + (dias ? dias + 'd ' : '') + dois(horas) + ':' + dois(minutos) + ':' + dois(segundos);
        };
        atualizarPrazo();
        prazoTimer = setInterval(atualizarPrazo, 1000);
    }

    /* ---------- Aviso rápido ---------- */
    const toast = $('#toast');
    let toastTimer = null;
    function avisar(texto) {
        toast.textContent = texto;
        toast.classList.remove('toast-entrada');
        toast.classList.remove('hidden');
        void toast.offsetWidth;
        toast.classList.add('toast-entrada');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.classList.add('hidden');
            toast.classList.remove('toast-entrada');
        }, 2600);
    }

    /* ---------- Filtros por autor ---------- */
    const normalizar = (s) => String(s ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    const chips = $$('.chip[data-autor]');
    const itens = $$('.foto-item');
    const timersFiltro = new Map();
    const movimentoReduzido = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const comportamentoRolagem = movimentoReduzido ? 'auto' : 'smooth';

    function abrirModal(modal, origem = null, alvo = null) {
        if (!modal) return;
        modal.classList.remove('modal-saindo');
        modal.classList.remove('hidden');
        if (origem && alvo) {
            const a = origem.getBoundingClientRect();
            const b = alvo.getBoundingClientRect();
            alvo.style.setProperty('--origem-x', (a.left + a.width / 2 - b.left - b.width / 2) + 'px');
            alvo.style.setProperty('--origem-y', (a.top + a.height / 2 - b.top - b.height / 2) + 'px');
            alvo.style.setProperty('--origem-escala', String(Math.min(a.width / b.width, a.height / b.height)));
        }
        modal.classList.add('modal-entrando');
        setTimeout(() => modal.classList.remove('modal-entrando'), movimentoReduzido ? 0 : 600);
    }
    function fecharModal(modal, aoFechar = null) {
        if (!modal || modal.classList.contains('hidden') || modal.classList.contains('modal-saindo')) return;
        modal.classList.remove('modal-entrando');
        if (movimentoReduzido) {
            modal.classList.add('hidden');
            if (aoFechar) aoFechar();
            return;
        }
        modal.classList.add('modal-saindo');
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('modal-saindo');
            if (aoFechar) aoFechar();
        }, 360);
    }

    /* Um nome por navegador identifica as novas curtidas. */
    let nomeCurtidor = lsGet(LS_NOME_CURTIDA, lsGet('atmk_nome_votos', '')).trim();
    let continuarAposNome = null;
    const modalNomeCurtida = $('#modalNomeCurtida');
    const formNomeCurtida = $('#formNomeCurtida');
    function solicitarNomeCurtida(continuar) {
        if (prazoEncerrado || !modalNomeCurtida) return;
        continuarAposNome = continuar;
        $('#nomeCurtida').value = nomeCurtidor || lsGet(LS_NOME, '');
        $('#erroNomeCurtida').classList.add('hidden');
        abrirModal(modalNomeCurtida);
        $('#nomeCurtida').focus();
    }
    if (formNomeCurtida) {
        formNomeCurtida.addEventListener('submit', (evento) => {
            evento.preventDefault();
            if (prazoEncerrado) return;
            const nome = $('#nomeCurtida').value.replace(/\s+/g, ' ').trim();
            if (nome.length < 2 || nome.length > 60) {
                $('#erroNomeCurtida').textContent = 'Digite um nome entre 2 e 60 caracteres.';
                $('#erroNomeCurtida').classList.remove('hidden');
                return;
            }
            nomeCurtidor = nome;
            lsSet(LS_NOME_CURTIDA, nomeCurtidor);
            const continuar = continuarAposNome;
            continuarAposNome = null;
            fecharModal(modalNomeCurtida);
            if (continuar) continuar();
        });
        $$('[data-cancelar-nome-curtida]').forEach((el) => el.addEventListener('click', () => {
            continuarAposNome = null;
            fecharModal(modalNomeCurtida);
        }));
    }

    /* Realce de cursor nos controles e partículas curtas em canvas ao clicar. */
    if (!movimentoReduzido) {
        $$('.gradiente-marca, .chip').forEach((controle) => {
            controle.addEventListener('pointermove', (evento) => {
                if (evento.pointerType !== 'mouse') return;
                const rect = controle.getBoundingClientRect();
                controle.style.setProperty('--pointer-x', (evento.clientX - rect.left) + 'px');
                controle.style.setProperty('--pointer-y', (evento.clientY - rect.top) + 'px');
            }, { passive: true });
        });
        const canvas = document.createElement('canvas');
        canvas.id = 'efeitosCanvas';
        canvas.setAttribute('aria-hidden', 'true');
        document.body.appendChild(canvas);
        const contexto = canvas.getContext('2d');
        const particulas = [];
        let quadro = 0;
        let escalaCanvas = 1;
        const redimensionarCanvas = () => {
            escalaCanvas = Math.min(window.devicePixelRatio || 1, 1.5);
            canvas.width = Math.round(window.innerWidth * escalaCanvas);
            canvas.height = Math.round(window.innerHeight * escalaCanvas);
            contexto.setTransform(escalaCanvas, 0, 0, escalaCanvas, 0, 0);
        };
        redimensionarCanvas();
        window.addEventListener('resize', redimensionarCanvas, { passive: true });
        function desenharParticulas(agora) {
            contexto.clearRect(0, 0, window.innerWidth, window.innerHeight);
            for (let i = particulas.length - 1; i >= 0; i--) {
                const p = particulas[i];
                const progresso = (agora - p.inicio) / p.duracao;
                if (progresso >= 1) { particulas.splice(i, 1); continue; }
                p.x += p.vx; p.y += p.vy; p.vy += .025;
                contexto.globalAlpha = 1 - progresso;
                contexto.fillStyle = p.cor;
                contexto.beginPath();
                contexto.arc(p.x, p.y, p.raio * (1 - progresso * .45), 0, Math.PI * 2);
                contexto.fill();
            }
            contexto.globalAlpha = 1;
            if (particulas.length) quadro = requestAnimationFrame(desenharParticulas);
            else { quadro = 0; contexto.clearRect(0, 0, window.innerWidth, window.innerHeight); }
        }
        document.addEventListener('pointerdown', (evento) => {
            if (!evento.target.closest('button, a[download]')) return;
            const cores = ['#EAB856', '#DF642B', '#C62332'];
            for (let i = 0; i < 7; i++) {
                const angulo = (Math.PI * 2 * i / 7) + Math.random() * .28;
                const velocidade = 1.1 + Math.random() * 1.6;
                particulas.push({ x: evento.clientX, y: evento.clientY, vx: Math.cos(angulo) * velocidade, vy: Math.sin(angulo) * velocidade - .5, raio: 1.5 + Math.random() * 1.4, cor: cores[i % cores.length], inicio: performance.now(), duracao: 420 });
            }
            if (!quadro) quadro = requestAnimationFrame(desenharParticulas);
        }, { passive: true });
    }

    /* ---------- Revelação discreta dos cards ao entrar na tela ---------- */
    if (!movimentoReduzido && 'IntersectionObserver' in window) {
        const observador = new IntersectionObserver((entradas, obs) => {
            entradas.forEach((entrada) => {
                if (!entrada.isIntersecting) return;
                entrada.target.classList.add('visivel');
                obs.unobserve(entrada.target);
            });
        }, { rootMargin: '0px 0px 48px 0px', threshold: 0.01 });
        const elementosRevelar = $$('[data-reveal]');
        elementosRevelar.forEach((item, indice) => {
            item.style.transitionDelay = Math.min(indice % 8, 6) * 55 + 'ms';
            observador.observe(item);
        });
        document.body.classList.add('reveal-ready');
    }

    itens.forEach((el) => { el.dataset.chave = normalizar(el.dataset.autor); });
    chips.forEach((chip) => { chip.dataset.chave = normalizar(chip.dataset.autor); });

    function filtrar(chave) {
        chips.forEach((chip) => {
            const ativo = chip.dataset.chave === chave;
            chip.classList.toggle('chip-ativo', ativo);
            chip.setAttribute('aria-pressed', ativo ? 'true' : 'false');
            if (ativo) chip.scrollIntoView({ inline: 'center', block: 'nearest', behavior: comportamentoRolagem });
        });
        itens.forEach((el) => {
            const mostrar = chave === '' || el.dataset.chave === chave;
            clearTimeout(timersFiltro.get(el));
            if (mostrar) {
                const estavaOculto = el.classList.contains('hidden');
                el.classList.remove('filtrando-saida', 'hidden');
                if (estavaOculto && !movimentoReduzido) {
                    el.classList.remove('filtrando-entrada');
                    void el.offsetWidth;
                    el.classList.add('filtrando-entrada');
                    setTimeout(() => el.classList.remove('filtrando-entrada'), 300);
                }
            } else if (!el.classList.contains('hidden')) {
                if (movimentoReduzido) { el.classList.add('hidden'); return; }
                el.classList.add('filtrando-saida');
                timersFiltro.set(el, setTimeout(() => {
                    el.classList.add('hidden');
                    el.classList.remove('filtrando-saida');
                    timersFiltro.delete(el);
                }, 210));
            }
        });
        const grade = $('#grade');
        if (grade) {
            const topo = grade.getBoundingClientRect().top + window.scrollY - 70;
            if (window.scrollY > topo) window.scrollTo({ top: Math.max(0, topo), behavior: comportamentoRolagem });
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
        if (prazoEncerrado || !id || ocupados.has(id)) return;
        if (!nomeCurtidor) { solicitarNomeCurtida(() => alternarCurtida(id)); return; }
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
                body: new URLSearchParams({ id: String(id), acao, nome: nomeCurtidor })
            });
            const dados = await resposta.json();
            if (!resposta.ok || !dados.ok) throw new Error(dados.erro || 'Falha ao curtir');
            contagens.set(id, Number(dados.curtidas));
            if (fotoAtual === id) carregarCurtidas(id);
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
    const nomesCurtiram = $('#nomesCurtiram');
    let fotoAtual = null;

    async function carregarCurtidas(id) {
        nomesCurtiram.textContent = 'Carregando…';
        try {
            const resposta = await fetch('votos.php?id=' + encodeURIComponent(id), { headers: { 'Accept': 'application/json' } });
            const dados = await resposta.json();
            if (!resposta.ok || !dados.ok || fotoAtual !== id) return;
            nomesCurtiram.textContent = dados.curtidas.length ? dados.curtidas.join(', ') : 'Ainda sem curtidas identificadas';
        } catch (e) {
            if (fotoAtual === id) nomesCurtiram.textContent = 'Não foi possível carregar';
        }
    }

    function abrirViewer(el) {
        fotoAtual = Number(el.dataset.id);
        viewerImg.src = el.dataset.src;
        viewerImg.alt = 'Foto enviada por ' + el.dataset.autor;
        viewerAutor.textContent = el.dataset.autor;
        viewerBaixar.href = el.dataset.src;
        viewerBaixar.setAttribute('download', 'geracao-atomika-' + fotoAtual + '.' + el.dataset.extensao);
        viewerCurtir.dataset.curtir = String(fotoAtual);
        renderCurtida(fotoAtual);
        carregarCurtidas(fotoAtual);
        abrirModal(viewer);
        document.body.classList.add('overflow-hidden');
        $('#viewerFechar').focus();
    }
    function fecharViewer() {
        fecharModal(viewer, () => {
            viewerImg.removeAttribute('src');
            viewerCurtir.dataset.curtir = '';
            fotoAtual = null;
            document.body.classList.remove('overflow-hidden');
        });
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
            fecharModal(modalExclusao, () => {
                senhaExclusao.value = '';
                erroExclusao.classList.add('hidden');
                btnConfirmarExclusao.disabled = prazoEncerrado;
            });
        }

        $('#viewerExcluir').addEventListener('click', () => {
            if (!fotoAtual) return;
            senhaExclusao.value = '';
            erroExclusao.classList.add('hidden');
            abrirModal(modalExclusao);
            senhaExclusao.focus();
        });
        $$('[data-cancelar-exclusao]').forEach((el) => el.addEventListener('click', fecharExclusao));

        formExclusao.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (prazoEncerrado || !fotoAtual || !senhaExclusao.value) return;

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
                btnConfirmarExclusao.disabled = prazoEncerrado;
                senhaExclusao.value = '';
                senhaExclusao.focus();
            }
        });
    }

    const grade = $('#grade');
    const btnGerenciar = $('#btnGerenciar');
    const barraGerencia = $('#barraGerencia');
    const caixasSelecao = $$('.selecao-foto');
    const botaoExcluirSelecionadas = $('#excluirSelecionadas');
    const modalExclusaoLote = $('#modalExclusaoLote');
    const modoGerencia = { ativo: false };
    let autorLotePendente = '';
    function atualizarSelecao() {
        const total = caixasSelecao.filter((caixa) => caixa.checked).length;
        if (botaoExcluirSelecionadas) {
            botaoExcluirSelecionadas.textContent = 'Excluir selecionadas (' + total + ')';
            botaoExcluirSelecionadas.disabled = total === 0 || prazoEncerrado;
        }
    }
    if (btnGerenciar && barraGerencia) {
        btnGerenciar.addEventListener('click', () => {
            modoGerencia.ativo = !modoGerencia.ativo;
            btnGerenciar.setAttribute('aria-pressed', modoGerencia.ativo ? 'true' : 'false');
            btnGerenciar.textContent = modoGerencia.ativo ? 'FECHAR GERENCIAMENTO' : 'GERENCIAR FOTOS';
            barraGerencia.hidden = !modoGerencia.ativo;
            caixasSelecao.forEach((caixa) => caixa.closest('.selecao-foto-wrap').classList.toggle('hidden', !modoGerencia.ativo));
            if (!modoGerencia.ativo) caixasSelecao.forEach((caixa) => { caixa.checked = false; });
            atualizarSelecao();
        });
        caixasSelecao.forEach((caixa) => caixa.addEventListener('change', atualizarSelecao));
        $('#selecionarAutor').addEventListener('click', () => {
            const nome = $('#autorParaExcluir').value;
            if (!nome) { avisar('Escolha o nome de uma pessoa.'); return; }
            autorLotePendente = nome;
            $('#resumoExclusaoLote').textContent = 'Todas as fotos enviadas por ' + nome + ' serão removidas. A exclusão é permanente.';
            $('#erroExclusaoLote').classList.add('hidden');
            $('#senhaExclusaoLote').value = '';
            abrirModal(modalExclusaoLote);
            $('#senhaExclusaoLote').focus();
        });
        $('#limparSelecao').addEventListener('click', () => {
            caixasSelecao.forEach((caixa) => { caixa.checked = false; });
            atualizarSelecao();
        });
        botaoExcluirSelecionadas.addEventListener('click', () => {
            if (prazoEncerrado) return;
            const total = caixasSelecao.filter((caixa) => caixa.checked).length;
            if (!total) return;
            autorLotePendente = '';
            $('#resumoExclusaoLote').textContent = 'Você selecionou ' + total + (total === 1 ? ' foto. ' : ' fotos. ') + 'A exclusão é permanente.';
            $('#erroExclusaoLote').classList.add('hidden');
            $('#senhaExclusaoLote').value = '';
            abrirModal(modalExclusaoLote);
            $('#senhaExclusaoLote').focus();
        });
    }
    if (modalExclusaoLote) {
        const formulario = $('#formExclusaoLote');
        const botaoConfirmar = $('#confirmarExclusaoLote');
        $$('[data-cancelar-lote]').forEach((el) => el.addEventListener('click', () => {
            autorLotePendente = '';
            fecharModal(modalExclusaoLote);
        }));
        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            if (prazoEncerrado) return;
            const ids = caixasSelecao.filter((caixa) => caixa.checked).map((caixa) => Number(caixa.value));
            if (!autorLotePendente && !ids.length) return;
            botaoConfirmar.disabled = true;
            $('#erroExclusaoLote').classList.add('hidden');
            try {
                const resposta = await fetch('excluir-multiplas.php', {
                    method: 'POST', headers: { 'Accept': 'application/json' },
                    body: new URLSearchParams(autorLotePendente
                        ? { autor: autorLotePendente, senha: $('#senhaExclusaoLote').value }
                        : { ids: JSON.stringify(ids), senha: $('#senhaExclusaoLote').value })
                });
                const dados = await resposta.json();
                if (!resposta.ok || !dados.ok) throw new Error(dados.erro || 'Não foi possível excluir as fotos.');
                location.reload();
            } catch (erro) {
                $('#erroExclusaoLote').textContent = erro.message || 'Falha ao excluir as fotos.';
                $('#erroExclusaoLote').classList.remove('hidden');
                botaoConfirmar.disabled = prazoEncerrado;
                $('#senhaExclusaoLote').value = '';
                $('#senhaExclusaoLote').focus();
            }
        });
    }
    if (grade) {
        grade.addEventListener('click', (e) => {
            const btnCurtir = e.target.closest('[data-curtir]');
            if (btnCurtir) { e.stopPropagation(); alternarCurtida(Number(btnCurtir.dataset.curtir)); return; }
            if (e.target.closest('.selecao-foto-wrap')) { e.stopPropagation(); return; }
            if (e.target.closest('a[download]')) return; // deixa o download acontecer
            const foto = e.target.closest('.foto-item');
            if (foto && !modoGerencia.ativo) abrirViewer(foto);
        });
        grade.addEventListener('keydown', (e) => {
            if (modoGerencia.ativo) return;
            if ((e.key === 'Enter' || e.key === ' ') && e.target.classList.contains('foto-item')) {
                e.preventDefault();
                abrirViewer(e.target);
            }
        });
    }

    /* ---------- Modal de envio (só existe antes do prazo) ---------- */
    const modalEnvio = $('#modalEnvio');
    let fecharEnvioSuave = null;
    if (modalEnvio) {
        const fab = $('#fab');
        const form = $('#formEnvio');
        const inputNome = $('#inputNome');
        const inputFoto = $('#inputFoto');
        const previa = $('#previa');
        const dicaFoto = $('#dicaFoto');
        const quantidadeFotos = $('#quantidadeFotos');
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
            if (prazoEncerrado) return;
            inputNome.value = lsGet(LS_NOME, '');
            limparErro();
            abrirModal(modalEnvio, fab, form);
            document.body.classList.add('overflow-hidden');
            if (!inputNome.value) inputNome.focus();
        }
        function fecharEnvio() {
            if (enviando) return;
            fecharModal(modalEnvio, () => document.body.classList.remove('overflow-hidden'));
        }
        fecharEnvioSuave = fecharEnvio;

        fab.addEventListener('click', abrirEnvio);
        $$('[data-fechar-envio]').forEach((el) => el.addEventListener('click', fecharEnvio));

        inputFoto.addEventListener('change', () => {
            limparErro();
            if (urlPrevia) { URL.revokeObjectURL(urlPrevia); urlPrevia = null; }
            const arquivos = Array.from(inputFoto.files || []);
            const arquivo = arquivos[0];
            if (!arquivo) {
                previa.classList.add('hidden');
                quantidadeFotos.classList.add('hidden');
                dicaFoto.textContent = 'Toque para tirar uma foto ou escolher da galeria';
                dicaFoto.classList.remove('hidden');
                return;
            }
            urlPrevia = URL.createObjectURL(arquivo);
            previa.src = urlPrevia;
            previa.classList.remove('hidden');
            dicaFoto.classList.add('hidden');
            quantidadeFotos.textContent = arquivos.length + (arquivos.length === 1 ? ' foto selecionada' : ' fotos selecionadas');
            quantidadeFotos.classList.remove('hidden');
        });

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            if (prazoEncerrado || enviando) return;
            limparErro();

            const nome = inputNome.value.replace(/\s+/g, ' ').trim();
            const arquivos = Array.from(inputFoto.files || []);
            if (nome.length < 2) { mostrarErro('Digite seu nome para enviar a foto.'); inputNome.focus(); return; }
            if (!arquivos.length) { mostrarErro('Escolha pelo menos uma foto para enviar.'); return; }

            lsSet(LS_NOME, nome);

            enviando = true;
            btnEnviar.disabled = true;
            btnEnviar.textContent = 'ENVIANDO 0/' + arquivos.length + '...';
            progressoBox.classList.remove('hidden');
            barra.style.width = '0%';
            textoProgresso.textContent = 'Preparando ' + arquivos.length + (arquivos.length === 1 ? ' foto...' : ' fotos...');

            const finalizarComErro = (msg) => {
                enviando = false;
                btnEnviar.disabled = prazoEncerrado;
                btnEnviar.textContent = 'ENVIAR PARA O MURAL';
                progressoBox.classList.add('hidden');
                mostrarErro(msg);
            };
            const enviarArquivo = (arquivo, indice) => new Promise((resolve, reject) => {
                const dados = new FormData();
                dados.append('nome', nome);
                dados.append('foto', arquivo);
                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'upload.php');
                xhr.timeout = 180000;
                xhr.upload.onprogress = (ev) => {
                    if (!ev.lengthComputable) return;
                    const progresso = Math.min(1, ev.loaded / ev.total);
                    const pct = Math.round(((indice + progresso) / arquivos.length) * 100);
                    barra.style.width = pct + '%';
                    textoProgresso.textContent = 'Foto ' + (indice + 1) + ' de ' + arquivos.length + (progresso < 1 ? ' · enviando ' + Math.round(progresso * 100) + '%' : ' · processando');
                };
                xhr.onload = () => {
                    let resposta = null;
                    try { resposta = JSON.parse(xhr.responseText); } catch (e) { /* resposta inválida */ }
                    if (xhr.status >= 200 && xhr.status < 300 && resposta && resposta.ok) resolve();
                    else reject(new Error((resposta && resposta.erro) || 'Não foi possível enviar a foto ' + (indice + 1) + '.'));
                };
                xhr.onerror = () => reject(new Error('Sem conexão. Verifique sua internet.'));
                xhr.ontimeout = () => reject(new Error('O envio demorou demais. Tente novamente.'));
                xhr.send(dados);
            });
            (async () => {
                let enviados = 0;
                try {
                    for (let i = 0; i < arquivos.length; i++) {
                        if (prazoEncerrado) throw new Error('O prazo de envios terminou.');
                        await enviarArquivo(arquivos[i], i);
                        enviados++;
                        btnEnviar.textContent = 'ENVIANDO ' + enviados + '/' + arquivos.length + '...';
                    }
                    barra.style.width = '100%';
                    textoProgresso.textContent = enviados + (enviados === 1 ? ' foto enviada!' : ' fotos enviadas!');
                    setTimeout(() => location.reload(), 900);
                } catch (erro) {
                    const prefixo = enviados ? enviados + ' de ' + arquivos.length + ' fotos foram enviadas. ' : '';
                    finalizarComErro(prefixo + (erro.message || 'Falha durante o envio.'));
                }
            })();
        });
    }

    /* ---------- Tecla Esc ---------- */
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (modalExclusao && !modalExclusao.classList.contains('hidden')) {
            modalExclusao.querySelector('[data-cancelar-exclusao]').click();
            return;
        }
        if (modalExclusaoLote && !modalExclusaoLote.classList.contains('hidden')) {
            modalExclusaoLote.querySelector('[data-cancelar-lote]').click();
            return;
        }
        if (modalNomeCurtida && !modalNomeCurtida.classList.contains('hidden')) {
            modalNomeCurtida.querySelector('[data-cancelar-nome-curtida]').click();
            return;
        }
        if (!viewer.classList.contains('hidden')) { fecharViewer(); return; }
        if (modalEnvio && !modalEnvio.classList.contains('hidden')) {
            if (!document.querySelector('#btnEnviar:disabled')) {
                if (fecharEnvioSuave) fecharEnvioSuave();
            }
        }
    });
})();
</script>
</body>
</html>
