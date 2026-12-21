CREATE TABLE IF NOT EXISTS lan_entries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  hospital_id INT NOT NULL,
  appointment_id INT NOT NULL,
  author_id INT NOT NULL,
  kind VARCHAR(32) NOT NULL,
  details TEXT NOT NULL,
  request_id CHAR(32) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX visit_history (hospital_id, appointment_id, id),
  FOREIGN KEY (appointment_id) REFERENCES appointments(id),
  FOREIGN KEY (author_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
