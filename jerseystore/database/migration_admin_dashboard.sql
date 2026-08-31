-- Dashboard analytics settings (next-month goals). Run once on existing DBs.
USE jerseydoko;

CREATE TABLE IF NOT EXISTS admin_settings (
  setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
  setting_value TEXT NOT NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO admin_settings (setting_key, setting_value) VALUES
('revenue_goal_next_month', '0'),
('units_goal_next_month', '0');
