-- ═══════════════════════════════════════════════════════════════════════
-- Attendio · Control de asistencia en la nube (SaaS multi-empresa)
-- Dispositivos ZKTeco por ADMS (protocolo PUSH /iclock/...)
-- Todas las tablas de negocio llevan company_id (aislamiento por empresa).
-- ═══════════════════════════════════════════════════════════════════════

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ── Planes de suscripción ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS plans (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(60)    NOT NULL,
    price_monthly  DECIMAL(10,2)  NOT NULL DEFAULT 0,
    max_employees  INT            NOT NULL DEFAULT 25,
    max_devices    INT            NOT NULL DEFAULT 1,
    description    VARCHAR(255)   DEFAULT NULL,
    active         TINYINT(1)     NOT NULL DEFAULT 1,
    created_at     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Empresas (clientes / tenants) ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS companies (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(120)   NOT NULL,
    legal_name     VARCHAR(160)   DEFAULT NULL,
    tax_id         VARCHAR(20)    DEFAULT NULL,          -- RFC
    employer_registration VARCHAR(20) DEFAULT NULL,      -- Registro patronal IMSS
    privacy_notice TEXT           DEFAULT NULL,          -- Aviso de privacidad (biométricos)
    contact_name   VARCHAR(120)   DEFAULT NULL,
    email          VARCHAR(160)   DEFAULT NULL,
    phone          VARCHAR(30)    DEFAULT NULL,
    address        VARCHAR(255)   DEFAULT NULL,
    timezone       VARCHAR(64)    NOT NULL DEFAULT 'America/Mexico_City',
    plan_id        INT            DEFAULT NULL,
    status         ENUM('trial','active','suspended','cancelled') NOT NULL DEFAULT 'trial',
    trial_ends_at  DATE           DEFAULT NULL,
    billing_day    TINYINT        NOT NULL DEFAULT 1,
    notes          TEXT           DEFAULT NULL,
    created_at     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME       DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_company_status (status),
    CONSTRAINT fk_company_plan FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Usuarios del sistema ──────────────────────────────────────────────
-- company_id NULL + role superadmin = administrador de la plataforma.
CREATE TABLE IF NOT EXISTS users (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    company_id     INT            DEFAULT NULL,
    name           VARCHAR(120)   NOT NULL,
    username       VARCHAR(60)    NOT NULL,
    email          VARCHAR(160)   DEFAULT NULL,
    password_hash  VARCHAR(255)   NOT NULL,
    role           ENUM('superadmin','owner','admin','viewer') NOT NULL DEFAULT 'admin',
    active         TINYINT(1)     NOT NULL DEFAULT 1,
    last_login_at  DATETIME       DEFAULT NULL,
    created_at     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_users_username (username),
    KEY idx_users_company (company_id),
    CONSTRAINT fk_users_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Catálogos por empresa ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS branches (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    company_id  INT          NOT NULL,
    name        VARCHAR(100) NOT NULL,
    address     VARCHAR(255) DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_branch_company (company_id),
    CONSTRAINT fk_branch_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS departments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    company_id  INT          NOT NULL,
    name        VARCHAR(100) NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_dept_company (company_id),
    CONSTRAINT fk_dept_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Horario: días laborales ISO (1=lunes … 7=domingo) separados por coma.
CREATE TABLE IF NOT EXISTS shifts (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    company_id         INT          NOT NULL,
    name               VARCHAR(80)  NOT NULL,
    start_time         TIME         NOT NULL DEFAULT '08:00:00',
    end_time           TIME         NOT NULL DEFAULT '17:00:00',
    tolerance_minutes  SMALLINT     NOT NULL DEFAULT 10,
    work_days          VARCHAR(20)  NOT NULL DEFAULT '1,2,3,4,5',
    is_default         TINYINT(1)   NOT NULL DEFAULT 0,
    created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_shift_company (company_id),
    CONSTRAINT fk_shift_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Empleados (los que checan) ────────────────────────────────────────
-- pin = número de usuario en el reloj, único por empresa.
CREATE TABLE IF NOT EXISTS employees (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    company_id     INT          NOT NULL,
    pin            VARCHAR(20)  NOT NULL,
    first_name     VARCHAR(80)  NOT NULL,
    last_name      VARCHAR(80)  DEFAULT NULL,
    curp           VARCHAR(18)  DEFAULT NULL,
    position       VARCHAR(80)  DEFAULT NULL,
    work_mode      ENUM('onsite','remote','hybrid') NOT NULL DEFAULT 'onsite',
    biometric_consent_at DATETIME DEFAULT NULL,         -- aceptó aviso de privacidad para biométricos
    termination_date DATE       DEFAULT NULL,
    branch_id      INT          DEFAULT NULL,
    department_id  INT          DEFAULT NULL,
    shift_id       INT          DEFAULT NULL,
    email          VARCHAR(160) DEFAULT NULL,
    phone          VARCHAR(30)  DEFAULT NULL,
    hire_date      DATE         DEFAULT NULL,
    card_number    VARCHAR(30)  DEFAULT NULL,
    active         TINYINT(1)   NOT NULL DEFAULT 1,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_employee_pin (company_id, pin),
    KEY idx_employee_active (company_id, active),
    CONSTRAINT fk_emp_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    CONSTRAINT fk_emp_branch  FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
    CONSTRAINT fk_emp_dept    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    CONSTRAINT fk_emp_shift   FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Relojes checadores ZKTeco ─────────────────────────────────────────
-- Un SN que se conecta sin estar registrado queda con company_id NULL
-- ("sin asignar") hasta que el administrador de la plataforma lo asocia.
CREATE TABLE IF NOT EXISTS devices (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    company_id      INT          DEFAULT NULL,
    branch_id       INT          DEFAULT NULL,
    sn              VARCHAR(64)  NOT NULL,
    alias           VARCHAR(80)  DEFAULT NULL,
    model           VARCHAR(60)  DEFAULT NULL,
    firmware        VARCHAR(60)  DEFAULT NULL,
    push_version    VARCHAR(20)  DEFAULT NULL,
    ip              VARCHAR(45)  DEFAULT NULL,
    last_seen_at    DATETIME     DEFAULT NULL,
    attlog_stamp    VARCHAR(30)  DEFAULT NULL,
    operlog_stamp   VARCHAR(30)  DEFAULT NULL,
    user_count      INT          DEFAULT NULL,
    fp_count        INT          DEFAULT NULL,
    face_count      INT          DEFAULT NULL,
    log_count       INT          DEFAULT NULL,
    info_raw        VARCHAR(255) DEFAULT NULL,
    enabled         TINYINT(1)   NOT NULL DEFAULT 1,
    assigned_at     DATETIME     DEFAULT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_device_sn (sn),
    KEY idx_device_company (company_id),
    CONSTRAINT fk_device_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL,
    CONSTRAINT fk_device_branch  FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Usuarios tal como existen dentro de cada reloj (de USERINFO/OPERLOG/BIODATA).
CREATE TABLE IF NOT EXISTS device_users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    device_id   INT          NOT NULL,
    pin         VARCHAR(20)  NOT NULL,
    name        VARCHAR(60)  DEFAULT NULL,
    privilege   TINYINT      DEFAULT NULL,
    card        VARCHAR(30)  DEFAULT NULL,
    has_fp      TINYINT(1)   NOT NULL DEFAULT 0,
    has_face    TINYINT(1)   NOT NULL DEFAULT 0,
    has_palm    TINYINT(1)   NOT NULL DEFAULT 0,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_device_user (device_id, pin),
    CONSTRAINT fk_du_device FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Checadas ──────────────────────────────────────────────────────────
-- punched_at = hora local del reloj (zona horaria de la empresa).
-- source: device | manual.  is_ignored: descartada a mano o duplicada.
CREATE TABLE IF NOT EXISTS punches (
    id            BIGINT AUTO_INCREMENT PRIMARY KEY,
    company_id    INT          NOT NULL,
    device_id     INT          DEFAULT NULL,
    employee_id   INT          DEFAULT NULL,
    pin           VARCHAR(20)  NOT NULL,
    punched_at    DATETIME     NOT NULL,
    state         SMALLINT     DEFAULT NULL,
    verify_type   SMALLINT     DEFAULT NULL,
    source        ENUM('device','manual') NOT NULL DEFAULT 'device',
    is_ignored    TINYINT(1)   NOT NULL DEFAULT 0,
    note          VARCHAR(160) DEFAULT NULL,
    raw_line      VARCHAR(255) DEFAULT NULL,
    created_by    INT          DEFAULT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_punch (company_id, pin, punched_at, device_id),
    KEY idx_punch_company_date (company_id, punched_at),
    KEY idx_punch_employee (employee_id, punched_at),
    CONSTRAINT fk_punch_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    CONSTRAINT fk_punch_device  FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE SET NULL,
    CONSTRAINT fk_punch_emp     FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Historial de cambios de checadas (registro original intacto; LFT / STPS Disp. 9ª)
CREATE TABLE IF NOT EXISTS punch_audit (
    id          BIGINT AUTO_INCREMENT PRIMARY KEY,
    company_id  INT          NOT NULL,
    punch_id    BIGINT       NOT NULL,
    action      ENUM('manual_add','ignore','restore') NOT NULL,
    reason      VARCHAR(255) NOT NULL,
    user_id     INT          DEFAULT NULL,
    user_name   VARCHAR(120) DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_punch (punch_id),
    KEY idx_audit_company (company_id, id),
    CONSTRAINT fk_audit_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    CONSTRAINT fk_audit_punch FOREIGN KEY (punch_id) REFERENCES punches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Incidencias: vacaciones, incapacidad, permisos, festivos (justifican la ausencia)
CREATE TABLE IF NOT EXISTS incidents (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    company_id   INT          NOT NULL,
    employee_id  INT          NOT NULL,
    type         ENUM('vacation','sick','paid_leave','unpaid_leave','holiday','justified','remote') NOT NULL,
    date_from    DATE         NOT NULL,
    date_to      DATE         NOT NULL,
    note         VARCHAR(255) DEFAULT NULL,
    created_by   VARCHAR(120) DEFAULT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_incident_emp (employee_id, date_from, date_to),
    CONSTRAINT fk_incident_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    CONSTRAINT fk_incident_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Órdenes para los relojes (cola ADMS) ──────────────────────────────
CREATE TABLE IF NOT EXISTS device_commands (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    device_id     INT          NOT NULL,
    command       TEXT         NOT NULL,
    description   VARCHAR(160) DEFAULT NULL,
    status        ENUM('pending','sent','ok','error') NOT NULL DEFAULT 'pending',
    response      VARCHAR(255) DEFAULT NULL,
    created_by    VARCHAR(120) DEFAULT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at       DATETIME     DEFAULT NULL,
    responded_at  DATETIME     DEFAULT NULL,
    KEY idx_cmd_device_status (device_id, status),
    CONSTRAINT fk_cmd_device FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bitácora del tráfico ADMS (diagnóstico de instalación; se recorta sola).
CREATE TABLE IF NOT EXISTS device_traffic (
    id          BIGINT AUTO_INCREMENT PRIMARY KEY,
    sn          VARCHAR(64)  DEFAULT NULL,
    method      VARCHAR(6)   NOT NULL,
    path        VARCHAR(255) NOT NULL,
    body        TEXT         DEFAULT NULL,
    response    TEXT         DEFAULT NULL,
    http_code   SMALLINT     NOT NULL DEFAULT 200,
    ip          VARCHAR(45)  DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_traffic_sn (sn, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Facturación ───────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS invoices (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    company_id   INT           NOT NULL,
    period       CHAR(7)       NOT NULL,           -- AAAA-MM
    plan_name    VARCHAR(60)   DEFAULT NULL,
    amount       DECIMAL(10,2) NOT NULL DEFAULT 0,
    status       ENUM('pending','paid','void') NOT NULL DEFAULT 'pending',
    due_date     DATE          DEFAULT NULL,
    paid_at      DATETIME      DEFAULT NULL,
    payment_ref  VARCHAR(80)   DEFAULT NULL,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_invoice_period (company_id, period),
    CONSTRAINT fk_invoice_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Bitácora de actividad ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS activity_log (
    id          BIGINT AUTO_INCREMENT PRIMARY KEY,
    company_id  INT          DEFAULT NULL,
    user_id     INT          DEFAULT NULL,
    user_name   VARCHAR(120) DEFAULT NULL,
    action      VARCHAR(60)  NOT NULL,
    detail      VARCHAR(255) DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_activity_company (company_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ── Datos iniciales ───────────────────────────────────────────────────
INSERT INTO plans (name, price_monthly, max_employees, max_devices, description) VALUES
 ('Básico',      599.00,  25, 1, 'Hasta 25 empleados y 1 reloj checador'),
 ('Profesional', 899.00,  75, 3, 'Hasta 75 empleados, 3 relojes y varias sucursales'),
 ('Empresarial', 1999.00, 300, 10, 'Hasta 300 empleados y 10 relojes');
