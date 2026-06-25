# Estoque SaaS RBAC — PHP + MySQL

Sistema SaaS multiempresa para controle de estoque com papéis e permissões diferentes por corporação.

## O que foi ajustado

Cada corporação agora pode criar múltiplos usuários e controlar o acesso por **papéis**. Um papel pode ter acesso total ou permissões granulares por módulo.

## Papéis padrão criados para cada corporação

Ao criar uma corporação, o sistema cria automaticamente:

- Administrador: acesso total dentro da corporação.
- Gestor de Estoque: gerencia técnicos, equipamentos, movimentações e relatórios.
- Operador de Estoque: opera equipamentos e movimentações, sem gerenciar usuários/papéis.
- Consulta/Auditoria: somente leitura e relatórios.

## Permissões disponíveis

- `dashboard.view`: ver dashboard.
- `technicians.view`: ver técnicos.
- `technicians.manage`: gerenciar técnicos.
- `equipment.view`: ver equipamentos.
- `equipment.manage`: gerenciar equipamentos e categorias.
- `movements.view`: ver movimentações.
- `movements.create`: criar movimentações.
- `reports.view`: ver relatórios.
- `users.view`: ver usuários.
- `users.manage`: criar, ativar e inativar usuários.
- `roles.view`: ver papéis e permissões.
- `roles.manage`: criar papéis e alterar permissões.

## Estrutura multiempresa

O isolamento é feito por `tenant_id` nas tabelas operacionais:

- `tenants`: corporações/clientes.
- `roles`: papéis por corporação.
- `permissions`: permissões globais do sistema.
- `role_permissions`: permissões ligadas aos papéis.
- `users`: usuários ligados à corporação e a um papel.
- `technicians`: técnicos por corporação.
- `equipment`: equipamentos por corporação.
- `movements`: histórico por corporação.

## Instalação

1. Suba os arquivos em sua hospedagem PHP.
2. Crie um banco MySQL vazio.
3. Acesse:

```text
https://seudominio.com/estoque/instalar.php
```

4. Crie o super administrador da plataforma.
5. Apague `instalar.php` depois de validar o login.

## Fluxo de uso

1. Super admin instala e acessa a plataforma.
2. Empresas podem se cadastrar ou serem gerenciadas pela plataforma.
3. Cada empresa recebe papéis padrão.
4. O administrador da corporação acessa `Papéis` para criar cargos personalizados.
5. Em `Usuários`, o administrador escolhe o papel de cada usuário.
6. As telas e ações aparecem/funcionam conforme as permissões do papel.

## Segurança implementada

- Senhas com `password_hash`.
- PDO com prepared statements.
- CSRF nos formulários.
- Controle de acesso por permissão.
- Isolamento de dados por `tenant_id`.

## Arquivos principais

- `papeis.php`: cria papéis e define permissões.
- `usuarios.php`: cria usuários vinculados a papéis.
- `includes/auth.php`: autenticação e verificação de permissões.
- `database.sql`: schema completo com RBAC.
