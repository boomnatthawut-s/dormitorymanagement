-- ============================================================
--  IDMS DORMITORY : โครงสร้างฐานข้อมูล
--  MariaDB 10.4+ / MySQL 5.7+
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS payment, bill, utility_record, maintenance_request,
    contract, parent, room_asset, room, tenant, admin, setting;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admin (
    admin_id        VARCHAR(10)  NOT NULL,
    admin_username  VARCHAR(50)  NOT NULL,
    admin_password  VARCHAR(255) NOT NULL,
    admin_fname     VARCHAR(50)  DEFAULT NULL,
    admin_lname     VARCHAR(50)  DEFAULT NULL,
    admin_phone     VARCHAR(10)  DEFAULT NULL,
    admin_email     VARCHAR(100) DEFAULT NULL,
    PRIMARY KEY (admin_id),
    UNIQUE KEY uq_admin_username (admin_username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tenant (
    tenant_id        VARCHAR(10)  NOT NULL,
    tenant_username  VARCHAR(50)  NOT NULL,
    tenant_password  VARCHAR(255) NOT NULL,
    tenant_fname     VARCHAR(50)  NOT NULL,
    tenant_lname     VARCHAR(50)  NOT NULL,
    tenant_phone     VARCHAR(10)  DEFAULT NULL,
    tenant_lineid    VARCHAR(50)  DEFAULT NULL,
    tenant_status    VARCHAR(20)  NOT NULL DEFAULT 'pending' COMMENT 'pending | active | inactive',
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (tenant_id),
    UNIQUE KEY uq_tenant_username (tenant_username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE parent (
    parent_id        VARCHAR(10)  NOT NULL,
    tenant_id        VARCHAR(10)  NOT NULL,
    parent_fname     VARCHAR(50)  DEFAULT NULL,
    parent_lname     VARCHAR(50)  DEFAULT NULL,
    relation_tenant  VARCHAR(50)  DEFAULT NULL,
    parent_phone     VARCHAR(10)  DEFAULT NULL,
    parent_address   VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (parent_id),
    KEY idx_parent_tenant (tenant_id),
    CONSTRAINT fk_parent_tenant FOREIGN KEY (tenant_id) REFERENCES tenant (tenant_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE room (
    room_id       VARCHAR(10)   NOT NULL,
    floor         INT           NOT NULL DEFAULT 1,
    room_type     VARCHAR(50)   NOT NULL,
    monthly_rent  DECIMAL(10,2) NOT NULL DEFAULT 0,
    room_status   VARCHAR(20)   NOT NULL DEFAULT 'ว่าง' COMMENT 'ว่าง | ไม่ว่าง | จอง | ปิดปรับปรุง',
    PRIMARY KEY (room_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE room_asset (
    asset_id         VARCHAR(10)  NOT NULL,
    room_id          VARCHAR(10)  NOT NULL,
    asset_name       VARCHAR(100) NOT NULL,
    quantity         INT          NOT NULL DEFAULT 1,
    asset_condition  VARCHAR(50)  NOT NULL DEFAULT 'ปกติ',
    PRIMARY KEY (asset_id),
    KEY idx_asset_room (room_id),
    CONSTRAINT fk_asset_room FOREIGN KEY (room_id) REFERENCES room (room_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contract (
    contract_id      VARCHAR(10)   NOT NULL,
    signed_date      DATE          DEFAULT NULL,
    start_date       DATE          NOT NULL,
    end_date         DATE          NOT NULL,
    move_out_date    DATE          DEFAULT NULL,
    deposit_total    DECIMAL(10,2) NOT NULL DEFAULT 0,
    contract_status  VARCHAR(20)   NOT NULL DEFAULT 'pending' COMMENT 'pending | active | terminated',
    room_id          VARCHAR(10)   NOT NULL,
    tenant_id        VARCHAR(10)   NOT NULL,
    PRIMARY KEY (contract_id),
    KEY idx_contract_room (room_id),
    KEY idx_contract_tenant (tenant_id),
    CONSTRAINT fk_contract_room   FOREIGN KEY (room_id)   REFERENCES room (room_id),
    CONSTRAINT fk_contract_tenant FOREIGN KEY (tenant_id) REFERENCES tenant (tenant_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE utility_record (
    record_id       VARCHAR(10)   NOT NULL,
    room_id         VARCHAR(10)   NOT NULL,
    record_date     DATE          NOT NULL,
    prev_meter      DECIMAL(10,2) NOT NULL DEFAULT 0,
    electric_meter  DECIMAL(10,2) NOT NULL DEFAULT 0,
    electric_rate   DECIMAL(10,2) NOT NULL DEFAULT 0,
    water_rate      DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'ค่าน้ำเหมาจ่ายต่อเดือน',
    PRIMARY KEY (record_id),
    KEY idx_record_room (room_id, record_date),
    CONSTRAINT fk_record_room FOREIGN KEY (room_id) REFERENCES room (room_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bill (
    bill_id         VARCHAR(10)   NOT NULL,
    bill_month      CHAR(7)       NOT NULL COMMENT 'รอบบิล YYYY-MM',
    bill_date       DATE          NOT NULL,
    due_date        DATE          NOT NULL,
    room_rent       DECIMAL(10,2) NOT NULL DEFAULT 0,
    electric_units  DECIMAL(10,2) NOT NULL DEFAULT 0,
    electric_total  DECIMAL(10,2) NOT NULL DEFAULT 0,
    water_total     DECIMAL(10,2) NOT NULL DEFAULT 0,
    penalty_total   DECIMAL(10,2) NOT NULL DEFAULT 0,
    net_total       DECIMAL(10,2) NOT NULL DEFAULT 0,
    bill_status     VARCHAR(20)   NOT NULL DEFAULT 'pending' COMMENT 'pending | paid',
    paid_date       DATE          DEFAULT NULL,
    record_id       VARCHAR(10)   NOT NULL,
    room_id         VARCHAR(10)   NOT NULL,
    contract_id     VARCHAR(10)   NOT NULL,
    PRIMARY KEY (bill_id),
    UNIQUE KEY uq_bill_room_month (room_id, bill_month),
    KEY idx_bill_record (record_id),
    KEY idx_bill_contract (contract_id),
    CONSTRAINT fk_bill_record   FOREIGN KEY (record_id)   REFERENCES utility_record (record_id),
    CONSTRAINT fk_bill_room     FOREIGN KEY (room_id)     REFERENCES room (room_id),
    CONSTRAINT fk_bill_contract FOREIGN KEY (contract_id) REFERENCES contract (contract_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment (
    payment_id     VARCHAR(10)   NOT NULL,
    payment_date   DATETIME      NOT NULL,
    total_paid     DECIMAL(10,2) NOT NULL DEFAULT 0,
    slip_image     VARCHAR(255)  DEFAULT NULL,
    verify_status  VARCHAR(20)   NOT NULL DEFAULT 'pending' COMMENT 'pending | verified | rejected',
    admin_note     VARCHAR(255)  DEFAULT NULL,
    verified_at    DATETIME      DEFAULT NULL,
    bill_id        VARCHAR(10)   NOT NULL,
    PRIMARY KEY (payment_id),
    KEY idx_payment_bill (bill_id),
    CONSTRAINT fk_payment_bill FOREIGN KEY (bill_id) REFERENCES bill (bill_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE maintenance_request (
    request_id       VARCHAR(10)   NOT NULL,
    description      TEXT          NOT NULL,
    issue_image      VARCHAR(255)  DEFAULT NULL,
    preferred_time   VARCHAR(100)  DEFAULT NULL,
    request_date     DATE          NOT NULL,
    spare_part_cost  DECIMAL(10,2) NOT NULL DEFAULT 0,
    repair_status    VARCHAR(20)   NOT NULL DEFAULT 'รอดำเนินการ' COMMENT 'รอดำเนินการ | รอคิวช่าง | กำลังดำเนินการ | เสร็จสิ้น | ยกเลิก',
    admin_note       VARCHAR(255)  DEFAULT NULL,
    completed_date   DATE          DEFAULT NULL,
    tenant_id        VARCHAR(10)   NOT NULL,
    room_id          VARCHAR(10)   DEFAULT NULL,
    PRIMARY KEY (request_id),
    KEY idx_request_tenant (tenant_id),
    CONSTRAINT fk_request_tenant FOREIGN KEY (tenant_id) REFERENCES tenant (tenant_id) ON DELETE CASCADE,
    CONSTRAINT fk_request_room   FOREIGN KEY (room_id)   REFERENCES room (room_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE setting (
    setting_key    VARCHAR(50)  NOT NULL,
    setting_value  VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
