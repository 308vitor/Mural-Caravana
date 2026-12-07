# Mural da Caravana — Geração Atômika 2026

Mural colaborativo de fotos da caravana da Geração Atômika, nos dias **12 e 13 de dezembro de 2026**. A interface organiza as publicações em uma grade responsiva tipo Pinterest; cada foto mostra o autor e as curtidas, pode ser aberta em um visualizador e baixada.

## Visão geral

- Participantes enviam uma foto e informam o nome que será exibido.
- As publicações podem ser filtradas por autor e curtidas enquanto o mural está aberto.
- O encerramento transforma a página em uma galeria somente para leitura: as fotos podem continuar sendo visualizadas e baixadas, mas não são aceitos novos envios, curtidas ou exclusões.
- A identidade visual usa fundo escuro `#0A0A0A`, com faixas e gradientes nas cores mostarda `#EAB856`, laranja `#DF642B` e vermelho/carmim `#C62332`.
- `Sansgeo.otf` é usada nos títulos e `Andale Mono.ttf` nos textos de dados.
- Os logos `logo-26.png`, `logo-atmk.png` e `logo-foguete.png` aparecem no cabeçalho, rodapé e estado vazio do mural.

## Prazo e congelamento

O prazo está definido para **quarta-feira, 16 de dezembro de 2026, às 23:59**, no fuso `America/Sao_Paulo`. A constante correspondente é `ENCERRAMENTO_ENVIOS = '2026-12-17 00:00:00'` em `config.php`; o código define o fuso PHP como `America/Sao_Paulo` e compara o horário atual com esse limite.

Para testar o congelamento localmente:

1. Abra o `config.php` local e troque temporariamente `ENCERRAMENTO_ENVIOS` por uma data passada, por exemplo `'2026-01-01 00:00:00'`.
2. Recarregue o mural. O botão de envio e a opção de exclusão não serão exibidos; curtidas também ficam desativadas.
3. O servidor aplica o bloqueio nos endpoints, mesmo se alguém tentar chamá-los diretamente.
4. Restaure `'2026-12-17 00:00:00'` depois do teste.

As fotos e os dados existentes não são apagados pelo congelamento.

## Arquivos e arquitetura

O projeto é PHP sem framework, com dados em MySQL acessados por `mysqli`.

| Arquivo/pasta | Função |
| --- | --- |
| `banco.sql` | Cria o banco `mural_evento`, a tabela `fotos` e a tabela `configuracoes`, usada para guardar o hash da senha de exclusão. O script termina com uma consulta de visualização das fotos. |
| `config.php` | Configuração local não versionada: credenciais do MySQL, modo de depuração, prazo e diretório de uploads. Define a conexão `mysqli`, o fuso horário e funções auxiliares. Crie-o a partir de `config.example.php`. |
| `config.example.php` | Modelo versionado de configuração, sem credenciais reais; por padrão, `DEBUG` está desativado. |
| `index.php` | Página principal. Consulta até 500 fotos mais recentes, monta a grade, filtros por autor, contadores, visualizador, download e formulário de envio. O navegador guarda localmente o nome informado e quais fotos aquele navegador marcou como curtidas. |
| `upload.php` | Endpoint POST de envio. Valida nome, método, arquivo recebido, formato de imagem e resolução (até 64 milhões de pixels). Aceita JPEG, PNG, GIF, WebP, BMP e AVIF quando reconhecido pelo PHP. Com GD, corrige a orientação EXIF e tenta redimensionar para no máximo 1280 px de largura, salvando em JPEG com qualidade 80; se o processamento não estiver disponível ou falhar, salva o original. Registra autor, arquivo, dimensões e curtidas no MySQL. |
| `curtir.php` | Endpoint POST de curtir/descurtir. Atualiza o contador no banco de forma atômica e rejeita alterações após o prazo. |
| `excluir.php` | Endpoint POST de exclusão. Confere a senha com `password_verify()` contra o hash no banco, verifica o prazo e remove o registro e o arquivo da publicação. |
| `configurar-senha-exclusao.php` | Comando somente de terminal para gravar o hash inicial da senha na tabela `configuracoes`. Recusa sobrescrever uma senha já configurada. |
| `iniciar-servidor.ps1` | Atalho PowerShell para iniciar o servidor PHP local na porta 3000; carrega `mbstring`, `gd` e `exif` e define limites de upload para esse processo. |
| `assets/fonts/` | Fontes locais `Sansgeo.otf` e `Andale Mono.ttf`. |
| `assets/img/` | Imagens locais `logo-26.png`, `logo-atmk.png` e `logo-foguete.png`. |
| `uploads/` | Destino das imagens enviadas. Atualmente contém apenas `.gitkeep`; arquivos de upload são ignorados pelo Git. |
| `.gitignore` | Mantém `config.php` e o conteúdo de `uploads/` fora do repositório. |

O SQL cria a tabela `fotos` com autor, nome do arquivo, dimensões, contador de curtidas e data de criação. A tabela `configuracoes` armazena o hash de exclusão, não a senha em texto puro. As curtidas são contagens compartilhadas no banco; a marca visual de curtida de cada navegador é mantida em `localStorage`.

O Tailwind CSS é carregado pelo CDN `cdn.tailwindcss.com`; portanto, a página precisa de acesso a esse serviço para gerar os estilos. As fontes e logos do projeto são servidos localmente.

## Como rodar localmente

### Requisitos

- MySQL 8.0 e MySQL Workbench 8.0.
- PHP CLI com `mysqli` habilitado e suporte a `mysqli_stmt::get_result()` (normalmente fornecido pelo mysqlnd).
- `gd` é recomendado para redimensionar e converter imagens; sem ele, o código tenta guardar o arquivo original.
- `mbstring` é usado para contar e padronizar nomes com acentos, mas há uma alternativa no código.
- O script local habilita `exif`; a leitura da orientação EXIF também tem implementação própria no `upload.php`.
- O navegador precisa acessar o CDN do Tailwind.

Confira os módulos disponíveis com `php -m`. A disponibilidade e a ativação dos módulos dependem da instalação local do PHP.

### Instalação

1. No MySQL Workbench 8.0, conecte-se ao servidor MySQL, abra `banco.sql` e execute o script inteiro. Ele cria o banco `mural_evento`, seleciona esse banco e cria `fotos` e `configuracoes`. Se o banco já existir, o script pode ser executado novamente para criar tabelas ausentes (`CREATE ... IF NOT EXISTS`).
2. Copie `config.example.php` para `config.php` na raiz do projeto:

   ```powershell
   Copy-Item config.example.php config.php
   ```

3. Edite o `config.php` local e configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASS` conforme a instalação do MySQL. O banco esperado pelo script é `mural_evento`.
4. Configure a senha de exclusão uma vez, depois de criar a tabela e ajustar o banco:

   ```powershell
   php configurar-senha-exclusao.php
   ```

   Informe a senha quando o terminal solicitar. O script grava o hash no banco e não inclui uma senha padrão no código.
5. Inicie o servidor local. No Windows, o atalho do projeto configura módulos e limites de upload:

   ```powershell
   .\iniciar-servidor.ps1
   ```

   Alternativamente, com as extensões e limites já configurados no PHP, execute na raiz:

   ```powershell
   php -S localhost:3000
   ```

6. Abra <http://localhost:3000>.

O servidor embutido do PHP é para desenvolvimento local, não para produção.

## Testes manuais

Não há uma suíte automatizada configurada neste repositório. Para conferir as funções pela interface:

1. Antes do prazo, envie uma imagem válida com um nome; confirme que aparece na grade após recarregar.
2. Filtre pelo autor e curta/descurta a foto. O contador é atualizado no banco; recarregar a página deve preservar a contagem.
3. Abra uma publicação, teste o download e, enquanto o mural estiver aberto, teste a exclusão com a senha configurada. Senha incorreta não deve remover a publicação.
4. Para testar o congelamento, use temporariamente uma data passada em `ENCERRAMENTO_ENVIOS`, recarregue a página e tente as ações pela interface. Os endpoints também devem rejeitar as alterações. Restaure a data original ao terminar.

## Deploy e cuidados

- Configure as credenciais do banco no `config.php` do servidor; não coloque credenciais, senhas ou hashes de produção em arquivos versionados. O `config.php` é ignorado pelo Git.
- Use `DEBUG = false` em produção para não exibir mensagens técnicas de erro.
- Sirva o site por HTTPS, especialmente porque a senha de exclusão é enviada ao servidor durante a requisição.
- Garanta que o processo PHP possa escrever em `uploads/` e que essa pasta permaneça persistente entre publicações/deploys. O banco guarda referências às imagens, mas o conteúdo da pasta não é versionado nem incluído em backups do Git.
- O atalho local configura `upload_max_filesize=20M` e `post_max_size=24M`; hospedagens precisam de limites compatíveis. O tamanho efetivo também depende da configuração do servidor e do PHP.
- Faça backup do banco MySQL e dos arquivos de `uploads/`.
- A senha de exclusão deve ser inicializada no banco de cada ambiente pelo comando `php configurar-senha-exclusao.php`; `banco.sql` cria a tabela, mas não insere uma senha.
- O domínio, os limites finais de PHP, as permissões e a persistência de arquivos dependem da hospedagem escolhida e precisam ser configurados nela.
