# Controle de Fotos e Solicitações (PHP + SQLite)

Aplicativo web responsivo, com arquivos separados HTML (templates PHP), CSS, JavaScript e PHP.

## Recursos

- Administrador cria subcontratos e solicitações; visualiza todos os registros.
- Cada subcontrato entra com seu próprio e-mail/senha e **só acessa seus registros**.
- Pedido do cliente = **urgente**; checagem = **normal**.
- Status **vermelho: não feita** e **verde: concluída**.
- Solicitações com nome do local, subtítulo, relatório, fotos e descrição da conclusão.
- Chat por solicitação entre o administrador e o subcontrato responsável, com identificação de autor e horário.
- Opção para manter o login no dispositivo por 30 dias, sem armazenar a senha no navegador.
- Dashboard de cada subcontrato mostra contagens separadas de solicitações pendentes, aprovadas e reprovadas; as reprovadas permanecem pendentes de correção e são destacadas como urgentes.
- Administradores podem apagar solicitações; as fotos e mensagens associadas também são removidas.
- O administrador pode aprovar ou reprovar cada solicitação na própria página, mesmo antes da conclusão; solicitações aprovadas ficam encerradas e são removidas após sete dias.
- Fotos de referência anexadas pelo administrador ficam em uma galeria separada e visível ao subcontrato. O subcontrato responsável só pode enviar fotos do depois ao concluir a solicitação, e esse envio é obrigatório (até 20 por vez).
- Fotos usam WebP compactado e miniaturas leves para agilizar a galeria; a imagem maior abre no preview ao clicar.
- Descrições preservam parágrafos, listas, citações e formatação WhatsApp (`*negrito*`, `_itálico_`, `~tachado~`).
- Fotos armazenadas fora da pasta pública lógica, com acesso autenticado via `photo.php`.
- Fotos de referência e de execução são mantidas enquanto a solicitação existir. A solicitação aprovada e todos os seus anexos só são removidos 7 dias após a aprovação.
- Filtros por subcontrato, status e categoria.

## Requisitos

PHP 8.1+, extensões PDO_SQLITE, fileinfo, mbstring e GD, servidor Apache/Nginx com HTTPS. O diretório `storage/` precisa ser gravável pelo PHP. Configure `upload_max_filesize=8M` ou mais, `max_file_uploads=20` ou mais e `post_max_size=170M` ou mais para permitir até 20 fotos por envio.

## Instalação

1. Copie os arquivos para um servidor PHP com HTTPS.
2. **Recomendado:** configure o document root para a pasta do app e **bloqueie HTTP em `/storage` e `/includes`**. O `.htaccess` protege `storage` no Apache, mas **não** no Nginx; configure o bloqueio nele. Idealmente mova `storage` para fora do document root e ajuste `ROOT`/caminhos.
3. Acesse `/setup.php` para criar o administrador (só funciona enquanto não houver administrador).
4. Entre em `/index.php`, crie os subcontratos e depois as solicitações.
5. Configure um cron diário: `0 3 * * * /usr/bin/php /CAMINHO/DO/APP/cleanup.php`. **Sem cron, as fotos não são apagadas automaticamente.**
6. Configure as variáveis de ambiente do PHP para SMTP: `SMTP_HOST`, `SMTP_PORT` (587 para TLS ou 465 para SSL), `SMTP_ENCRYPTION` (`tls` ou `ssl`), `SMTP_USERNAME`, `SMTP_PASSWORD` e `NOTIFY_EMAIL_FROM` (remetente autorizado). Defina também `APP_BASE_URL` com a URL pública do app para incluir links corretos nos avisos. Sem configuração SMTP válida, a solicitação será salva, mas o aviso não será enviado; os detalhes técnicos ficam no log de erros do PHP. Configure essas variáveis no painel do provedor/servidor PHP-FPM, nunca no repositório.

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
