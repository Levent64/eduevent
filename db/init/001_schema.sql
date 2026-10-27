-- EduEvent: initial schema (modules 1 to 3)
-- Runs automatically on the first start of the MySQL container.

SET NAMES utf8mb4;

CREATE TABLE roles (
    id   TINYINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE users (
    id            INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    role_id       TINYINT UNSIGNED NOT NULL,
    email         VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name    VARCHAR(80) NOT NULL,
    last_name     VARCHAR(80) NOT NULL,

    -- FR-U5: account deactivation
    is_active     BOOLEAN NOT NULL DEFAULT TRUE,

    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                  ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_users_role
        FOREIGN KEY (role_id)
        REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE categories (
    id   INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE events (
    id            INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,

    organizer_id  INT UNSIGNED NOT NULL,
    category_id   INT UNSIGNED NOT NULL,

    title         VARCHAR(200) NOT NULL,
    description   TEXT,

    presenter     VARCHAR(150),

    venue         VARCHAR(200) NOT NULL,

    starts_at     DATETIME NOT NULL,
    ends_at       DATETIME NOT NULL,

    capacity      INT UNSIGNED NOT NULL,

    status ENUM(
        'draft',
        'published',
        'archived'
    ) NOT NULL DEFAULT 'draft',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
               ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_events_organizer
        FOREIGN KEY (organizer_id)
        REFERENCES users(id),

    CONSTRAINT fk_events_category
        FOREIGN KEY (category_id)
        REFERENCES categories(id),

    CONSTRAINT chk_events_dates
        CHECK (ends_at > starts_at),

    INDEX idx_events_status_start (
        status,
        starts_at
    ),

    FULLTEXT INDEX ft_events_search (
        title,
        description
    )

) ENGINE=InnoDB;

-- Reference data

INSERT INTO roles (name)
VALUES
('admin'),
('organizer'),
('participant');

INSERT INTO categories (name)
VALUES
('Conference'),
('Workshop'),
('Seminar'),
('Hackathon');
