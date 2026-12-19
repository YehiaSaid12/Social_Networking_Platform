-- ConnectSphere starter schema for XAMPP (MariaDB/MySQL)
-- Review and adapt this with your team before using it in a submission.
-- Import through phpMyAdmin, or run it in the MySQL/MariaDB client.

CREATE DATABASE IF NOT EXISTS connectsphere
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE connectsphere;

-- ------------------------------------------------------------
-- Users: accounts and profiles
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    user_id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username           VARCHAR(50)  NOT NULL,
    email              VARCHAR(255) NOT NULL,
    password_hash      VARCHAR(255) NOT NULL,
    bio                TEXT         NULL,
    profile_photo_path VARCHAR(255) NULL,
    joined_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Friendships: recursive M:N relationship on users.
-- Generated low/high columns make (2,5) and (5,2) collide,
-- so the same pair cannot be stored twice in either direction.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS friendships (
    friendship_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    requester_id  INT UNSIGNED NOT NULL,
    addressee_id  INT UNSIGNED NOT NULL,
    status        ENUM('Pending', 'Accepted', 'Declined')
                  NOT NULL DEFAULT 'Pending',
    requested_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    responded_at  TIMESTAMP NULL DEFAULT NULL,
    user_low_id   INT UNSIGNED
                  GENERATED ALWAYS AS (LEAST(requester_id, addressee_id)) STORED,
    user_high_id  INT UNSIGNED
                  GENERATED ALWAYS AS (GREATEST(requester_id, addressee_id)) STORED,
    PRIMARY KEY (friendship_id),
    UNIQUE KEY uq_friendships_pair (user_low_id, user_high_id),
    KEY idx_friendships_addressee_status (addressee_id, status),
    KEY idx_friendships_requester_status (requester_id, status),
    CONSTRAINT chk_friendships_not_self
        CHECK (requester_id <> addressee_id),
    CONSTRAINT fk_friendships_requester
        FOREIGN KEY (requester_id) REFERENCES users (user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_friendships_addressee
        FOREIGN KEY (addressee_id) REFERENCES users (user_id)
        ON DELETE CASCADE
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Interest groups (challenge task).
-- Named interest_groups because GROUPS is a reserved word.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS interest_groups (
    group_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    creator_id  INT UNSIGNED NOT NULL,
    name        VARCHAR(100) NOT NULL,
    description TEXT         NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (group_id),
    UNIQUE KEY uq_interest_groups_name (name),
    CONSTRAINT fk_interest_groups_creator
        FOREIGN KEY (creator_id) REFERENCES users (user_id)
        ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Posts: 1:N from users; optional N:1 to a group.
-- group_id NULL means a normal profile/newsfeed post.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS posts (
    post_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    author_id  INT UNSIGNED NOT NULL,
    group_id   INT UNSIGNED NULL,
    content    TEXT         NOT NULL,
    image_path VARCHAR(255) NULL,
    visibility ENUM('Public', 'Friends Only')
               NOT NULL DEFAULT 'Public',
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (post_id),
    KEY idx_posts_author_created (author_id, created_at),
    KEY idx_posts_group_created (group_id, created_at),
    CONSTRAINT chk_posts_content_not_empty
        CHECK (CHAR_LENGTH(TRIM(content)) > 0),
    CONSTRAINT fk_posts_author
        FOREIGN KEY (author_id) REFERENCES users (user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_posts_group
        FOREIGN KEY (group_id) REFERENCES interest_groups (group_id)
        ON DELETE CASCADE
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Comments: each comment belongs to one post and one author.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS comments (
    comment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    post_id    INT UNSIGNED NOT NULL,
    author_id  INT UNSIGNED NOT NULL,
    content    TEXT         NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (comment_id),
    KEY idx_comments_post_created (post_id, created_at),
    CONSTRAINT chk_comments_content_not_empty
        CHECK (CHAR_LENGTH(TRIM(content)) > 0),
    CONSTRAINT fk_comments_post
        FOREIGN KEY (post_id) REFERENCES posts (post_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_comments_author
        FOREIGN KEY (author_id) REFERENCES users (user_id)
        ON DELETE CASCADE
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Reactions: composite PK = one reaction per user per post.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reactions (
    user_id       INT UNSIGNED NOT NULL,
    post_id       INT UNSIGNED NOT NULL,
    reaction_type ENUM('Like', 'Love', 'Insightful') NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, post_id),
    KEY idx_reactions_post (post_id),
    CONSTRAINT fk_reactions_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_reactions_post
        FOREIGN KEY (post_id) REFERENCES posts (post_id)
        ON DELETE CASCADE
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Group members: associative table for M:N membership + role.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS group_members (
    group_id  INT UNSIGNED NOT NULL,
    user_id   INT UNSIGNED NOT NULL,
    role      ENUM('Admin', 'Member') NOT NULL DEFAULT 'Member',
    joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (group_id, user_id),
    KEY idx_group_members_user (user_id),
    CONSTRAINT fk_group_members_group
        FOREIGN KEY (group_id) REFERENCES interest_groups (group_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_group_members_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Demo data: import into a fresh database. All demo accounts use DemoPass123!.
INSERT INTO users (user_id,username,email,password_hash,bio) VALUES
(1,'Ahmed','ahmed@example.test','$2y$12$rCuYbYYlmKb1oFA6NgVGy.J3ldSaQoA6wyKqd3E4TSfV0c4ZhDTVW','Database student'),
(2,'Sara','sara@example.test','$2y$12$rCuYbYYlmKb1oFA6NgVGy.J3ldSaQoA6wyKqd3E4TSfV0c4ZhDTVW','Interested in SQL'),
(3,'Omar','omar@example.test','$2y$12$rCuYbYYlmKb1oFA6NgVGy.J3ldSaQoA6wyKqd3E4TSfV0c4ZhDTVW','Learning web development'),
(4,'Mona','mona@example.test','$2y$12$rCuYbYYlmKb1oFA6NgVGy.J3ldSaQoA6wyKqd3E4TSfV0c4ZhDTVW','Enjoys study groups');
INSERT INTO friendships (requester_id,addressee_id,status,responded_at) VALUES
(1,2,'Accepted',NOW()),(1,3,'Accepted',NOW()),(4,1,'Pending',NULL);
INSERT INTO posts (post_id,author_id,content,visibility) VALUES
(1,1,'Welcome to ConnectSphere!','Public'),(2,2,'Friends-only revision update.','Friends Only'),(3,3,'Studying normalization today.','Public'),(4,4,'Hello from Mona.','Public');
INSERT INTO comments (post_id,author_id,content) VALUES (1,2,'Welcome!'),(1,3,'Great first post.');
INSERT INTO reactions (user_id,post_id,reaction_type) VALUES (2,1,'Like'),(3,1,'Love');
INSERT INTO interest_groups (group_id,creator_id,name,description) VALUES (1,1,'Database Study Group','ERDs and SQL practice');
INSERT INTO group_members (group_id,user_id,role) VALUES (1,1,'Admin'),(1,2,'Member'),(1,3,'Member');
INSERT INTO posts (author_id,group_id,content,visibility) VALUES (1,1,'Share your SQL questions here.','Public');
