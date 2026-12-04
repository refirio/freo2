CREATE TABLE IF NOT EXISTS tags(
    id       INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '代理キー',
    created  DATETIME     NOT NULL                COMMENT '作成日時',
    modified DATETIME     NOT NULL                COMMENT '更新日時',
    deleted  DATETIME                             COMMENT '削除日時',
    code     VARCHAR(255) NOT NULL                COMMENT 'コード',
    name     VARCHAR(255) NOT NULL                COMMENT '名前',
    memo     TEXT                                 COMMENT 'メモ',
    sort     INT UNSIGNED NOT NULL                COMMENT '並び順',
    PRIMARY KEY(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT 'タグ';

CREATE TABLE IF NOT EXISTS tag_sets(
    tag_id   INT UNSIGNED NOT NULL COMMENT '外部キー タグ',
    entry_id INT UNSIGNED NOT NULL COMMENT '外部キー エントリー',
    KEY(tag_id),
    KEY(entry_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT 'タグ ひも付け';

INSERT INTO settings VALUES('menu_admin_tag', 0);
