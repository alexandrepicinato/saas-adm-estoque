<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) return null;
    static $user = null;
    if ($user !== null) return $user;
    $stmt = db()->prepare('SELECT u.id, u.tenant_id, u.role_id, u.name, u.email, u.platform_role, u.active,
            r.name AS role_name, r.slug AS role_slug, r.is_admin AS role_is_admin, r.active AS role_active,
            t.company_name, t.trade_name, t.active AS tenant_active,
            p.name AS plan_name, p.slug AS plan_slug, p.max_users, p.max_equipment, p.monthly_price
        FROM users u
        LEFT JOIN roles r ON r.id = u.role_id
        LEFT JOIN tenants t ON t.id = u.tenant_id
        LEFT JOIN plans p ON p.id = t.plan_id
        WHERE u.id = ? AND u.active = 1
        LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;
    return $user;
}
function is_super_admin(): bool { $u = current_user(); return $u && $u['platform_role'] === 'super_admin'; }
function is_role_admin(): bool { $u = current_user(); return $u && (int)($u['role_is_admin'] ?? 0) === 1; }
function require_login(): void { if (!current_user()) redirect('login.php'); }
function require_super_admin(): void { require_login(); if (!is_super_admin()) { http_response_code(403); exit('Acesso restrito ao administrador da plataforma.'); } }
function require_tenant_context(): void
{
    require_login();
    $u = current_user();
    if (!$u || is_super_admin() || empty($u['tenant_id'])) { http_response_code(403); exit('Esta área é exclusiva para usuários de uma corporação.'); }
    if ((int)($u['tenant_active'] ?? 0) !== 1) { http_response_code(403); exit('Corporação inativa.'); }
    if (empty($u['role_id']) || (int)($u['role_active'] ?? 0) !== 1) { http_response_code(403); exit('Usuário sem papel ativo. Solicite ajuste ao administrador.'); }
}
function current_tenant_id(): int { $u = current_user(); if (!$u || empty($u['tenant_id'])) { http_response_code(403); exit('Corporação não encontrada.'); } return (int)$u['tenant_id']; }
function login_attempt(string $email, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND active = 1 LIMIT 1');
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if (!$u || !password_verify($password, $u['password_hash'])) return false;
    if ($u['tenant_id']) {
        $stmt = db()->prepare('SELECT active FROM tenants WHERE id = ? LIMIT 1');
        $stmt->execute([$u['tenant_id']]);
        if ((int)$stmt->fetchColumn() !== 1) return false;
        if (!$u['role_id']) return false;
        $stmt = db()->prepare('SELECT active FROM roles WHERE id = ? AND tenant_id = ? LIMIT 1');
        $stmt->execute([$u['role_id'], $u['tenant_id']]);
        if ((int)$stmt->fetchColumn() !== 1) return false;
    }
    session_regenerate_id(true); $_SESSION['user_id'] = (int)$u['id']; return true;
}
function role_permission_codes(int $roleId): array
{
    static $cache = [];
    if (isset($cache[$roleId])) return $cache[$roleId];
    $stmt = db()->prepare('SELECT p.code FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?');
    $stmt->execute([$roleId]);
    $cache[$roleId] = array_column($stmt->fetchAll(), 'code');
    return $cache[$roleId];
}
function has_permission(string $code): bool
{
    $u = current_user();
    if (!$u) return false;
    if (is_super_admin()) return true;
    if (is_role_admin()) return true;
    if (!$u['role_id']) return false;
    return in_array($code, role_permission_codes((int)$u['role_id']), true);
}
function require_permission(string $code): void
{
    require_tenant_context();
    if (!has_permission($code)) { http_response_code(403); exit('Permissão negada: ' . e($code)); }
}
function can_menu(string $code): bool { return has_permission($code); }
function tenant_usage(int $tenantId): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE tenant_id = ?'); $stmt->execute([$tenantId]); $users = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM equipment WHERE tenant_id = ?'); $stmt->execute([$tenantId]); $eq = (int)$stmt->fetchColumn();
    return ['users'=>$users, 'equipment'=>$eq];
}
function tenant_plan(): array
{
    $u = current_user();
    return ['name'=>$u['plan_name'] ?? 'Sem plano','slug'=>$u['plan_slug'] ?? '', 'max_users'=>isset($u['max_users']) ? (int)$u['max_users'] : null, 'max_equipment'=>isset($u['max_equipment']) ? (int)$u['max_equipment'] : null, 'monthly_price'=>$u['monthly_price'] ?? 0];
}
function can_add_user(int $tenantId): bool { $p = tenant_plan(); return $p['max_users'] === null || tenant_usage($tenantId)['users'] < $p['max_users']; }
function can_add_equipment(int $tenantId): bool { $p = tenant_plan(); return $p['max_equipment'] === null || tenant_usage($tenantId)['equipment'] < $p['max_equipment']; }

function create_default_roles_for_tenant(PDO $pdo, int $tenantId): array
{
    $roles = [];
    $defs = [
        ['Administrador', 'administrador', 'Acesso total dentro da corporação', 1, ['*']],
        ['Gestor de Estoque', 'gestor-estoque', 'Gerencia técnicos, equipamentos, movimentações e relatórios', 0, ['dashboard.view','technicians.view','technicians.manage','equipment.view','equipment.manage','movements.view','movements.create','reports.view']],
        ['Operador de Estoque', 'operador-estoque', 'Opera estoque e movimentações sem gerenciar usuários', 0, ['dashboard.view','technicians.view','equipment.view','equipment.manage','movements.view','movements.create','reports.view']],
        ['Consulta/Auditoria', 'consulta-auditoria', 'Somente leitura e relatórios', 0, ['dashboard.view','technicians.view','equipment.view','movements.view','reports.view']],
    ];
    foreach ($defs as [$name, $slug, $desc, $admin, $perms]) {
        $stmt = $pdo->prepare('INSERT INTO roles (tenant_id, name, slug, description, is_system, is_admin, active) VALUES (?, ?, ?, ?, 1, ?, 1)');
        $stmt->execute([$tenantId, $name, $slug, $desc, $admin]);
        $roleId = (int)$pdo->lastInsertId();
        if ($perms !== ['*']) {
            $in = implode(',', array_fill(0, count($perms), '?'));
            $stmt = $pdo->prepare("SELECT id FROM permissions WHERE code IN ($in)");
            $stmt->execute($perms);
            foreach ($stmt->fetchAll() as $p) {
                $ins = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
                $ins->execute([$roleId, $p['id']]);
            }
        }
        $roles[$slug] = $roleId;
    }
    return $roles;
}
