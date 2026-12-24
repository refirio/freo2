CREATE TABLE IF NOT EXISTS drafts(
    id       INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '代理キー',
    created  DATETIME     NOT NULL                COMMENT '作成日時',
    modified DATETIME     NOT NULL                COMMENT '更新日時',
    entry_id INT UNSIGNED NOT NULL                COMMENT '外部キー エントリー',
    user_id  INT UNSIGNED                         COMMENT '外部キー ユーザー',
    base     DATETIME                             COMMENT '下書きの元にしたエントリーの更新日時',
    data     MEDIUMTEXT   NOT NULL                COMMENT '内容（JSON）',
    PRIMARY KEY(id),
    UNIQUE KEY(entry_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT '下書き';
