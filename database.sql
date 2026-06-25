CREATE TABLE IF NOT EXISTS plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(80) NOT NULL UNIQUE,
    max_users INT NULL DEFAULT NULL,
    max_equipment INT NULL DEFAULT NULL,
    monthly_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO plans (name, slug, max_users, max_equipment, monthly_price, active) VALUES
('Gratuito', 'gratuito', 2, 100, 0.00, 1),
('Básico', 'basico', 5, 1000, 49.90, 1),
('Profissional', 'profissional', 20, 10000, 149.90, 1),
('Ilimitado', 'ilimitado', NULL, NULL, 299.90, 1)
ON DUPLICATE KEY UPDATE name=VALUES(name), max_users=VALUES(max_users), max_equipment=VALUES(max_equipment), monthly_price=VALUES(monthly_price), active=VALUES(active);

CREATE TABLE IF NOT EXISTS tenants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plan_id INT NULL,
    company_name VARCHAR(180) NOT NULL,
    trade_name VARCHAR(160) NULL,
    document VARCHAR(40) NULL,
    email VARCHAR(160) NULL,
    phone VARCHAR(40) NULL,
    subdomain VARCHAR(80) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tenants_plan FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE SET NULL,
    UNIQUE KEY uk_tenants_subdomain (subdomain),
    INDEX idx_tenants_active (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(80) NOT NULL UNIQUE,
    module VARCHAR(80) NOT NULL,
    name VARCHAR(140) NOT NULL,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_permissions_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions (code, module, name, description) VALUES
('dashboard.view','Dashboard','Ver dashboard','Acessar indicadores da empresa'),
('technicians.view','Técnicos','Ver técnicos','Visualizar técnicos da empresa'),
('technicians.manage','Técnicos','Gerenciar técnicos','Cadastrar, ativar e inativar técnicos'),
('equipment.view','Equipamentos','Ver equipamentos','Visualizar equipamentos e estoque'),
('equipment.manage','Equipamentos','Gerenciar equipamentos','Cadastrar equipamentos e categorias'),
('movements.view','Movimentações','Ver movimentações','Visualizar movimentações recentes'),
('movements.create','Movimentações','Criar movimentações','Registrar saída, devolução, instalação, manutenção e baixa'),
('reports.view','Relatórios','Ver relatórios','Acessar relatórios operacionais'),
('users.view','Usuários','Ver usuários','Visualizar usuários da corporação'),
('users.manage','Usuários','Gerenciar usuários','Criar, ativar e inativar usuários da corporação'),
('roles.view','Papéis e permissões','Ver papéis','Visualizar papéis e permissões'),
('roles.manage','Papéis e permissões','Gerenciar papéis','Criar papéis e definir permissões')
ON DUPLICATE KEY UPDATE module=VALUES(module), name=VALUES(name), description=VALUES(description);

CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    description VARCHAR(255) NULL,
    is_system TINYINT(1) NOT NULL DEFAULT 0,
    is_admin TINYINT(1) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_roles_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    UNIQUE KEY uk_roles_tenant_slug (tenant_id, slug),
    INDEX idx_roles_tenant_active (tenant_id, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NULL,
    role_id INT NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    platform_role ENUM('super_admin','tenant_user') NOT NULL DEFAULT 'tenant_user',
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE SET NULL,
    INDEX idx_users_tenant (tenant_id),
    INDEX idx_users_role (role_id),
    INDEX idx_users_active (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS technicians (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    name VARCHAR(140) NOT NULL,
    document VARCHAR(40) NULL,
    phone VARCHAR(40) NULL,
    email VARCHAR(160) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_technicians_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_technicians_tenant_active (tenant_id, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS equipment_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_categories_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    UNIQUE KEY uk_categories_tenant_name (tenant_id, name),
    INDEX idx_categories_tenant (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO equipment_categories (tenant_id, name) SELECT NULL, 'ONU' WHERE NOT EXISTS (SELECT 1 FROM equipment_categories WHERE tenant_id IS NULL AND name = 'ONU');
INSERT INTO equipment_categories (tenant_id, name) SELECT NULL, 'Roteador' WHERE NOT EXISTS (SELECT 1 FROM equipment_categories WHERE tenant_id IS NULL AND name = 'Roteador');
INSERT INTO equipment_categories (tenant_id, name) SELECT NULL, 'Fonte' WHERE NOT EXISTS (SELECT 1 FROM equipment_categories WHERE tenant_id IS NULL AND name = 'Fonte');
INSERT INTO equipment_categories (tenant_id, name) SELECT NULL, 'Cabo' WHERE NOT EXISTS (SELECT 1 FROM equipment_categories WHERE tenant_id IS NULL AND name = 'Cabo');
INSERT INTO equipment_categories (tenant_id, name) SELECT NULL, 'Conversor de Mídia' WHERE NOT EXISTS (SELECT 1 FROM equipment_categories WHERE tenant_id IS NULL AND name = 'Conversor de Mídia');
INSERT INTO equipment_categories (tenant_id, name) SELECT NULL, 'Switch' WHERE NOT EXISTS (SELECT 1 FROM equipment_categories WHERE tenant_id IS NULL AND name = 'Switch');
INSERT INTO equipment_categories (tenant_id, name) SELECT NULL, 'Ferramenta' WHERE NOT EXISTS (SELECT 1 FROM equipment_categories WHERE tenant_id IS NULL AND name = 'Ferramenta');
INSERT INTO equipment_categories (tenant_id, name) SELECT NULL, 'Outros' WHERE NOT EXISTS (SELECT 1 FROM equipment_categories WHERE tenant_id IS NULL AND name = 'Outros');

CREATE TABLE IF NOT EXISTS equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    tag VARCHAR(80) NOT NULL,
    category_id INT NULL,
    brand VARCHAR(100) NULL,
    model VARCHAR(120) NULL,
    serial_number VARCHAR(120) NULL,
    mac_address VARCHAR(80) NULL,
    description TEXT NULL,
    condition_status ENUM('novo','bom','usado','defeito','sucata') NOT NULL DEFAULT 'bom',
    stock_status ENUM('em_estoque','com_tecnico','instalado','manutencao','baixado') NOT NULL DEFAULT 'em_estoque',
    current_technician_id INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_equipment_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_equipment_category FOREIGN KEY (category_id) REFERENCES equipment_categories(id) ON DELETE SET NULL,
    CONSTRAINT fk_equipment_current_technician FOREIGN KEY (current_technician_id) REFERENCES technicians(id) ON DELETE SET NULL,
    UNIQUE KEY uk_equipment_tenant_tag (tenant_id, tag),
    UNIQUE KEY uk_equipment_tenant_serial (tenant_id, serial_number),
    INDEX idx_equipment_tenant_status (tenant_id, stock_status),
    INDEX idx_equipment_tenant_technician (tenant_id, current_technician_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    equipment_id INT NOT NULL,
    technician_id INT NULL,
    user_id INT NOT NULL,
    movement_type ENUM('entrada','saida','devolucao','instalacao','manutencao','baixa') NOT NULL,
    previous_status VARCHAR(40) NULL,
    new_status VARCHAR(40) NOT NULL,
    observation TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_movements_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_movements_equipment FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    CONSTRAINT fk_movements_technician FOREIGN KEY (technician_id) REFERENCES technicians(id) ON DELETE SET NULL,
    CONSTRAINT fk_movements_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_movements_tenant_created_at (tenant_id, created_at),
    INDEX idx_movements_tenant_type (tenant_id, movement_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
