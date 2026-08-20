CREATE DATABASE IF NOT EXISTS reminder_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE reminder_system;

CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    chat_id VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_name (name),
    INDEX idx_users_chat_id (chat_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reminders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    scheduled_time DATETIME NOT NULL,
    bot_token VARCHAR(255) NULL,
    status ENUM('pending', 'sent', 'failed', 'partial') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_reminders_title (title),
    INDEX idx_reminders_status (status),
    INDEX idx_reminders_scheduled_time (scheduled_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reminder_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reminder_id INT UNSIGNED NOT NULL,
    message_text TEXT NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reminder_messages_reminder
        FOREIGN KEY (reminder_id) REFERENCES reminders(id)
        ON DELETE CASCADE,
    INDEX idx_reminder_messages_order (reminder_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reminder_recipients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reminder_id INT UNSIGNED NOT NULL,
    chat_id VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reminder_recipients_reminder
        FOREIGN KEY (reminder_id) REFERENCES reminders(id)
        ON DELETE CASCADE,
    INDEX idx_reminder_recipients_chat_id (chat_id),
    INDEX idx_reminder_recipients_reminder (reminder_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS message_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reminder_id INT UNSIGNED NOT NULL,
    chat_id VARCHAR(100) NOT NULL,
    message_text TEXT NOT NULL,
    status ENUM('sent', 'failed') NOT NULL,
    error_message VARCHAR(255) NULL,
    sent_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_message_logs_reminder
        FOREIGN KEY (reminder_id) REFERENCES reminders(id)
        ON DELETE CASCADE,
    INDEX idx_message_logs_reminder (reminder_id),
    INDEX idx_message_logs_chat (chat_id),
    INDEX idx_message_logs_status (status),
    INDEX idx_message_logs_sent_time (sent_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_password_resets_admin
        FOREIGN KEY (admin_id) REFERENCES admins(id)
        ON DELETE CASCADE,
    INDEX idx_password_resets_admin (admin_id),
    INDEX idx_password_resets_token (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO admins (username, password) VALUES
('admin', '$2y$10$Js5.5p/Uy9PEFVX09jS2g.NjvGO6aJElxZtFK.IUDtZmA8ab7k5dW')
ON DUPLICATE KEY UPDATE username = username;
