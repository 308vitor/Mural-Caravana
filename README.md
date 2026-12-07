# Mural da Caravana

Aplicacao PHP para exibir fotos enviadas ao mural do evento.

## Configuracao local

1. Crie o banco MySQL executando `banco.sql`. Se o banco já existir, execute o arquivo novamente para criar a tabela de configurações.
2. Copie `config.example.php` para `config.php` e configure as credenciais do MySQL.
3. Configure a senha de exclusão pelo terminal com `php configurar-senha-exclusao.php` e informe a senha quando solicitado. O script grava somente o hash no banco e só pode ser executado pela linha de comando.
4. Inicie o servidor local com `.\iniciar-servidor.ps1` no PowerShell.
5. Acesse http://localhost:3000.

`config.php` e as fotos em `uploads/` sao locais e nao sao enviados ao Git.

O envio e a exclusao de publicacoes ficam indisponiveis a partir de `2026-12-17 00:00:00` (quarta-feira, 16/12, as 23:59). A exclusao exige a senha configurada no banco.
