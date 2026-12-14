<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Turno | Chamados de TI</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<?php if ($owner === 0): ?>
    <main class="access">
        <section class="welcome">
            <div class="brand"><span aria-hidden="true">T</span> Turno</div>
            <div>
                <p class="eyebrow">CHAMADOS DE TI</p>
                <h1>Do primeiro relato à resolução.</h1>
                <p>Registre chamados, priorize os incidentes e acompanhe o andamento em uma fila.</p>
            </div>
            <div class="stages" aria-hidden="true">
                <span>Aberto</span><b>›</b><span>Em andamento</span><b>›</b><span>Resolvido</span>
            </div>
        </section>
        <section class="account">
            <h2><?= $registration ? 'Crie sua conta' : 'Entre no Turno' ?></h2>
            <p>Acesse seu quadro de atendimento.</p>
            <?php if ($error !== ''): ?><p class="message error" role="alert"><?= h($error) ?></p><?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <input type="hidden" name="action" value="<?= $registration ? 'register' : 'login' ?>">
                <label>E-mail <input required type="email" name="email" autocomplete="username"
                    maxlength="254" value="<?= h($email) ?>" placeholder="voce@exemplo.com"></label>
                <label>Senha <input required type="password" name="password" maxlength="72"
                    <?= $registration ? 'minlength="8" autocomplete="new-password"' : 'autocomplete="current-password"' ?>></label>
                <button class="primary" type="submit"><?= $registration ? 'Criar conta' : 'Entrar' ?> <span aria-hidden="true">›</span></button>
            </form>
            <a class="account-link" href="<?= $registration ? '/' : '/?view=register' ?>">
                <?= $registration ? 'Já tenho conta' : 'Criar uma conta' ?>
            </a>
        </section>
    </main>
<?php else: ?>
    <header class="appbar">
        <a class="brand" href="/"><span aria-hidden="true">T</span> Turno</a>
        <div class="account-bar">
            <span class="email"><?= h($_SESSION['email']) ?></span>
            <form method="post" action="/">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <button class="quiet" name="action" value="logout">Sair</button>
            </form>
        </div>
    </header>
    <main class="dashboard">
        <div class="intro">
            <p class="eyebrow">SUPORTE DE TI</p>
            <h1>Fila de atendimento</h1>
            <p>Registre e acompanhe seus chamados.</p>
        </div>
        <?php if ($notice !== ''): ?><p class="message" role="status"><?= h($notice) ?></p><?php endif; ?>
        <?php if ($error !== ''): ?><p class="message error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <nav class="overview" aria-label="Filtrar por status">
            <?php foreach (['all' => 'Todos'] + STATUS as $status => $name): ?>
                <a class="stat <?= $filter === $status ? 'current' : '' ?>" href="<?= h(pageUrl($status, $search)) ?>"
                    <?= $filter === $status ? 'aria-current="page"' : '' ?>>
                    <span><i class="dot <?= h($status) ?>"></i><?= h($name) ?></span>
                    <strong><?= h($status === 'all' ? array_sum($counts) : $counts[$status]) ?></strong>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="workbench">
            <section class="queue" aria-labelledby="queue-title">
                <div class="queue-head">
                    <h2 id="queue-title">Chamados</h2>
                    <form method="get" class="search">
                        <input type="hidden" name="status" value="<?= h($filter) ?>">
                        <input aria-label="Buscar chamados" type="search" name="q" maxlength="60"
                            value="<?= h($search) ?>" placeholder="Buscar por assunto ou descrição">
                        <button class="quiet" type="submit">Buscar</button>
                    </form>
                </div>
                <?php if (!$tickets): ?>
                    <div class="empty">
                        <strong><?= $search === '' ? 'Fila vazia' : 'Nenhum chamado encontrado' ?></strong>
                        <p><?= $search === '' ? 'Use o formulário para registrar um chamado ou mude o filtro.' : 'Tente outro termo ou mude o filtro.' ?></p>
                    </div>
                <?php endif; ?>
                <?php foreach ($tickets as $ticket): ?>
                    <article class="ticket">
                        <div class="ticket-meta">
                            <span>#<?= h($ticket['id']) ?></span>
                            <span class="badge <?= h($ticket['status']) ?>"><?= h(STATUS[$ticket['status']]) ?></span>
                            <span class="priority <?= h($ticket['priority']) ?>"><?= h(PRIORITY[$ticket['priority']]) ?></span>
                        </div>
                        <h3><?= h($ticket['title']) ?></h3>
                        <?php if ($ticket['description'] !== ''): ?><p><?= h($ticket['description']) ?></p><?php endif; ?>
                        <div class="ticket-foot">
                            <time datetime="<?= h(str_replace(' ', 'T', $ticket['created_at']) . 'Z') ?>">
                                <?= h(implode('/', array_reverse(explode('-', substr($ticket['created_at'], 0, 10))))) ?>
                            </time>
                            <form method="post">
                                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                <input type="hidden" name="action" value="move">
                                <input type="hidden" name="ticket" value="<?= h($ticket['id']) ?>">
                                <input type="hidden" name="from" value="<?= h($ticket['status']) ?>">
                                <?php foreach (MOVES[$ticket['status']] as $next => $caption): ?>
                                    <button class="quiet" type="submit" name="to" value="<?= h($next) ?>"><?= h($caption) ?></button>
                                <?php endforeach; ?>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
            <aside class="composer" aria-labelledby="new-title">
                <h2 id="new-title">Novo chamado</h2>
                <?php $retry = input($_POST, 'action') === 'create'; ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                    <input type="hidden" name="action" value="create">
                    <label>Assunto <input required name="title" maxlength="80" placeholder="Ex.: Wi-Fi da recepção caiu"
                        value="<?= h($retry ? input($_POST, 'title') : '') ?>"></label>
                    <label>Prioridade
                        <select name="priority">
                            <?php foreach (PRIORITY as $value => $name): ?>
                                <option value="<?= h($value) ?>" <?= $retry && input($_POST, 'priority') === $value ? 'selected' : '' ?>>
                                    <?= h($name) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Descrição <textarea name="description" rows="5" maxlength="1000"
                        placeholder="Quem foi afetado e o que aconteceu?"><?= h($retry ? input($_POST, 'description') : '') ?></textarea></label>
                    <button class="primary" type="submit">Criar chamado <span aria-hidden="true">+</span></button>
                </form>
            </aside>
        </div>
    </main>
<?php endif; ?>
</body>
</html>
