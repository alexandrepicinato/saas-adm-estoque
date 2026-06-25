<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('index.php');
$pdo = db();
$plans = $pdo->query('SELECT * FROM plans WHERE active = 1 ORDER BY monthly_price ASC, id ASC')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $errors = require_fields($_POST, ['company_name'=>'Razão social','owner_name'=>'Nome do administrador','owner_email'=>'E-mail do administrador','owner_password'=>'Senha','plan_id'=>'Plano']);
    $companyName=trim($_POST['company_name']??''); $tradeName=trim($_POST['trade_name']??''); $document=trim($_POST['document']??''); $email=trim($_POST['email']??''); $phone=trim($_POST['phone']??''); $subdomain=trim($_POST['subdomain']??'');
    $ownerName=trim($_POST['owner_name']??''); $ownerEmail=trim($_POST['owner_email']??''); $password=$_POST['owner_password']??''; $planId=(int)($_POST['plan_id']??0);
    if ($ownerEmail && !filter_var($ownerEmail,FILTER_VALIDATE_EMAIL)) $errors[]='E-mail do administrador inválido.';
    if ($email && !filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='E-mail comercial inválido.';
    if (strlen($password)<6) $errors[]='A senha deve ter no mínimo 6 caracteres.';
    if ($subdomain!=='' && !preg_match('/^[a-z0-9-]{3,80}$/',$subdomain)) $errors[]='Subdomínio inválido.';
    $stmt=$pdo->prepare('SELECT COUNT(*) FROM users WHERE email=?'); $stmt->execute([$ownerEmail]); if ((int)$stmt->fetchColumn()>0) $errors[]='Já existe usuário com este e-mail.';
    $stmt=$pdo->prepare('SELECT COUNT(*) FROM plans WHERE id=? AND active=1'); $stmt->execute([$planId]); if ((int)$stmt->fetchColumn()!==1) $errors[]='Plano inválido.';
    if (!$errors) {
        try { $pdo->beginTransaction();
            $stmt=$pdo->prepare('INSERT INTO tenants (plan_id,company_name,trade_name,document,email,phone,subdomain,active) VALUES (?,?,?,?,?,?,?,1)'); $stmt->execute([$planId,$companyName,$tradeName?:null,$document?:null,$email?:null,$phone?:null,$subdomain?:null]); $tenantId=(int)$pdo->lastInsertId();
            $roles=create_default_roles_for_tenant($pdo,$tenantId);
            $stmt=$pdo->prepare('INSERT INTO users (tenant_id,role_id,name,email,password_hash,platform_role,active) VALUES (?,?,?,?,?,"tenant_user",1)'); $stmt->execute([$tenantId,$roles['administrador'],$ownerName,$ownerEmail,password_hash($password,PASSWORD_DEFAULT)]);
            $pdo->commit(); flash('success','Corporação criada com papéis padrão e administrador. Faça login.'); redirect('login.php');
        } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); flash('danger','Erro ao criar corporação: '.$e->getMessage()); }
    } else foreach($errors as $er) flash('danger',$er);
}
$pageTitle='Criar corporação'; require __DIR__ . '/includes/header.php';
?>
<div class="card"><h1>Criar corporação</h1><p class="help">Será criado um tenant isolado com papéis padrão: Administrador, Gestor de Estoque, Operador de Estoque e Consulta/Auditoria.</p><form method="post"><?= csrf_field() ?><h2>Dados da corporação</h2><div class="form-row two"><div class="form-group"><label>Razão social *</label><input name="company_name" required value="<?= e($_POST['company_name']??'') ?>"></div><div class="form-group"><label>Nome fantasia</label><input name="trade_name" value="<?= e($_POST['trade_name']??'') ?>"></div></div><div class="form-row three"><div class="form-group"><label>CNPJ/CPF</label><input name="document" value="<?= e($_POST['document']??'') ?>"></div><div class="form-group"><label>E-mail comercial</label><input type="email" name="email" value="<?= e($_POST['email']??'') ?>"></div><div class="form-group"><label>Telefone</label><input name="phone" value="<?= e($_POST['phone']??'') ?>"></div></div><div class="form-row two"><div class="form-group"><label>Subdomínio</label><input name="subdomain" placeholder="empresa" value="<?= e($_POST['subdomain']??'') ?>"></div><div class="form-group"><label>Plano *</label><select name="plan_id" required><?php foreach($plans as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?> — <?= money_br($p['monthly_price']) ?> — <?= e(limit_label($p['max_users']===null?null:(int)$p['max_users'])) ?> usuários</option><?php endforeach; ?></select></div></div><h2>Administrador inicial</h2><div class="form-row three"><div class="form-group"><label>Nome *</label><input name="owner_name" required></div><div class="form-group"><label>E-mail *</label><input type="email" name="owner_email" required></div><div class="form-group"><label>Senha *</label><input type="password" name="owner_password" required></div></div><button type="submit">Criar corporação</button></form></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
