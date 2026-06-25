<?php
function e(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function redirect(string $path): never { header('Location: ' . $path); exit; }
function flash(string $type, string $message): void { $_SESSION['flash'][] = ['type' => $type, 'message' => $message]; }
function get_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function slugify(string $text): string { $text = strtolower(trim($text)); $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text); $text = preg_replace('/[^a-z0-9]+/', '-', $text); return trim((string)$text, '-') ?: bin2hex(random_bytes(3)); }
function status_label(string $status): string
{
    $labels = [
        'em_estoque'=>'Em estoque','com_tecnico'=>'Com técnico','instalado'=>'Instalado','manutencao'=>'Manutenção','baixado'=>'Baixado',
        'novo'=>'Novo','bom'=>'Bom','usado'=>'Usado','defeito'=>'Defeito','sucata'=>'Sucata',
        'entrada'=>'Entrada','saida'=>'Saída','devolucao'=>'Devolução','instalacao'=>'Instalação','baixa'=>'Baixa',
        'super_admin'=>'Super admin','tenant_user'=>'Usuário da empresa','gratuito'=>'Gratuito','basico'=>'Básico','profissional'=>'Profissional','ilimitado'=>'Ilimitado',
    ];
    return $labels[$status] ?? $status;
}
function movement_to_status(string $movementType): string
{
    return match ($movementType) {
        'entrada', 'devolucao' => 'em_estoque',
        'saida' => 'com_tecnico',
        'instalacao' => 'instalado',
        'manutencao' => 'manutencao',
        'baixa' => 'baixado',
        default => 'em_estoque',
    };
}
function normalize_mac(?string $mac): ?string
{
    $mac = trim((string)$mac);
    if ($mac === '') return null;
    $raw = preg_replace('/[^A-Fa-f0-9]/', '', $mac);
    if (strlen($raw) === 12) return strtoupper(implode(':', str_split($raw, 2)));
    return strtoupper($mac);
}
function require_fields(array $data, array $fields): array
{
    $errors = [];
    foreach ($fields as $field => $label) {
        if (!isset($data[$field]) || trim((string)$data[$field]) === '') $errors[] = "O campo {$label} é obrigatório.";
    }
    return $errors;
}
function bool_label(int|string|null $value): string { return ((int)$value === 1) ? 'Ativo' : 'Inativo'; }
function money_br(float|string|null $value): string { return 'R$ ' . number_format((float)$value, 2, ',', '.'); }
function limit_label(?int $value): string { return $value === null ? 'Ilimitado' : (string)$value; }
