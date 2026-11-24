<?php
require "includes/bootstrap.php";
require "includes/layout.php";
must_login();

$admin = user()["role"] === "admin";
top("Ajuda");
?>
<div class="heading help-heading">
  <div>
    <div class="eyebrow"><?= $admin
        ? "CENTRAL DO ADMINISTRADOR"
        : "CENTRAL DO SUBCONTRATADO" ?></div>
    <h1>Ajuda</h1>
    <p><?= $admin
        ? "Entenda as áreas de administração, acompanhamento e revisão das solicitações."
        : "Um guia rápido para acompanhar e concluir suas solicitações." ?></p>
  </div>
</div>

<section class="help-welcome">
  <span class="help-welcome-icon" aria-hidden="true"><?= layout_icon(
      "help",
  ) ?></span>
  <div>
    <strong><?= $admin
        ? "Seu painel de controle"
        : "Seu espaço de trabalho" ?></strong>
    <p><?= $admin
        ? "Use o menu lateral para navegar. As solicitações e os registros ficam disponíveis conforme o perfil e as permissões da sua conta."
        : "Você visualiza somente as solicitações atribuídas ao seu subcontrato. Abra um pedido para conferir instruções, anexos e conversar com o administrador." ?></p>
  </div>
</section>

<?php if ($admin): ?>
  <div class="help-grid">
    <section class="card help-card">
      <span class="help-index">01</span>
      <div class="eyebrow">ACOMPANHAMENTO</div>
      <h2>Dashboard</h2>
      <p>Mostra as solicitações que ainda precisam de atenção. Use os filtros para localizar uma equipe, categoria, status de trabalho ou situação de revisão.</p>
      <ul>
        <li><strong>Pendentes:</strong> ainda não concluídas.</li>
        <li><strong>Aprovadas:</strong> encerradas e disponíveis no Histórico.</li>
        <li><strong>Reprovadas:</strong> precisam de correção pelo subcontratado.</li>
        <li>Abra um cartão para ver detalhes, fotos e conversa.</li>
      </ul>
      <a class="help-link" href="dashboard.php">Ir para o Dashboard <span aria-hidden="true">→</span></a>
    </section>

    <section class="card help-card">
      <span class="help-index">02</span>
      <div class="eyebrow">REGISTROS</div>
      <h2>Histórico</h2>
      <p>Reúne solicitações concluídas ou aprovadas. Os registros e seus anexos permanecem disponíveis, a menos que um administrador os apague manualmente.</p>
      <ul>
        <li>Pesquise por local, assunto, descrição ou nome do subcontrato.</li>
        <li>Abra um resultado para rever fotos, conclusão e chat.</li>
        <li>A busca considera apenas solicitações que chegaram à conclusão ou aprovação.</li>
      </ul>
      <a class="help-link" href="history.php">Abrir o Histórico <span aria-hidden="true">→</span></a>
    </section>

    <section class="card help-card">
      <span class="help-index">03</span>
      <div class="eyebrow">INDICADORES</div>
      <h2>Relatório mensal</h2>
      <p>Selecione um mês para consultar resultados. A visão administrativa inclui totais gerais e uma tabela com resultados de cada subcontrato.</p>
      <ul>
        <li>Mostra conclusões, solicitações atualmente em aberto e as abertas há pelo menos 72 horas.</li>
        <li>A taxa é aprovações ÷ (aprovações + reprovações) no mês selecionado.</li>
        <li>Conclusões são solicitações únicas; um reenvio pode gerar mais de uma decisão.</li>
      </ul>
      <a class="help-link" href="monthly-report.php">Ver o Relatório mensal <span aria-hidden="true">→</span></a>
    </section>

    <section class="card help-card">
      <span class="help-index">04</span>
      <div class="eyebrow">DISTRIBUIÇÃO DE TRABALHO</div>
      <h2>Nova solicitação</h2>
      <p>Crie um pedido e atribua a uma equipe. O subcontratado recebe aviso por e-mail quando o envio de e-mail está configurado no servidor.</p>
      <ul>
        <li>Informe local, assunto e instruções com os detalhes do trabalho.</li>
        <li>Pedido do cliente aparece como urgente; checagem aparece como normal.</li>
        <li>Adicione fotos de referência; elas ficam separadas das fotos de execução.</li>
      </ul>
      <a class="help-link" href="new.php">Criar solicitação <span aria-hidden="true">→</span></a>
    </section>

    <section class="card help-card">
      <span class="help-index">05</span>
      <div class="eyebrow">CONTAS DA EQUIPE</div>
      <h2>Subcontratos</h2>
      <p>Crie contas individuais com nome, e-mail e senha inicial, e consulte quantas solicitações estão associadas a cada equipe.</p>
      <ul>
        <li>Compartilhe as credenciais iniciais com segurança.</li>
        <li>Remover um subcontrato também apaga as solicitações e fotos vinculadas; a ação não pode ser desfeita.</li>
      </ul>
      <a class="help-link" href="subcontractors.php">Gerenciar subcontratos <span aria-hidden="true">→</span></a>
    </section>

    <section class="card help-card">
      <span class="help-index">06</span>
      <div class="eyebrow">DETALHES E REVISÃO</div>
      <h2>Abrir uma solicitação</h2>
      <p>Na página de detalhes, acompanhe as instruções, fotos de referência e execução, conclusão e chat com a equipe.</p>
      <ul>
        <li><strong>Editar:</strong> altere local, assunto, descrição, categoria ou responsável. Fotos e mensagens existentes são preservadas.</li>
        <li><strong>Aprovar:</strong> encerra o pedido e o mantém no Histórico.</li>
        <li><strong>Reprovar:</strong> informe o motivo para orientar a correção.</li>
        <li><strong>Apagar:</strong> remove a solicitação, fotos e mensagens permanentemente.</li>
      </ul>
    </section>

    <section class="card help-card help-card-wide">
      <span class="help-index">07</span>
      <div class="eyebrow">AVISOS E CONTA</div>
      <h2>Notificações e acesso</h2>
      <ul>
        <li>O sistema pode enviar alertas de pedidos de cliente pendentes há mais de um dia e checagens pendentes há mais de dois dias; o cron diário e o SMTP precisam estar configurados.</li>
        <li>Use “Sair da conta” ao terminar. Se esquecer a senha, acesse “Esqueceu sua senha?” na tela de login para solicitar um código por e-mail.</li>
        <li>O link de ajuda fica no final do menu lateral; os recursos de administração são exclusivos do perfil administrador.</li>
      </ul>
    </section>
  </div>
<?php else: ?>
  <div class="help-grid">
    <section class="card help-card">
      <span class="help-index">01</span>
      <div class="eyebrow">SEU TRABALHO</div>
      <h2>Dashboard</h2>
      <p>Encontre as solicitações atribuídas ao seu subcontrato. Use os filtros para organizar a lista por status, revisão ou categoria.</p>
      <ul>
        <li><strong>Pendente:</strong> ainda precisa ser feita.</li>
        <li><strong>Urgente:</strong> pedido de cliente ou solicitação reprovada que precisa de correção.</li>
        <li><strong>Aguardando aprovação:</strong> você concluiu e o administrador ainda precisa revisar.</li>
        <li>Toque em um cartão para abrir os detalhes.</li>
      </ul>
      <a class="help-link" href="dashboard.php">Ir para o Dashboard <span aria-hidden="true">→</span></a>
    </section>

    <section class="card help-card">
      <span class="help-index">02</span>
      <div class="eyebrow">CONSULTA</div>
      <h2>Histórico</h2>
      <p>Encontre solicitações concluídas ou aprovadas do seu subcontrato. Elas permanecem disponíveis com as fotos e mensagens.</p>
      <ul>
        <li>Pesquise pelo local, assunto ou palavras da descrição.</li>
        <li>Abra um resultado para rever os detalhes e a conversa.</li>
        <li>Este espaço não mostra solicitações de outros subcontratos.</li>
      </ul>
      <a class="help-link" href="history.php">Abrir o Histórico <span aria-hidden="true">→</span></a>
    </section>

    <section class="card help-card">
      <span class="help-index">03</span>
      <div class="eyebrow">SEUS RESULTADOS</div>
      <h2>Relatório mensal</h2>
      <p>Escolha um mês para consultar suas conclusões e decisões de revisão. Os números de pedidos em aberto mostram a situação atual.</p>
      <ul>
        <li>Veja quantos pedidos estão em aberto e quantos foram criados há pelo menos 72 horas.</li>
        <li>A taxa de aprovação é calculada pelas decisões registradas no mês.</li>
        <li>Um pedido reenviado pode contar mais de uma vez nas decisões.</li>
      </ul>
      <a class="help-link" href="monthly-report.php">Ver o Relatório mensal <span aria-hidden="true">→</span></a>
    </section>

    <section class="card help-card">
      <span class="help-index">04</span>
      <div class="eyebrow">EXECUÇÃO</div>
      <h2>Detalhes da solicitação</h2>
      <p>Leia as instruções e consulte as fotos de referência antes de iniciar. As imagens podem ser abertas para visualização ampliada.</p>
      <ul>
        <li>Ao finalizar, informe o que foi feito e anexe as fotos do depois; os dois são necessários para concluir.</li>
        <li>Você pode selecionar fotos em mais de uma vez e remover uma imagem da fila sem apagar as outras.</li>
        <li>Depois de enviar, o pedido aparece no Histórico enquanto aguarda ou após a aprovação.</li>
      </ul>
    </section>

    <section class="card help-card">
      <span class="help-index">05</span>
      <div class="eyebrow">CORREÇÕES</div>
      <h2>Quando um pedido é reprovado</h2>
      <p>O administrador registra o motivo da reprovação na solicitação. Leia essa orientação, faça os ajustes e envie novamente as informações de conclusão e as fotos do trabalho.</p>
      <ul>
        <li>O pedido volta a ficar pendente de correção e pode aparecer como urgente.</li>
        <li>Use o chat na própria solicitação se precisar esclarecer algum detalhe.</li>
      </ul>
    </section>

    <section class="card help-card">
      <span class="help-index">06</span>
      <div class="eyebrow">COMUNICAÇÃO</div>
      <h2>Chat e avisos</h2>
      <p>Use o chat dentro de cada solicitação para conversar com o administrador sobre aquele trabalho e manter o contexto junto ao pedido.</p>
      <ul>
        <li>O aplicativo pode enviar e-mail quando uma solicitação nova é atribuída.</li>
        <li>Pedidos de cliente pendentes há mais de um dia e checagens pendentes há mais de dois dias podem gerar alertas; o servidor precisa ter cron e e-mail configurados.</li>
      </ul>
    </section>

    <section class="card help-card help-card-wide">
      <span class="help-index">07</span>
      <div class="eyebrow">CONTA</div>
      <h2>Acesso e privacidade</h2>
      <ul>
        <li>Seu acesso mostra somente solicitações atribuídas ao seu subcontrato.</li>
        <li>Use “Sair da conta” ao terminar. Na tela de login, “Esqueceu sua senha?” permite solicitar um código de redefinição por e-mail.</li>
        <li>A Ajuda está no final do menu lateral. As opções “Nova solicitação” e “Subcontratos” são exclusivas do administrador.</li>
      </ul>
    </section>
  </div>
<?php endif; ?>
<?php bottom(); ?>
