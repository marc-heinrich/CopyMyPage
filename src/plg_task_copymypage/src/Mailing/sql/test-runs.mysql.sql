CREATE TABLE IF NOT EXISTS `#__copymypage_mailing_test_runs` (
    `run_id` CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `task_id` INT UNSIGNED NOT NULL,
    `status` ENUM('reserved','accepted','expired') NOT NULL,
    `created_at` DATETIME NOT NULL,
    `accepted_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`run_id`)
) ENGINE=InnoDB;
