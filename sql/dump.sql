CREATE DATABASE IF NOT EXISTS `mdk_exam`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `mdk_exam`;

-- Таблицы --
CREATE TABLE `users` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `login`         VARCHAR(50)  NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_login` (`login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `subscriptions` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `service_name` VARCHAR(100) NOT NULL,
    `monthly_cost` DECIMAL(10,2) NOT NULL,
    `billing_day`  TINYINT UNSIGNED NOT NULL,
    `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    CONSTRAINT `fk_subscriptions_user`
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `chk_billing_day`  CHECK (`billing_day` BETWEEN 1 AND 31),
    CONSTRAINT `chk_monthly_cost` CHECK (`monthly_cost` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Данные --
-- Логие:  demo
-- Пароль: password123
INSERT INTO `users` (`login`, `password_hash`) VALUES
('demo', '$2y$12$N07AHOliABsyGkonu8D1tuV2ZOeoSjXROKhZsPRysZ9w3EZucKJP6');

INSERT INTO `subscriptions` (`user_id`, `service_name`, `monthly_cost`, `billing_day`) VALUES
(1, 'ВПН',           899.00, 10),
(1, 'Яндекс музыка', 199.00, 15);
(1, 'Интернет',      499.00, 5),
