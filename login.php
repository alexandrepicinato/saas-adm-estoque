<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('index.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (login_attempt(trim($_POST['email'] ?? ''), $_POST['password'] ?? '')) redirect('index.php');
    flash('danger', 'E-mail, senha, corporação ou papel inválido.');
}
$pageTitle = 'Login'; require __DIR__ . '/includes/header.php';
?>
<div class="card login-box"><h1>Acesso ao SaaS</h1><p class="help">Entre com usuário da plataforma ou da corporação.</p><form method="post"><?= csrf_field() ?><div class="form-group"><label>E-mail</label><input type="email" name="email" required autofocus></div><div class="form-group"><label>Senha</label><input type="password" name="password" required></div><button type="submit">Entrar</button> <a class="btn btn-secondary" href="registrar.php">Criar corporação</a></form></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
