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
- Recuperação de senha por código numérico enviado ao e-mail cadastrado; o código expira em 15 minutos, aceita até cinco tentativas, limita solicitações por IP e por conta e revoga as sessões anteriores após a troca da senha.
- Alertas por e-mail para o subcontratado responsável e todos os administradores quando pedidos de cliente continuam pendentes após 1 dia ou checagens continuam pendentes após 2 dias. Cada destinatário recebe um alerta por solicitação e categoria pendente; envios que falharem são tentados novamente no próximo cron.
- Dashboard de cada subcontrato mostra contagens separadas de solicitações pendentes, aprovadas e reprovadas; as reprovadas permanecem pendentes de correção e são destacadas como urgentes.
- Aba de relatório mensal com solicitações concluídas, taxa de aprovação, solicitações atualmente em aberto e as abertas há pelo menos 72 horas; administradores visualizam todas as equipes e subcontratados apenas seus próprios resultados.
- Aba Ajuda com orientações específicas por perfil, explicando as telas, ações e indicadores disponíveis para administradores e subcontratados.
- O histórico mensal preserva eventos mesmo após a remoção manual de uma solicitação. Conclusões e aprovações legadas com data são importadas quando a tabela é criada; reprovações antigas sem data não podem ser reconstruídas.
- Solicitações concluídas ou aprovadas e seus anexos permanecem no sistema e podem ser localizados pela busca do histórico. Remoções feitas manualmente pelo administrador continuam definitivas.
- Administradores podem apagar solicitações; as fotos e mensagens associadas também são removidas.
- Administradores podem editar local, assunto, descrição, categoria e subcontrato responsável; na edição podem adicionar fotos de referência ou marcar fotos existentes para remoção. As mensagens são preservadas, e um novo subcontrato é avisado por e-mail quando a solicitação é reatribuída.
- O administrador pode aprovar ou reprovar cada solicitação na própria página, mesmo antes da conclusão; as reprovadas voltam como pendentes urgentes e as aprovadas ficam encerradas no histórico.
- Fotos de referência anexadas pelo administrador ficam em uma galeria separada e visível ao subcontrato. O subcontrato responsável só pode enviar fotos do depois ao concluir a solicitação, e esse envio é obrigatório. A interface e o servidor não impõem uma quantidade fixa de fotos; limites de arquivos e tamanho total ainda dependem da configuração do PHP e da hospedagem.
- Fotos usam WebP compactado e miniaturas leves para agilizar a galeria; a imagem maior abre no preview ao clicar.
- Descrições preservam parágrafos, listas, citações e formatação WhatsApp (`*negrito*`, `_itálico_`, `~tachado~`).
- Fotos armazenadas fora da pasta pública lógica, com acesso autenticado via `photo.php`.
- Fotos de referência e de execução são mantidas enquanto a solicitação existir. Solicitações aprovadas e todos os seus anexos são mantidos no histórico até remoção manual.
- Filtros por subcontrato, status e categoria.

## Requisitos

PHP 8.1+, extensões PDO_SQLITE, fileinfo, mbstring e GD, servidor Apache/Nginx com HTTPS. O diretório `storage/` precisa ser gravável pelo PHP. Configure `upload_max_filesize=8M` ou mais por foto, `max_file_uploads` conforme o volume esperado e `post_max_size` acima do total comprimido do envio. PHP, servidor web e hospedagem ainda podem impor limites de quantidade, tamanho ou tempo por requisição.

## Instalação

1. Copie os arquivos para um servidor PHP com HTTPS.
2. **Recomendado:** configure o document root para a pasta do app e **bloqueie HTTP em `/storage` e `/includes`**. O `.htaccess` protege `storage` no Apache, mas **não** no Nginx; configure o bloqueio nele. Idealmente mova `storage` para fora do document root e ajuste `ROOT`/caminhos.
3. Acesse `/setup.php` para criar o administrador (só funciona enquanto não houver administrador).
4. Entre em `/index.php`, crie os subcontratos e depois as solicitações.
5. Configure um cron diário: `0 3 * * * /usr/bin/php /CAMINHO/DO/APP/cleanup.php`. Esse cron envia os alertas de atraso. **Sem cron, os alertas não serão enviados automaticamente. Solicitações concluídas ou aprovadas permanecem no histórico até serem removidas manualmente.**
6. No hPanel da Hostinger, crie ou escolha uma caixa de e-mail do seu domínio em **E-mails**. Em seguida, configure o SMTP no arquivo privado `appcheck-config.php`, um nível acima de `public_html` (fora da pasta pública do site). Exemplo:

   ```php
   <?php
   return [
       "SMTP_HOST" => "smtp.hostinger.com",
       "SMTP_PORT" => "465",
       "SMTP_ENCRYPTION" => "ssl",
       "SMTP_USERNAME" => "notificacoes@seudominio.com",
       "SMTP_PASSWORD" => "SENHA_DA_CAIXA_DE_EMAIL",
       "NOTIFY_EMAIL_FROM" => "notificacoes@seudominio.com",
       "APP_BASE_URL" => "https://seudominio.com",
   ];
   ```

   Troque o domínio, endereço, senha e URL pelos dados reais da sua hospedagem. O usuário SMTP e o remetente devem ser a caixa criada na Hostinger; use a senha dessa caixa, não a senha de login do hPanel. A Hostinger também aceita a porta `587` com `SMTP_ENCRYPTION` igual a `tls`; use a combinação indicada em **E-mails → Configurar dispositivos** no hPanel. Restrinja as permissões do arquivo e não o envie ao Git. Se as variáveis já estiverem configuradas no ambiente PHP, elas têm prioridade sobre esse arquivo.
7. Cadastre uma solicitação de teste para um subcontratado com acesso ao e-mail. A mensagem inclui local, assunto, categoria, descrição completa e botão para abrir a solicitação. O mesmo aviso é enviado ao novo responsável quando uma solicitação é reatribuída. Se não chegar, confira spam, os dados SMTP e o log de erros PHP da hospedagem. A recuperação de senha também usa essa mesma configuração.

## Estrutura

- `index.php`: login
- `forgot-password.php` e `reset-password.php`: solicitação de código e redefinição de senha
- `setup.php`: primeiro administrador
- `dashboard.php`: cartões, filtros, contadores
- `history.php`: histórico pesquisável de solicitações concluídas ou aprovadas
- `monthly-report.php`: relatório mensal de conclusões e decisões
- `help.php`: instruções de uso específicas para cada perfil
- `subcontractors.php`: contas dos subcontratos
- `new.php`: cadastro de solicitações
- `edit-request.php`: edição administrativa de solicitações
- `request.php`: detalhes, anexos, conclusão
- `photo.php`: acesso controlado às fotos
- `cleanup.php`: alertas de atraso e remoção automática por cron
- `includes/bootstrap.php`: banco, autenticação, segurança, uploads
- `includes/layout.php`: HTML comum
- `assets/css/style.css`: visual responsivo
- `assets/js/app.js`: interações
- `storage/app.sqlite`: banco criado automaticamente
- `storage/uploads`: fotos enviadas

## Observações de produção

Este é um **MVP funcional**, não uma solução corporativa auditada. Antes de uso com clientes reais: backups criptografados, rate limiting no login, logs de auditoria, política de retenção e consentimento, controle de tamanho total do armazenamento, monitoramento do cron, antivírus de uploads quando necessário, configuração de servidor e testes de segurança. O aplicativo não possui recuperação de senha administrativa por suporte, exclusão/edição de subcontratos ou MFA.
