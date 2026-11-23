# Controle de Fotos e Solicitações (PHP + SQLite)

Aplicativo web responsivo, com arquivos separados HTML (templates PHP), CSS, JavaScript e PHP.

## Recursos
- Administrador cria subcontratos e solicitações; visualiza todos os registros.
- Cada subcontrato entra com seu próprio e-mail/senha e **só acessa seus registros**.
- Pedido do cliente = **urgente**; checagem = **normal**.
- Status **vermelho: não feita** e **verde: concluída**.
- Solicitações com nome do local, subtítulo, relatório, fotos e descrição da conclusão.
- Fotos armazenadas fora da pasta pública lógica, com acesso autenticado via `photo.php`.
- Fotos removidas após 3 dias da conclusão, mantendo o registro e a descrição.
- Filtros por subcontrato, status e categoria.

## Requisitos
PHP 8.1+, extensões PDO_SQLITE, fileinfo e mbstring, servidor Apache/Nginx com HTTPS. O diretório `storage/` precisa ser gravável pelo PHP. Configure `upload_max_filesize=8M` ou mais e `post_max_size=70M` ou mais.

## Instalação
1. Copie os arquivos para um servidor PHP com HTTPS.
2. **Recomendado:** configure o document root para a pasta do app e **bloqueie HTTP em `/storage` e `/includes`**. O `.htaccess` protege `storage` no Apache, mas **não** no Nginx; configure o bloqueio nele. Idealmente mova `storage` para fora do document root e ajuste `ROOT`/caminhos.
3. Acesse `/setup.php` para criar o administrador (só funciona enquanto não houver administrador).
4. Entre em `/index.php`, crie os subcontratos e depois as solicitações.
5. Configure um cron diário: `0 3 * * * /usr/bin/php /CAMINHO/DO/APP/cleanup.php`. **Sem cron, as fotos não são apagadas automaticamente.**

## Estrutura
- `index.php`: login
- `setup.php`: primeiro administrador
- `dashboard.php`: cartões, filtros, contadores
- `subcontractors.php`: contas dos subcontratos
- `new.php`: cadastro de solicitações
- `request.php`: detalhes, anexos, conclusão
- `photo.php`: acesso controlado às fotos
- `cleanup.php`: remoção automática por cron
- `includes/bootstrap.php`: banco, autenticação, segurança, uploads
- `includes/layout.php`: HTML comum
- `assets/css/style.css`: visual responsivo
- `assets/js/app.js`: interações
- `storage/app.sqlite`: banco criado automaticamente
- `storage/uploads`: fotos enviadas

## Observações de produção
Este é um **MVP funcional**, não uma solução corporativa auditada. Antes de uso com clientes reais: backups criptografados, rate limiting no login, recuperação segura de senha, logs de auditoria, política de retenção e consentimento, controle de tamanho total do armazenamento, monitoramento do cron, antivírus de uploads quando necessário, configuração de servidor e testes de segurança. O aplicativo não envia notificações nem possui exclusão/edição de subcontratos.
