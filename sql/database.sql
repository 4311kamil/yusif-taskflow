DROP TABLE IF EXISTS task_tag;
DROP TABLE IF EXISTS task;
DROP TABLE IF EXISTS tag;
DROP TABLE IF EXISTS status;
DROP TABLE IF EXISTS priority;

CREATE TABLE priority (
    priority_id INT NOT NULL AUTO_INCREMENT,
    priority_level VARCHAR(20) NOT NULL UNIQUE,
    PRIMARY KEY (priority_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE status (
    status_id INT NOT NULL AUTO_INCREMENT,
    status_name VARCHAR(30) NOT NULL UNIQUE,
    PRIMARY KEY (status_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tag (
    tag_id INT NOT NULL AUTO_INCREMENT,
    tag_name VARCHAR(50) NOT NULL UNIQUE,
    PRIMARY KEY (tag_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE task (
    task_id INT NOT NULL AUTO_INCREMENT,
    task_title VARCHAR(100) NOT NULL,
    description VARCHAR(255) NULL,
    due_date DATE NULL,
    created_at DATE NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    priority_id INT NOT NULL,
    status_id INT NOT NULL,
    PRIMARY KEY (task_id),
    CONSTRAINT fk_task_priority FOREIGN KEY (priority_id) REFERENCES priority(priority_id) ON DELETE RESTRICT,
    CONSTRAINT fk_task_status FOREIGN KEY (status_id) REFERENCES status(status_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE task_tag (
    task_id INT NOT NULL,
    tag_id INT NOT NULL,
    PRIMARY KEY (task_id, tag_id),
    CONSTRAINT fk_tt_task FOREIGN KEY (task_id) REFERENCES task(task_id) ON DELETE CASCADE,
    CONSTRAINT fk_tt_tag FOREIGN KEY (tag_id) REFERENCES tag(tag_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO priority (priority_id, priority_level) VALUES
(1, 'Critical'),
(2, 'High'),
(3, 'Medium'),
(4, 'Low'),
(5, 'Optional');

INSERT INTO status (status_id, status_name) VALUES
(1, 'Pending'),
(2, 'In Progress'),
(3, 'Completed'),
(4, 'Cancelled');

INSERT INTO tag (tag_id, tag_name) VALUES
(1, 'work'),
(2, 'personal'),
(3, 'urgent'),
(4, 'shopping'),
(5, 'health');

INSERT INTO task (task_id, task_title, description, due_date, created_at, priority_id, status_id) VALUES
(1, 'Buy groceries', 'Milk, bread, eggs', '2026-12-26', '2026-12-20', 3, 1),
(2, 'Finish project', 'Database and PHP backend homework', '2026-12-30', '2026-12-18', 1, 2),
(3, 'Go to gym', 'Workout session', '2026-12-23', '2026-12-19', 2, 1),
(4, 'Read book', 'Read 30 pages', '2026-12-27', '2026-12-21', 4, 1),
(5, 'Call doctor', 'Schedule appointment', '2026-12-28', '2026-12-20', 2, 3);

INSERT INTO task_tag (task_id, tag_id) VALUES
(1, 3), (1, 4),
(2, 1), (2, 3),
(3, 5),
(4, 2),
(5, 5);
