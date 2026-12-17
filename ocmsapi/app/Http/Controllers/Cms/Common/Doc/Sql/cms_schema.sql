-- ============================================================================
-- 开源 CMS 系统 · 完整 MySQL 数据库表结构
-- 覆盖模块：核心用户与第三方登入、导航/新闻/文章/商品分类、商品与 SKU、购物车、
--           订单（购物清单）、运费配送规则、图片无损压缩配置、
--           系统初始化安装配置、站长联络方式配置
--
-- 设计约定：
--   1) 存储引擎 InnoDB；字符集 utf8mb4；排序规则 utf8mb4_unicode_ci
--   2) 表前缀 cms_；Laravel 自带 users 表仅作认证账号，业务主体为 cms_user（一对一）
--   3) 主键统一为 id BIGINT UNSIGNED AUTO_INCREMENT
--   4) 分类表统一采用「父级 ID + 物化路径 path + 层级 level」实现无限级分类
--   5) 金额 DECIMAL(10,2)（累计消费金额 DECIMAL(12,2)），重量 DECIMAL(10,3)；时间 DATETIME；deleted_at 非空表示软删除
--   6) 索引命名：主键 PRIMARY、唯一 uk_字段、普通 idx_字段；外键 fk_表_字段
--   7) 所有字段均添加中文 COMMENT，标注主键/外键/索引/类型/约束
-- ============================================================================

SET NAMES utf8mb4;

-- ---------------------------- 清理历史表（按依赖倒序） ----------------------------
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `cms_webmaster_contact`;
DROP TABLE IF EXISTS `cms_system_config`;
DROP TABLE IF EXISTS `cms_order_item`;
DROP TABLE IF EXISTS `cms_order`;
DROP TABLE IF EXISTS `cms_shipping_rule`;
DROP TABLE IF EXISTS `cms_cart`;
DROP TABLE IF EXISTS `cms_user_oauth`;
DROP TABLE IF EXISTS `cms_user`;
DROP TABLE IF EXISTS `cms_product_sku`;
DROP TABLE IF EXISTS `cms_product_spec_value`;
DROP TABLE IF EXISTS `cms_product_spec`;
DROP TABLE IF EXISTS `cms_product`;
DROP TABLE IF EXISTS `cms_product_category`;
DROP TABLE IF EXISTS `cms_image_compress_config`;
DROP TABLE IF EXISTS `cms_article_category`;
DROP TABLE IF EXISTS `cms_news_category`;
DROP TABLE IF EXISTS `cms_navigation_category`;
SET FOREIGN_KEY_CHECKS = 1;


-- ============================================================================
-- 一、内容分类模块
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 1.1 导航分类表（无限级：parent_id 自关联 + path 物化路径 + level 层级）
--     root 节点 parent_id 为 NULL；path 形如 /1/2/5/，便于用 LIKE '/1/2/%' 查后代
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_navigation_category` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                   COMMENT '主键ID',
  `parent_id`   BIGINT UNSIGNED DEFAULT NULL                              COMMENT '父级分类ID，NULL表示顶级分类（外键→本表id）',
  `path`        VARCHAR(500)    NOT NULL DEFAULT '/'                      COMMENT '层级路径（物化路径），如 /1/2/5/，用于快速查询所有祖先与后代',
  `level`       TINYINT UNSIGNED NOT NULL DEFAULT 1                       COMMENT '分类层级，从1开始，与path节点数一致',
  `name`        VARCHAR(100)    NOT NULL                                  COMMENT '导航分类名称',
  `alias`       VARCHAR(100)    DEFAULT NULL                              COMMENT '英文别名/标识，用于前端路由',
  `icon`        VARCHAR(255)    DEFAULT NULL                              COMMENT '分类图标URL或图标类名',
  `link_url`    VARCHAR(500)    DEFAULT NULL                              COMMENT '跳转链接；为空表示系统内链',
  `target`      VARCHAR(10)     NOT NULL DEFAULT '_self'                  COMMENT '链接打开方式：_self当前窗口 / _blank新窗口',
  `sort`        INT UNSIGNED    NOT NULL DEFAULT 0                        COMMENT '同级排序值，数值越小越靠前',
  `is_show`     TINYINT(1)      NOT NULL DEFAULT 1                        COMMENT '是否前台显示：1显示 0隐藏',
  `status`      TINYINT(1)      NOT NULL DEFAULT 1                        COMMENT '状态：1启用 0禁用',
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP        COMMENT '创建时间',
  `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at`  DATETIME        DEFAULT NULL                              COMMENT '软删除时间，NULL表示未删除',
  PRIMARY KEY (`id`)                                                       COMMENT '主键',
  KEY `idx_parent_id` (`parent_id`)                                        COMMENT '普通索引：按父级查子分类',
  KEY `idx_path` (`path`)                                                  COMMENT '普通索引：按层级路径查祖先/后代',
  KEY `idx_level_sort` (`level`, `sort`)                                   COMMENT '联合索引：按层级排序展示',
  CONSTRAINT `fk_navcat_parent` FOREIGN KEY (`parent_id`) REFERENCES `cms_navigation_category` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='导航分类表（支持无限级）';

-- ----------------------------------------------------------------------------
-- 1.2 新闻分类表（无限级）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_news_category` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                   COMMENT '主键ID',
  `parent_id`   BIGINT UNSIGNED DEFAULT NULL                              COMMENT '父级分类ID，NULL表示顶级分类（外键→本表id）',
  `path`        VARCHAR(500)    NOT NULL DEFAULT '/'                      COMMENT '层级路径（物化路径），如 /1/3/，用于快速查询所有祖先与后代',
  `level`       TINYINT UNSIGNED NOT NULL DEFAULT 1                       COMMENT '分类层级，从1开始',
  `name`        VARCHAR(100)    NOT NULL                                  COMMENT '新闻分类名称',
  `cover_image` VARCHAR(255)    DEFAULT NULL                              COMMENT '分类封面图URL',
  `description` VARCHAR(500)    DEFAULT NULL                              COMMENT '分类简介',
  `sort`        INT UNSIGNED    NOT NULL DEFAULT 0                        COMMENT '同级排序值，数值越小越靠前',
  `status`      TINYINT(1)      NOT NULL DEFAULT 1                        COMMENT '状态：1启用 0禁用',
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP        COMMENT '创建时间',
  `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at`  DATETIME        DEFAULT NULL                              COMMENT '软删除时间，NULL表示未删除',
  PRIMARY KEY (`id`)                                                       COMMENT '主键',
  KEY `idx_parent_id` (`parent_id`)                                        COMMENT '普通索引：按父级查子分类',
  KEY `idx_path` (`path`)                                                  COMMENT '普通索引：按层级路径查祖先/后代',
  KEY `idx_sort` (`sort`)                                                  COMMENT '普通索引：排序展示',
  CONSTRAINT `fk_newscat_parent` FOREIGN KEY (`parent_id`) REFERENCES `cms_news_category` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='新闻分类表（支持无限级）';

-- ----------------------------------------------------------------------------
-- 1.3 文章分类表（无限级）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_article_category` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                   COMMENT '主键ID',
  `parent_id`   BIGINT UNSIGNED DEFAULT NULL                              COMMENT '父级分类ID，NULL表示顶级分类（外键→本表id）',
  `path`        VARCHAR(500)    NOT NULL DEFAULT '/'                      COMMENT '层级路径（物化路径），如 /1/4/，用于快速查询所有祖先与后代',
  `level`       TINYINT UNSIGNED NOT NULL DEFAULT 1                       COMMENT '分类层级，从1开始',
  `name`        VARCHAR(100)    NOT NULL                                  COMMENT '文章分类名称',
  `alias`       VARCHAR(100)    DEFAULT NULL                              COMMENT '英文别名/标识，用于前端路由',
  `cover_image` VARCHAR(255)    DEFAULT NULL                              COMMENT '分类封面图URL',
  `description` VARCHAR(500)    DEFAULT NULL                              COMMENT '分类简介',
  `sort`        INT UNSIGNED    NOT NULL DEFAULT 0                        COMMENT '同级排序值，数值越小越靠前',
  `status`      TINYINT(1)      NOT NULL DEFAULT 1                        COMMENT '状态：1启用 0禁用',
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP        COMMENT '创建时间',
  `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at`  DATETIME        DEFAULT NULL                              COMMENT '软删除时间，NULL表示未删除',
  PRIMARY KEY (`id`)                                                       COMMENT '主键',
  KEY `idx_parent_id` (`parent_id`)                                        COMMENT '普通索引：按父级查子分类',
  KEY `idx_path` (`path`)                                                  COMMENT '普通索引：按层级路径查祖先/后代',
  KEY `idx_sort` (`sort`)                                                  COMMENT '普通索引：排序展示',
  CONSTRAINT `fk_artcat_parent` FOREIGN KEY (`parent_id`) REFERENCES `cms_article_category` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='文章分类表（支持无限级）';


-- ============================================================================
-- 二、工具配置模块
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 2.1 图片无损压缩配置表（上传/处理图片时按此规则压缩）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_image_compress_config` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT             COMMENT '主键ID',
  `name`              VARCHAR(100)    NOT NULL                            COMMENT '配置名称，便于后台识别',
  `driver`            VARCHAR(50)     NOT NULL DEFAULT 'local'            COMMENT '压缩驱动：local本地 / tinify / shortpixel 等',
  `api_key`           VARCHAR(255)    DEFAULT NULL                        COMMENT '第三方压缩服务API密钥',
  `api_secret`        VARCHAR(255)    DEFAULT NULL                        COMMENT '第三方压缩服务API密钥（部分服务需要）',
  `is_lossless`       TINYINT(1)      NOT NULL DEFAULT 1                   COMMENT '是否无损压缩：1无损 0有损',
  `compression_level` TINYINT UNSIGNED NOT NULL DEFAULT 6                  COMMENT '压缩等级0-9，数值越大压缩率越高',
  `max_width`         INT UNSIGNED    NOT NULL DEFAULT 0                   COMMENT '最大宽度（像素），0表示不限制',
  `max_height`        INT UNSIGNED    NOT NULL DEFAULT 0                   COMMENT '最大高度（像素），0表示不限制',
  `output_format`     VARCHAR(20)     NOT NULL DEFAULT 'auto'              COMMENT '输出格式：auto/jpg/png/webp',
  `convert_webp`      TINYINT(1)      NOT NULL DEFAULT 0                   COMMENT '是否转换为WebP：1是 0否',
  `preserve_metadata` TINYINT(1)      NOT NULL DEFAULT 0                   COMMENT '是否保留EXIF等元数据：1是 0否',
  `status`            TINYINT(1)      NOT NULL DEFAULT 1                   COMMENT '状态：1启用 0禁用',
  `created_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP   COMMENT '创建时间',
  `updated_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at`        DATETIME        DEFAULT NULL                         COMMENT '软删除时间，NULL表示未删除',
  PRIMARY KEY (`id`)                                                        COMMENT '主键',
  KEY `idx_status` (`status`)                                               COMMENT '普通索引：按状态筛选启用规则',
  KEY `idx_driver` (`driver`)                                               COMMENT '普通索引：按压缩驱动筛选'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='图片无损压缩配置表';


-- ============================================================================
-- 三、商品模块
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 3.1 商品分类表（无限级）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_product_category` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                   COMMENT '主键ID',
  `parent_id`   BIGINT UNSIGNED DEFAULT NULL                              COMMENT '父级分类ID，NULL表示顶级分类（外键→本表id）',
  `path`        VARCHAR(500)    NOT NULL DEFAULT '/'                      COMMENT '层级路径（物化路径），如 /1/2/5/，用于快速查询所有祖先与后代',
  `level`       TINYINT UNSIGNED NOT NULL DEFAULT 1                       COMMENT '分类层级，从1开始',
  `name`        VARCHAR(100)    NOT NULL                                  COMMENT '商品分类名称',
  `alias`       VARCHAR(100)    DEFAULT NULL                              COMMENT '英文别名/标识，用于前端路由',
  `cover_image` VARCHAR(255)    DEFAULT NULL                              COMMENT '分类封面图URL',
  `description` VARCHAR(500)    DEFAULT NULL                              COMMENT '分类简介',
  `sort`        INT UNSIGNED    NOT NULL DEFAULT 0                        COMMENT '同级排序值，数值越小越靠前',
  `is_show`     TINYINT(1)      NOT NULL DEFAULT 1                        COMMENT '是否前台显示：1显示 0隐藏',
  `status`      TINYINT(1)      NOT NULL DEFAULT 1                        COMMENT '状态：1启用 0禁用',
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP        COMMENT '创建时间',
  `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at`  DATETIME        DEFAULT NULL                              COMMENT '软删除时间，NULL表示未删除',
  PRIMARY KEY (`id`)                                                       COMMENT '主键',
  KEY `idx_parent_id` (`parent_id`)                                        COMMENT '普通索引：按父级查子分类',
  KEY `idx_path` (`path`)                                                  COMMENT '普通索引：按层级路径查祖先/后代',
  KEY `idx_sort` (`sort`)                                                  COMMENT '普通索引：排序展示',
  CONSTRAINT `fk_prodcat_parent` FOREIGN KEY (`parent_id`) REFERENCES `cms_product_category` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商品分类表（支持无限级）';

-- ----------------------------------------------------------------------------
-- 3.2 商品信息表（SPU 主表，价格/库存为 SKU 汇总冗余，避免实时聚合）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_product` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                 COMMENT '主键ID',
  `category_id`   BIGINT UNSIGNED NOT NULL                                COMMENT '所属商品分类ID（外键→cms_product_category.id）',
  `product_no`    VARCHAR(64)     NOT NULL                                COMMENT '商品货号/编码，唯一',
  `name`          VARCHAR(200)    NOT NULL                                COMMENT '商品名称',
  `sub_title`     VARCHAR(300)    DEFAULT NULL                            COMMENT '商品副标题/卖点',
  `cover_image`   VARCHAR(255)    DEFAULT NULL                            COMMENT '商品主图URL',
  `images`        JSON            DEFAULT NULL                            COMMENT '商品轮播图URL数组，JSON格式',
  `detail`        LONGTEXT                                                COMMENT '商品详情（富文本HTML）',
  `min_price`     DECIMAL(10,2)   NOT NULL DEFAULT 0.00                    COMMENT 'SKU最低销售价（冗余，取自SKU表）',
  `max_price`     DECIMAL(10,2)   NOT NULL DEFAULT 0.00                    COMMENT 'SKU最高销售价（冗余，取自SKU表）',
  `market_price`  DECIMAL(10,2)   NOT NULL DEFAULT 0.00                    COMMENT '市场价/划线价',
  `total_stock`   INT UNSIGNED    NOT NULL DEFAULT 0                       COMMENT 'SKU总库存（冗余，汇总SKU表）',
  `sales`         INT UNSIGNED    NOT NULL DEFAULT 0                       COMMENT '累计销量',
  `unit`          VARCHAR(20)     NOT NULL DEFAULT '件'                    COMMENT '计量单位',
  `weight`        DECIMAL(10,3)   NOT NULL DEFAULT 0.000                   COMMENT '商品默认重量（kg），用于运费计算',
  `is_recommend`  TINYINT(1)      NOT NULL DEFAULT 0                       COMMENT '是否推荐：1是 0否',
  `is_new`        TINYINT(1)      NOT NULL DEFAULT 0                       COMMENT '是否新品：1是 0否',
  `sort`          INT UNSIGNED    NOT NULL DEFAULT 0                       COMMENT '排序值，数值越小越靠前',
  `status`        TINYINT(1)      NOT NULL DEFAULT 0                       COMMENT '上架状态：1上架 0下架',
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP       COMMENT '创建时间',
  `updated_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at`    DATETIME        DEFAULT NULL                             COMMENT '软删除时间，NULL表示未删除',
  PRIMARY KEY (`id`)                                                        COMMENT '主键',
  UNIQUE KEY `uk_product_no` (`product_no`)                                 COMMENT '唯一索引：商品货号不可重复',
  KEY `idx_category_id` (`category_id`)                                     COMMENT '普通索引：按分类查商品',
  KEY `idx_status_sort` (`status`, `sort`)                                  COMMENT '联合索引：上架商品排序展示',
  KEY `idx_name` (`name`)                                                   COMMENT '普通索引：商品名称检索',
  CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `cms_product_category` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商品信息表（SPU）';

-- ----------------------------------------------------------------------------
-- 3.3 商品规格组表（如 颜色、尺码；SKU 由此生成）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_product_spec` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                   COMMENT '主键ID',
  `product_id`  BIGINT UNSIGNED NOT NULL                                  COMMENT '所属商品ID（外键→cms_product.id）',
  `name`        VARCHAR(50)     NOT NULL                                  COMMENT '规格组名称，如 颜色、尺码',
  `sort`        INT UNSIGNED    NOT NULL DEFAULT 0                        COMMENT '排序值，数值越小越靠前',
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP        COMMENT '创建时间',
  `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`)                                                       COMMENT '主键',
  KEY `idx_product_id` (`product_id`)                                      COMMENT '普通索引：按商品查规格组',
  CONSTRAINT `fk_spec_product` FOREIGN KEY (`product_id`) REFERENCES `cms_product` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商品规格组表';

-- ----------------------------------------------------------------------------
-- 3.4 商品规格值表（如 红色、L；每个规格组下的可选值）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_product_spec_value` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                   COMMENT '主键ID',
  `spec_id`     BIGINT UNSIGNED NOT NULL                                  COMMENT '所属规格组ID（外键→cms_product_spec.id）',
  `value`       VARCHAR(100)    NOT NULL                                  COMMENT '规格值名称，如 红色、L',
  `image`       VARCHAR(255)    DEFAULT NULL                              COMMENT '规格值图片URL（可选）',
  `sort`        INT UNSIGNED    NOT NULL DEFAULT 0                        COMMENT '排序值，数值越小越靠前',
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP        COMMENT '创建时间',
  `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`)                                                       COMMENT '主键',
  KEY `idx_spec_id` (`spec_id`)                                            COMMENT '普通索引：按规格组查规格值',
  CONSTRAINT `fk_specval_spec` FOREIGN KEY (`spec_id`) REFERENCES `cms_product_spec` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商品规格值表';

-- ----------------------------------------------------------------------------
-- 3.5 商品SKU表（含规格组合与库存；locked_stock 为已下单占用库存）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_product_sku` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                 COMMENT '主键ID',
  `product_id`    BIGINT UNSIGNED NOT NULL                                COMMENT '所属商品ID（外键→cms_product.id）',
  `sku_code`      VARCHAR(64)     NOT NULL                                COMMENT 'SKU编码，唯一',
  `spec_values`   JSON            DEFAULT NULL                            COMMENT '规格值组合，如 {"颜色":"红色","尺码":"L"}，JSON格式',
  `spec_text`     VARCHAR(255)    DEFAULT NULL                            COMMENT '规格文本摘要，如 红色;L，便于列表展示',
  `price`         DECIMAL(10,2)   NOT NULL DEFAULT 0.00                    COMMENT 'SKU销售价',
  `market_price`  DECIMAL(10,2)   NOT NULL DEFAULT 0.00                    COMMENT 'SKU市场价',
  `stock`         INT UNSIGNED    NOT NULL DEFAULT 0                       COMMENT '可用库存',
  `locked_stock`  INT UNSIGNED    NOT NULL DEFAULT 0                       COMMENT '锁定库存（已下单未付款/待发货占用）',
  `weight`        DECIMAL(10,3)   NOT NULL DEFAULT 0.000                   COMMENT 'SKU重量（kg），用于运费计算',
  `image`         VARCHAR(255)    DEFAULT NULL                            COMMENT 'SKU图片URL',
  `barcode`       VARCHAR(64)     DEFAULT NULL                            COMMENT '条形码',
  `status`        TINYINT(1)      NOT NULL DEFAULT 1                       COMMENT '状态：1启用 0禁用',
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP       COMMENT '创建时间',
  `updated_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at`    DATETIME        DEFAULT NULL                             COMMENT '软删除时间，NULL表示未删除',
  PRIMARY KEY (`id`)                                                        COMMENT '主键',
  UNIQUE KEY `uk_sku_code` (`sku_code`)                                     COMMENT '唯一索引：SKU编码不可重复',
  KEY `idx_product_id` (`product_id`)                                       COMMENT '普通索引：按商品查SKU',
  KEY `idx_stock` (`stock`)                                                 COMMENT '普通索引：低库存预警筛选',
  CONSTRAINT `fk_sku_product` FOREIGN KEY (`product_id`) REFERENCES `cms_product` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商品SKU表（含规格与库存）';


-- ============================================================================
-- 四、用户模块
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 4.1 核心用户信息表（CMS业务主体，与 Laravel users 认证账号一对一）
--     认证凭据由 users 承载，会员资料/积分/余额等由本表承载，
--     购物车与订单均以本表 id 为业务主体
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_user` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                COMMENT '主键ID',
  `user_id`         BIGINT UNSIGNED NOT NULL                               COMMENT '认证账号ID（外键→users.id），一个认证账号对应一条核心用户资料',
  `username`        VARCHAR(64)     NOT NULL                               COMMENT '用户昵称/前台显示名',
  `real_name`       VARCHAR(64)     DEFAULT NULL                           COMMENT '真实姓名',
  `avatar`          VARCHAR(255)    DEFAULT NULL                           COMMENT '用户头像URL',
  `gender`          TINYINT(1)      NOT NULL DEFAULT 0                      COMMENT '性别：0未知 1男 2女',
  `birthday`        DATE            DEFAULT NULL                           COMMENT '出生日期',
  `mobile`          VARCHAR(20)     DEFAULT NULL                           COMMENT '手机号码，唯一（NULL不参与唯一约束）',
  `email`           VARCHAR(100)    DEFAULT NULL                           COMMENT '电子邮箱',
  `member_level`    TINYINT UNSIGNED NOT NULL DEFAULT 1                     COMMENT '会员等级：1普通会员 2银卡 3金卡 4钻石',
  `points`          INT UNSIGNED    NOT NULL DEFAULT 0                      COMMENT '可用积分',
  `growth_value`    INT UNSIGNED    NOT NULL DEFAULT 0                      COMMENT '成长值，用于会员等级升级',
  `balance`         DECIMAL(10,2)   NOT NULL DEFAULT 0.00                   COMMENT '账户余额',
  `order_count`     INT UNSIGNED    NOT NULL DEFAULT 0                      COMMENT '累计下单数（冗余统计）',
  `total_amount`    DECIMAL(12,2)   NOT NULL DEFAULT 0.00                   COMMENT '累计消费金额（冗余统计）',
  `register_source` VARCHAR(30)     NOT NULL DEFAULT 'web'                  COMMENT '注册来源：web/wap/app/wechat/miniapp',
  `status`          TINYINT(1)      NOT NULL DEFAULT 1                      COMMENT '状态：1正常 0禁用',
  `is_verified`     TINYINT(1)      NOT NULL DEFAULT 0                      COMMENT '是否完成手机/实名验证：1是 0否',
  `last_login_at`   DATETIME        DEFAULT NULL                           COMMENT '最后登录时间',
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP      COMMENT '创建时间',
  `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at`      DATETIME        DEFAULT NULL                            COMMENT '软删除时间，NULL表示未删除',
  PRIMARY KEY (`id`)                                                         COMMENT '主键',
  UNIQUE KEY `uk_user_id` (`user_id`)                                        COMMENT '唯一索引：认证账号与核心用户资料一对一',
  UNIQUE KEY `uk_mobile` (`mobile`)                                          COMMENT '唯一索引：手机号不可重复',
  KEY `idx_member_level` (`member_level`)                                    COMMENT '普通索引：按会员等级筛选',
  KEY `idx_status` (`status`)                                                COMMENT '普通索引：按状态筛选',
  CONSTRAINT `fk_coreuser_auth` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='核心用户信息表';

-- ----------------------------------------------------------------------------
-- 4.2 用户第三方系统登入表（微信/QQ/微博/支付宝等开放平台账号绑定）
--     unionid 用于同一开放平台跨应用识别同一用户
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_user_oauth` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                COMMENT '主键ID',
  `user_id`         BIGINT UNSIGNED NOT NULL                               COMMENT '关联的核心用户ID（外键→cms_user.id）',
  `provider`        VARCHAR(30)     NOT NULL                               COMMENT '第三方平台：wechat/weibo/qq/alipay/github/google/apple',
  `openid`          VARCHAR(128)    NOT NULL                               COMMENT '第三方平台用户唯一标识 openid',
  `unionid`         VARCHAR(128)    DEFAULT NULL                           COMMENT '开放平台统一标识 unionid，用于跨应用打通用户',
  `nickname`        VARCHAR(100)    DEFAULT NULL                           COMMENT '第三方账号昵称',
  `avatar`          VARCHAR(255)    DEFAULT NULL                           COMMENT '第三方账号头像URL',
  `access_token`    VARCHAR(255)    DEFAULT NULL                           COMMENT '第三方访问令牌',
  `refresh_token`   VARCHAR(255)    DEFAULT NULL                           COMMENT '第三方刷新令牌',
  `token_expires_at` DATETIME       DEFAULT NULL                           COMMENT '访问令牌过期时间',
  `scope`           VARCHAR(255)    DEFAULT NULL                           COMMENT '第三方授权权限范围',
  `status`          TINYINT(1)      NOT NULL DEFAULT 1                      COMMENT '绑定状态：1有效 0已解绑',
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP      COMMENT '创建时间',
  `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`)                                                         COMMENT '主键',
  UNIQUE KEY `uk_provider_openid` (`provider`, `openid`)                      COMMENT '唯一索引：同一平台 openid 唯一，防止重复绑定',
  KEY `idx_user_id` (`user_id`)                                              COMMENT '普通索引：按用户查询已绑定平台',
  KEY `idx_unionid` (`unionid`)                                              COMMENT '普通索引：按 unionid 跨应用识别用户',
  CONSTRAINT `fk_oauth_user` FOREIGN KEY (`user_id`) REFERENCES `cms_user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户第三方系统登入表';


-- ============================================================================
-- 五、交易模块
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 5.1 运费配送规则表（订单结算时按区域/件数/重量/金额计算运费）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_shipping_rule` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT               COMMENT '主键ID',
  `name`            VARCHAR(100)    NOT NULL                              COMMENT '规则名称',
  `shipping_type`   TINYINT UNSIGNED NOT NULL DEFAULT 1                    COMMENT '配送方式：1快递 2物流 3自提 4电子配送',
  `billing_type`    TINYINT UNSIGNED NOT NULL DEFAULT 1                    COMMENT '计费方式：1按件数 2按重量 3按金额 4固定运费',
  `first_unit`      DECIMAL(10,3)   NOT NULL DEFAULT 1.000                 COMMENT '首件/首重/首额基数',
  `first_fee`       DECIMAL(10,2)   NOT NULL DEFAULT 0.00                  COMMENT '首件/首重运费',
  `next_unit`       DECIMAL(10,3)   NOT NULL DEFAULT 1.000                 COMMENT '续件/续重/续额基数',
  `next_fee`        DECIMAL(10,2)   NOT NULL DEFAULT 0.00                  COMMENT '续件/续重运费',
  `free_threshold`  DECIMAL(10,2)   NOT NULL DEFAULT 0.00                  COMMENT '满额包邮门槛（订单商品金额），0表示不启用',
  `regions`         JSON            DEFAULT NULL                           COMMENT '适用区域列表，如 ["北京","上海"]，NULL表示全国',
  `sort`            INT UNSIGNED    NOT NULL DEFAULT 0                     COMMENT '优先级排序，数值越小越先匹配',
  `status`          TINYINT(1)      NOT NULL DEFAULT 1                     COMMENT '状态：1启用 0禁用',
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP     COMMENT '创建时间',
  `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at`      DATETIME        DEFAULT NULL                           COMMENT '软删除时间，NULL表示未删除',
  PRIMARY KEY (`id`)                                                        COMMENT '主键',
  KEY `idx_status_sort` (`status`, `sort`)                                  COMMENT '联合索引：按启用状态与优先级匹配规则',
  KEY `idx_shipping_type` (`shipping_type`)                                 COMMENT '普通索引：按配送方式筛选'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='运费配送规则表';

-- ----------------------------------------------------------------------------
-- 5.2 购物车表（用户 + SKU 唯一，避免重复行）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_cart` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                   COMMENT '主键ID',
  `user_id`     BIGINT UNSIGNED NOT NULL                                  COMMENT '核心用户ID（外键→cms_user.id）',
  `product_id`  BIGINT UNSIGNED NOT NULL                                  COMMENT '商品ID（外键→cms_product.id）',
  `sku_id`      BIGINT UNSIGNED NOT NULL                                  COMMENT 'SKU ID（外键→cms_product_sku.id）',
  `quantity`    INT UNSIGNED    NOT NULL DEFAULT 1                        COMMENT '购买数量',
  `is_selected` TINYINT(1)      NOT NULL DEFAULT 1                        COMMENT '是否勾选结算：1是 0否',
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP        COMMENT '创建时间',
  `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`)                                                       COMMENT '主键',
  UNIQUE KEY `uk_user_sku` (`user_id`, `sku_id`)                           COMMENT '唯一索引：同一用户同一SKU仅一条记录',
  KEY `idx_product_id` (`product_id`)                                      COMMENT '普通索引：按商品筛选购物车项',
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `cms_user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `cms_product` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cart_sku` FOREIGN KEY (`sku_id`) REFERENCES `cms_product_sku` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='购物车表';

-- ----------------------------------------------------------------------------
-- 5.3 订单主表（购物清单）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_order` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT             COMMENT '主键ID',
  `order_no`          VARCHAR(64)     NOT NULL                            COMMENT '订单号，唯一',
  `user_id`           BIGINT UNSIGNED NOT NULL                            COMMENT '下单核心用户ID（外键→cms_user.id）',
  `shipping_rule_id`  BIGINT UNSIGNED DEFAULT NULL                        COMMENT '选用的配送规则ID（外键→cms_shipping_rule.id，规则删除后置NULL）',
  `goods_amount`      DECIMAL(10,2)   NOT NULL DEFAULT 0.00                COMMENT '商品总金额（订单明细求和）',
  `discount_amount`   DECIMAL(10,2)   NOT NULL DEFAULT 0.00                COMMENT '优惠金额',
  `shipping_fee`      DECIMAL(10,2)   NOT NULL DEFAULT 0.00                COMMENT '运费',
  `payable_amount`    DECIMAL(10,2)   NOT NULL DEFAULT 0.00                COMMENT '应付金额=商品金额-优惠+运费',
  `paid_amount`       DECIMAL(10,2)   NOT NULL DEFAULT 0.00                COMMENT '实付金额',
  `pay_method`        VARCHAR(30)     DEFAULT NULL                        COMMENT '支付方式：alipay/wechat/bank等',
  `pay_status`        TINYINT(1)      NOT NULL DEFAULT 0                   COMMENT '支付状态：0未支付 1已支付 2已退款',
  `order_status`      TINYINT UNSIGNED NOT NULL DEFAULT 0                  COMMENT '订单状态：0待付款 1待发货 2待收货 3已完成 4已取消 5售后中',
  `receiver_name`     VARCHAR(50)     NOT NULL                            COMMENT '收货人姓名',
  `receiver_phone`    VARCHAR(30)     NOT NULL                            COMMENT '收货人手机号',
  `receiver_province` VARCHAR(50)     DEFAULT NULL                        COMMENT '收货省份',
  `receiver_city`     VARCHAR(50)     DEFAULT NULL                        COMMENT '收货城市',
  `receiver_district` VARCHAR(50)     DEFAULT NULL                        COMMENT '收货区县',
  `receiver_address`  VARCHAR(255)    NOT NULL                            COMMENT '详细收货地址',
  `shipping_no`       VARCHAR(64)     DEFAULT NULL                        COMMENT '物流单号',
  `remark`            VARCHAR(500)    DEFAULT NULL                        COMMENT '订单备注',
  `paid_at`           DATETIME        DEFAULT NULL                        COMMENT '支付时间',
  `shipped_at`        DATETIME        DEFAULT NULL                        COMMENT '发货时间',
  `completed_at`      DATETIME        DEFAULT NULL                        COMMENT '完成时间',
  `created_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP   COMMENT '创建时间',
  `updated_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at`        DATETIME        DEFAULT NULL                         COMMENT '软删除时间，NULL表示未删除',
  PRIMARY KEY (`id`)                                                        COMMENT '主键',
  UNIQUE KEY `uk_order_no` (`order_no`)                                     COMMENT '唯一索引：订单号不可重复',
  KEY `idx_user_id` (`user_id`)                                             COMMENT '普通索引：按用户查订单',
  KEY `idx_shipping_rule_id` (`shipping_rule_id`)                           COMMENT '普通索引：按配送规则查订单',
  KEY `idx_order_status` (`order_status`)                                   COMMENT '普通索引：按订单状态筛选',
  KEY `idx_created_at` (`created_at`)                                       COMMENT '普通索引：按下单时间排序/统计',
  CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `cms_user` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_order_shipping` FOREIGN KEY (`shipping_rule_id`) REFERENCES `cms_shipping_rule` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='订单主表（购物清单）';

-- ----------------------------------------------------------------------------
-- 5.4 订单明细表（下单时写入商品/SKU/价格快照，避免后续数据变更影响历史订单）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_order_item` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                 COMMENT '主键ID',
  `order_id`      BIGINT UNSIGNED NOT NULL                                COMMENT '所属订单ID（外键→cms_order.id）',
  `product_id`    BIGINT UNSIGNED NOT NULL                                COMMENT '商品ID（外键→cms_product.id）',
  `sku_id`        BIGINT UNSIGNED NOT NULL                                COMMENT 'SKU ID（外键→cms_product_sku.id）',
  `product_name`  VARCHAR(200)    NOT NULL                                COMMENT '商品名称快照（下单时）',
  `spec_text`     VARCHAR(255)    DEFAULT NULL                            COMMENT '规格文本快照，如 红色;L',
  `product_image` VARCHAR(255)    DEFAULT NULL                            COMMENT '商品图片快照URL',
  `price`         DECIMAL(10,2)   NOT NULL                                COMMENT '成交单价快照',
  `quantity`      INT UNSIGNED    NOT NULL                                COMMENT '购买数量',
  `total_amount`  DECIMAL(10,2)   NOT NULL                                COMMENT '小计金额=成交单价×数量',
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP       COMMENT '创建时间',
  `updated_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`)                                                        COMMENT '主键',
  KEY `idx_order_id` (`order_id`)                                           COMMENT '普通索引：按订单查明细',
  KEY `idx_product_id` (`product_id`)                                       COMMENT '普通索引：按商品统计销售',
  KEY `idx_sku_id` (`sku_id`)                                               COMMENT '普通索引：按SKU统计销售',
  CONSTRAINT `fk_item_order` FOREIGN KEY (`order_id`) REFERENCES `cms_order` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_item_product` FOREIGN KEY (`product_id`) REFERENCES `cms_product` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_item_sku` FOREIGN KEY (`sku_id`) REFERENCES `cms_product_sku` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='订单明细表';


-- ============================================================================
-- 六、系统配置模块
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 6.1 系统初始化安装配置表（键值型，config_group=install 保存安装期参数）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_system_config` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                  COMMENT '主键ID',
  `config_group` VARCHAR(50)     NOT NULL DEFAULT 'base'                  COMMENT '配置分组：install安装 / base基础 / site站点 / upload上传',
  `config_key`   VARCHAR(100)    NOT NULL                                 COMMENT '配置键，如 site_name、installed、installed_version',
  `config_value` TEXT                                                     COMMENT '配置值（按 config_type 解析为字符串/数字/布尔/JSON）',
  `config_type`  VARCHAR(20)     NOT NULL DEFAULT 'string'                COMMENT '值类型：string/int/float/bool/json',
  `description`  VARCHAR(255)    DEFAULT NULL                             COMMENT '配置说明',
  `is_system`    TINYINT(1)      NOT NULL DEFAULT 0                       COMMENT '是否系统内置（内置项不可删除）：1是 0否',
  `sort`         INT UNSIGNED    NOT NULL DEFAULT 0                       COMMENT '排序值，数值越小越靠前',
  `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP       COMMENT '创建时间',
  `updated_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`)                                                        COMMENT '主键',
  UNIQUE KEY `uk_group_key` (`config_group`, `config_key`)                  COMMENT '唯一索引：同一分组下配置键不可重复',
  KEY `idx_config_group` (`config_group`)                                   COMMENT '普通索引：按分组加载配置'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统初始化安装配置表（键值型）';

-- ----------------------------------------------------------------------------
-- 6.2 站长联络方式配置表（前台页脚/联系我们展示，支持多种联系方式）
-- ----------------------------------------------------------------------------
CREATE TABLE `cms_webmaster_contact` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT                 COMMENT '主键ID',
  `contact_type`  VARCHAR(30)     NOT NULL                                COMMENT '联系方式类型：email/phone/wechat/qq/whatsapp/website',
  `contact_value` VARCHAR(255)    NOT NULL                                COMMENT '联系方式内容（账号/号码/链接）',
  `label`         VARCHAR(50)     DEFAULT NULL                            COMMENT '显示名称，如 客服微信、商务合作QQ',
  `qrcode`        VARCHAR(255)    DEFAULT NULL                            COMMENT '二维码图片URL（微信/QQ等）',
  `sort`          INT UNSIGNED    NOT NULL DEFAULT 0                       COMMENT '排序值，数值越小越靠前',
  `is_show`       TINYINT(1)      NOT NULL DEFAULT 1                       COMMENT '是否前台展示：1是 0否',
  `status`        TINYINT(1)      NOT NULL DEFAULT 1                       COMMENT '状态：1启用 0禁用',
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP       COMMENT '创建时间',
  `updated_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`)                                                        COMMENT '主键',
  KEY `idx_contact_type` (`contact_type`)                                   COMMENT '普通索引：按联系方式类型筛选',
  KEY `idx_status_sort` (`status`, `sort`)                                  COMMENT '联合索引：前台按启用状态排序展示'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='站长联络方式配置表';


-- ============================================================================
-- 七、系统初始化数据（安装时写入，后续由安装程序更新 installed 状态）
-- ============================================================================
INSERT INTO `cms_system_config` (`config_group`, `config_key`, `config_value`, `config_type`, `description`, `is_system`, `sort`) VALUES
('install', 'installed',            '0',                 'bool',   '系统是否已安装：0否 1是',        1, 10),
('install', 'installed_version',    '1.0.0',             'string', '已安装系统版本号',               1, 20),
('install', 'installed_at',         '',                  'string', '安装完成时间（安装成功时写入）',   1, 30),
('base',    'site_name',            '开源CMS',           'string', '站点名称',                       1, 10),
('base',    'site_url',             '',                  'string', '站点根地址',                     1, 20),
('base',    'timezone',             'Asia/Shanghai',     'string', '系统时区',                       1, 30),
('base',    'language',             'zh_CN',             'string', '系统默认语言',                   1, 40),
('upload',  'image_compress_rule',  '0',                 'int',    '启用的图片压缩配置ID，0表示不压缩', 1, 10);
