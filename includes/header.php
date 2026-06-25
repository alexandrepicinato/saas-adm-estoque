<?php
require_once __DIR__ . '/auth.php';
$user = current_user();
global $config;
$pageTitle = $pageTitle ?? ($config['app_name'] ?? 'Estoque SaaS RBAC');
$companyLabel = '';
if ($user) $companyLabel = is_super_admin() ? 'Plataforma' : ($user['trade_name'] ?: $user['company_name']);
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div>
        <div class="brand"><?= e($config['app_name'] ?? 'Estoque SaaS RBAC') ?></div>
        <?php if ($companyLabel): ?><div class="tenant-label"><?= e($companyLabel) ?> · <?= e(is_super_admin() ? 'Super admin' : ($user['role_name'] ?: 'Sem papel')) ?></div><?php endif; ?>
    </div>
    <nav>
        <?php if ($user): ?>
            <a href="index.php">Dashboard</a>
            <?php if (is_super_admin()): ?>
                <a href="empresas.php">Empresas</a><a href="planos.php">Planos</a><a href="usuarios.php">Usuários</a>
            <?php else: ?>
                <?php if (can_menu('equipment.view')): ?><a href="equipamentos.php">Equipamentos</a><?php endif; ?>
                <?php if (can_menu('technicians.view')): ?><a href="tecnicos.php">Técnicos</a><?php endif; ?>
                <?php if (can_menu('movements.view') || can_menu('movements.create')): ?><a href="movimentacoes.php">Movimentar</a><?php endif; ?>
                <?php if (can_menu('reports.view')): ?><a href="relatorios.php">Relatórios</a><?php endif; ?>
                <?php if (can_menu('users.view')): ?><a href="usuarios.php">Usuários</a><?php endif; ?>
                <?php if (can_menu('roles.view')): ?><a href="papeis.php">Papéis</a><?php endif; ?>
            <?php endif; ?>
            <a href="logout.php">Sair</a>
        <?php else: ?>
            <a href="login.php">Entrar</a><a href="registrar.php">Criar empresa</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
<?php foreach (get_flashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endforeach; ?>
