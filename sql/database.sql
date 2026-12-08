CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT UNSIGNED PRIMARY KEY,
  `exchange_rate` DECIMAL(12,4) NOT NULL DEFAULT 50.0000,
  `secondary_currency` VARCHAR(10) NOT NULL DEFAULT 'VES',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `invoice_number` VARCHAR(30) NOT NULL UNIQUE,
  `client_name` VARCHAR(140) NOT NULL,
  `contact_person` VARCHAR(120) NOT NULL,
  `contact_phone` VARCHAR(40) DEFAULT NULL,
  `contact_email` VARCHAR(120) DEFAULT NULL,
  `issue_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `total_usd` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `paid_usd` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `collection_stage` ENUM('Al día', 'Recordatorio Enviado', 'Promesa de Pago', 'En Mora', 'Pagada') NOT NULL DEFAULT 'Al día',
  `promise_date` DATE DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `collection_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `invoice_id` INT UNSIGNED NOT NULL,
  `action_type` VARCHAR(60) NOT NULL,
  `amount_paid_usd` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `note` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_logs_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`id`, `exchange_rate`, `secondary_currency`) VALUES
(1, 50.0000, 'VES')
ON DUPLICATE KEY UPDATE `exchange_rate` = `exchange_rate`;

INSERT INTO `users` (`name`, `email`, `password_hash`) VALUES
('Analista de Cobranza Demo', 'cobranza@ops-portfolio.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE `name` = `name`;

INSERT INTO `invoices` (`invoice_number`, `client_name`, `contact_person`, `contact_phone`, `contact_email`, `issue_date`, `due_date`, `total_usd`, `paid_usd`, `collection_stage`, `promise_date`, `notes`) VALUES
('FAC-2026-041', 'Comercializadora El Páramo C.A.', 'Luis Fernández', '+58 414-0001122', 'pagos@elparamo.example', DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 10 DAY), 950.00, 300.00, 'Promesa de Pago', DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Cliente confirmó transferencia del saldo restante para esta semana.'),
('FAC-2026-042', 'Inversiones Sierra Nevada S.A.', 'Andrea Gómez', '+58 424-0003344', 'agomez@sierranevada.example', DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 22 DAY), 1400.00, 0.00, 'En Mora', NULL, 'Segundo aviso enviado por correo y WhatsApp sin respuesta aún.'),
('FAC-2026-043', 'Suministros Médicos del Oeste', 'Roberto Díaz', '+58 412-0005566', 'administracion@sumoeste.example', DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 780.00, 0.00, 'Al día', NULL, 'Factura entregada con recepción firmada.'),
('FAC-2026-044', 'Grupo Automotriz Central', 'Elena Torres', '+58 416-0007788', 'etorres@autocentral.example', DATE_SUB(CURDATE(), INTERVAL 18 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY), 620.00, 620.00, 'Pagada', NULL, 'Liquidada en su totalidad.');

INSERT INTO `collection_logs` (`invoice_id`, `action_type`, `amount_paid_usd`, `note`) VALUES
(1, 'Abono registrado', 300.00, 'Abono inicial recibido vía transferencia.'),
(1, 'Llamada / Promesa de pago', 0.00, 'Se acordó fecha límite de cancelación del saldo pendiente.'),
(2, 'Recordatorio WhatsApp', 0.00, 'Enviado estado de cuenta con detalle de vencimiento.');