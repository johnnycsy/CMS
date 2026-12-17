# 开源 CMS 系统 · 数据库与业务设计说明

> 配套文件：`cms_schema.sql`（完整 MySQL DDL）
> 适用范围：内容展示 + 电商交易的开源 CMS 系统
> 数据库约定：InnoDB / utf8mb4 / 表前缀 `cms_` / Laravel `users` 仅作认证账号，业务主体为 `cms_user`（一对一）

## 目录

- [一、数据库逻辑关系分析](#一数据库逻辑关系分析)
  - [1.1 表清单总览](#11-表清单总览)
  - [1.2 表间关联关系（ER）](#12-表间关联关系er)
  - [1.3 外键与基数对照](#13-外键与基数对照)
  - [1.4 数据流向](#14-数据流向)
- [二、功能框架结构](#二功能框架结构)
  - [2.1 模块划分](#21-模块划分)
  - [2.2 模块依赖关系](#22-模块依赖关系)
  - [2.3 分层架构视角](#23-分层架构视角)
- [三、业务结构说明](#三业务结构说明)
  - [3.1 核心业务流程](#31-核心业务流程)
  - [3.2 模块交互矩阵](#32-模块交互矩阵)
  - [3.3 关键一致性设计](#33-关键一致性设计)

---

## 一、数据库逻辑关系分析

### 1.1 表清单总览

| 序号 | 表名 | 中文说明 | 所属模块 | 关键唯一键 / 索引 |
| --- | --- | --- | --- | --- |
| 1 | `cms_user` | 核心用户信息表 | 用户 | `uk_user_id`、`uk_mobile` |
| 2 | `cms_user_oauth` | 用户第三方系统登入表 | 用户 | `uk_provider_openid`、`idx_unionid` |
| 3 | `cms_navigation_category` | 导航分类表（无限级） | 内容分类 | `idx_path`、`idx_parent_id` |
| 4 | `cms_news_category` | 新闻分类表（无限级） | 内容分类 | `idx_path`、`idx_parent_id` |
| 5 | `cms_article_category` | 文章分类表（无限级） | 内容分类 | `idx_path`、`idx_parent_id` |
| 6 | `cms_image_compress_config` | 图片无损压缩配置表 | 工具配置 | `idx_status`、`idx_driver` |
| 7 | `cms_product_category` | 商品分类表（无限级） | 商品 | `idx_path`、`idx_parent_id` |
| 8 | `cms_product` | 商品信息表（SPU） | 商品 | `uk_product_no`、`idx_category_id` |
| 9 | `cms_product_spec` | 商品规格组表 | 商品 | `idx_product_id` |
| 10 | `cms_product_spec_value` | 商品规格值表 | 商品 | `idx_spec_id` |
| 11 | `cms_product_sku` | 商品 SKU 表（规格+库存） | 商品 | `uk_sku_code`、`idx_product_id` |
| 12 | `cms_cart` | 购物车表 | 交易 | `uk_user_sku`、`idx_product_id` |
| 13 | `cms_order` | 订单主表（购物清单） | 交易 | `uk_order_no`、`idx_user_id` |
| 14 | `cms_order_item` | 订单明细表 | 交易 | `idx_order_id`、`idx_sku_id` |
| 15 | `cms_shipping_rule` | 运费配送规则表 | 交易 | `idx_status_sort`、`idx_shipping_type` |
| 16 | `cms_system_config` | 系统初始化安装配置表 | 系统配置 | `uk_group_key`、`idx_config_group` |
| 17 | `cms_webmaster_contact` | 站长联络方式配置表 | 系统配置 | `idx_contact_type`、`idx_status_sort` |

> 外部依赖表：`users`（Laravel 自带），仅承载认证凭据，与 `cms_user` 一对一；业务主体统一为 `cms_user`。

### 1.2 表间关联关系（ER）

```mermaid
erDiagram
    users          ||--o| cms_user : "认证账号一对一"
    cms_user       ||--o{ cms_user_oauth : "绑定第三方账号"
    cms_user       ||--o{ cms_cart : "加入购物车"
    cms_user       ||--o{ cms_order : "下单"

    cms_navigation_category ||--o{ cms_navigation_category : "无限级父子"
    cms_news_category       ||--o{ cms_news_category : "无限级父子"
    cms_article_category    ||--o{ cms_article_category : "无限级父子"
    cms_product_category    ||--o{ cms_product_category : "无限级父子"

    cms_product_category ||--o{ cms_product : "分类包含商品"
    cms_product          ||--o{ cms_product_spec : "定义规格组"
    cms_product_spec     ||--o{ cms_product_spec_value : "包含规格值"
    cms_product          ||--o{ cms_product_sku : "生成SKU"

    cms_product_sku ||--o{ cms_cart : "购物车项"
    cms_product     ||--o{ cms_cart : "购物车商品"

    cms_shipping_rule ||--o{ cms_order : "运费计费规则"
    cms_order         ||--o{ cms_order_item : "订单明细"
    cms_product       ||--o{ cms_order_item : "商品快照来源"
    cms_product_sku   ||--o{ cms_order_item : "SKU快照来源"

    cms_image_compress_config }o--o{ cms_product : "上传时压缩图片"
    cms_image_compress_config }o--o{ cms_news_category : "上传时压缩图片"
    cms_system_config ||--o{ cms_webmaster_contact : "站点配置统筹展示"
```

### 1.3 外键与基数对照

| 子表.字段 | 父表.字段 | 基数 | 删除行为 | 说明 |
| --- | --- | --- | --- | --- |
| `cms_user.user_id` | `users.id` | 1:1 | CASCADE | 认证账号与核心用户资料一对一，删认证账号级联删资料 |
| `cms_user_oauth.user_id` | `cms_user.id` | N:1 | CASCADE | 删用户级联解绑所有第三方账号 |
| `cms_navigation_category.parent_id` | `cms_navigation_category.id` | 自关联 1:N | RESTRICT | 禁止删除含子级的分类 |
| `cms_news_category.parent_id` | `cms_news_category.id` | 自关联 1:N | RESTRICT | 同上 |
| `cms_article_category.parent_id` | `cms_article_category.id` | 自关联 1:N | RESTRICT | 同上 |
| `cms_product_category.parent_id` | `cms_product_category.id` | 自关联 1:N | RESTRICT | 同上 |
| `cms_product.category_id` | `cms_product_category.id` | N:1 | RESTRICT | 分类下有商品时禁止删除 |
| `cms_product_spec.product_id` | `cms_product.id` | N:1 | CASCADE | 删商品级联删规格组 |
| `cms_product_spec_value.spec_id` | `cms_product_spec.id` | N:1 | CASCADE | 删规格组级联删规格值 |
| `cms_product_sku.product_id` | `cms_product.id` | N:1 | CASCADE | 删商品级联删 SKU |
| `cms_cart.user_id` | `cms_user.id` | N:1 | CASCADE | 删用户清空购物车 |
| `cms_cart.product_id` | `cms_product.id` | N:1 | CASCADE | — |
| `cms_cart.sku_id` | `cms_product_sku.id` | N:1 | CASCADE | — |
| `cms_order.user_id` | `cms_user.id` | N:1 | RESTRICT | 存在订单时禁止删用户 |
| `cms_order.shipping_rule_id` | `cms_shipping_rule.id` | N:1(可空) | SET NULL | 规则删除后置空 |
| `cms_order_item.order_id` | `cms_order.id` | N:1 | CASCADE | 删订单级联删明细 |
| `cms_order_item.product_id` | `cms_product.id` | N:1 | RESTRICT | 存在明细时禁止删商品 |
| `cms_order_item.sku_id` | `cms_product_sku.id` | N:1 | RESTRICT | 存在明细时禁止删 SKU |

### 1.4 数据流向

数据库中的核心数据流可归纳为五条主链路：

```mermaid
flowchart LR
    subgraph FLOW1[内容流]
        NC[导航/新闻/文章分类] -->|分类归属| CT[新闻/文章内容]
        NC -->|层级路径 path| MENU[前端导航菜单]
    end

    subgraph FLOW2[商品流]
        PC[商品分类] --> P[商品SPU]
        P --> PS[规格组]
        PS --> PV[规格值]
        P --> SKU[SKU+库存/价格]
        SKU -->|汇总冗余| P
    end

    subgraph FLOW3[交易流]
        SKU --> CART[购物车]
        CUSER -->|用户身份| CART
        CART -->|勾选结算| ORDER[订单]
        CUSER -->|用户身份| ORDER
        SR[运费规则] -->|计算运费| ORDER
        ORDER --> ITEM[订单明细/快照]
        ORDER -->|支付/发货| STOCK[SKU库存变动]
    end

    subgraph FLOW4[配置流]
        SYS[系统初始化配置] --> GLOBAL[全站参数]
        CONTACT[站长联络方式] --> FOOTER[前台页脚展示]
        COMP[图片压缩配置] --> UPLOAD[图片上传处理]
    end

    subgraph FLOW5[用户流]
        UAUTH[users认证账号] -->|一对一| CUSER[核心用户cms_user]
        CUSER -->|绑定第三方账号| OAUTH[cms_user_oauth]
        OAUTH -->|openid/unionid识别| CUSER
    end
```

**链路说明：**

1. **内容流**：分类表通过 `path` 物化路径组织成树，前端据此生成无限级导航；内容按分类 ID 归属。
2. **商品流**：分类 → 商品 → 规格组 → 规格值 → SKU。SKU 的价格区间与库存汇总后冗余写回商品表（`min_price`/`max_price`/`total_stock`），列表页避免实时聚合。
3. **交易流**：用户选 SKU 入购物车 → 勾选结算生成订单 → 运费规则按区域/件重/金额计算运费 → 写入订单明细（商品与价格快照）→ 支付/发货驱动 SKU 库存扣减与锁定释放。
4. **配置流**：系统配置提供全站基础参数与安装状态；站长联系方式供前台展示；图片压缩配置在上传图片时被内容模块与商品模块共同调用。
5. **用户流**：Laravel `users` 提供认证凭据，与 `cms_user` 一对一；`cms_user` 承载会员资料/积分/余额并作为购物车与订单的业务主体；`cms_user_oauth` 通过 `provider + openid` 唯一绑定第三方账号，`unionid` 用于同一开放平台跨应用识别用户，登录后可回流至核心用户。

---

## 二、功能框架结构

### 2.1 模块划分

| 一级模块 | 子功能 | 涉及数据表 | 职责 |
| --- | --- | --- | --- |
| **内容分类模块** | 导航管理、新闻分类、文章分类 | `cms_navigation_category`、`cms_news_category`、`cms_article_category` | 维护无限级分类树，驱动前台导航与内容归类 |
| **商品模块** | 商品分类、商品管理、规格管理、SKU 管理 | `cms_product_category`、`cms_product`、`cms_product_spec`、`cms_product_spec_value`、`cms_product_sku` | 商品主数据、规格组合、SKU 与库存价格 |
| **交易模块** | 购物车、订单、运费规则 | `cms_cart`、`cms_order`、`cms_order_item`、`cms_shipping_rule` | 选购、结算、运费计算、订单履约 |
| **工具配置模块** | 图片无损压缩 | `cms_image_compress_config` | 统一图片上传压缩策略 |
| **系统配置模块** | 安装初始化、联络方式 | `cms_system_config`、`cms_webmaster_contact` | 系统参数、安装状态、站长联络信息 |
| **用户模块** | 核心用户、第三方登入 | `cms_user`、`cms_user_oauth`；依赖 `users`（框架自带） | 承接认证账号，维护会员资料/积分/余额/成长值，统一管理第三方账号绑定，为交易提供业务主体 |

### 2.2 模块依赖关系

```mermaid
flowchart TD
    SYS[系统配置模块] -->|全局参数| CONTENT[内容分类模块]
    SYS -->|全局参数| GOODS[商品模块]
    SYS -->|全局参数| TRADE[交易模块]

    COMP[工具配置模块] -->|图片压缩| CONTENT
    COMP -->|图片压缩| GOODS

    AUTH[users认证] -->|一对一| USER[用户模块]
    USER -->|用户身份| TRADE
    USER -->|第三方登录回流| FRONT[前台展示]

    CONTENT -->|分类层级| FRONT
    GOODS -->|商品/SKU数据| TRADE
    TRADE -->|订单/运费| FRONT
    SYS -->|站点配置| FRONT
```

**依赖要点：**

- **系统配置模块**是全局基础，内容、商品、交易三模块均依赖其参数。
- **工具配置模块**（图片压缩）被内容与商品模块复用，属于横向支撑能力。
- **用户模块**以 `cms_user` 为业务主体：向上承接 Laravel `users` 的认证凭据（一对一），向下为交易模块提供用户身份，并通过 `cms_user_oauth` 统一管理第三方登录入口。
- **商品模块**是交易模块的上游：没有商品与 SKU，购物车和订单无从产生。
- **内容分类模块**相对独立，主要服务前台展示，与交易无强耦合。

### 2.3 分层架构视角

```
┌─────────────────────────────────────────────┐
│  展示层   前台导航 / 商品列表 / 购物车 / 订单中心 │
├─────────────────────────────────────────────┤
│  业务层   内容服务 │ 商品服务 │ 交易服务 │ 用户服务 │ 配置服务 │
├─────────────────────────────────────────────┤
│  领域层   分类树 │ SPU/SKU │ 核心用户 │ 第三方登入 │ 购物车 │ 订单 │ 运费规则 │
├─────────────────────────────────────────────┤
│  数据层   17 张 cms_* 表 + users 表            │
└─────────────────────────────────────────────┘
```

---

## 三、业务结构说明

### 3.1 核心业务流程

#### 流程一：内容发布（无限级分类）

```mermaid
flowchart TD
    A[创建顶级分类 parent_id=NULL level=1] --> B[创建子分类 计算path与level]
    B --> C[填写分类名称/图标/排序/状态]
    C --> D[发布新闻/文章归属分类]
    D --> E[前端按path生成树形导航并展示内容]
```

- 新增子分类时，`path = 父级path + 父级id + '/'`，`level = 父级level + 1`。
- 查询某节点所有后代：`WHERE path LIKE '当前path%' `；查询祖先：解析 `path` 中的 ID 列表。

#### 流程二：商品上架

```mermaid
flowchart TD
    A[建立商品分类] --> B[创建商品SPU 填基础信息/主图/详情]
    B --> C[定义规格组 如颜色/尺码]
    C --> D[录入规格值 如红色/L]
    D --> E[按规格值笛卡尔积生成SKU 设置价格/库存/重量]
    E --> F[汇总SKU最低最高价与总库存回写商品表]
    F --> G[设置上架状态 status=1]
```

#### 流程三：购物结算与订单履约

```mermaid
flowchart TD
    A[用户浏览商品 选择SKU] --> B[加入购物车 uk_user_sku去重]
    B --> C[勾选 is_selected=1 的条目]
    C --> D[按收货区域+件重金额匹配运费规则]
    D --> E[计算应付金额 生成订单号]
    E --> F[写入订单明细 保存商品/规格/价格快照]
    F --> G[锁定SKU库存 locked_stock 增加]
    G --> H{支付}
    H -->|成功| I[pay_status=1 扣减stock与locked_stock]
    I --> J[发货 填物流单号 order_status=2]
    J --> K[收货完成 order_status=3]
    H -->|超时未付/取消| L[释放locked_stock order_status=4]
```

#### 流程四：系统安装与配置

```mermaid
flowchart TD
    A[安装程序检测 install.installed=0] --> B[写入站点基础参数 site_name/site_url等]
    B --> C[初始化站长联络方式]
    C --> D[配置图片压缩规则]
    D --> E[安装完成 置 installed=1 写入版本与时间]
```

#### 流程五：用户注册与第三方登入

```mermaid
flowchart TD
    A[users 创建认证账号] --> B[同步创建 cms_user 核心用户资料]
    B --> C{登录方式}
    C -->|账号密码/手机| D[users 认证成功 更新 last_login_at]
    C -->|第三方授权| E[按 provider+openid 查找 cms_user_oauth]
    E -->|已绑定| F[定位 cms_user 完成登录]
    E -->|未绑定| G[按 unionid/openid 新建或合并用户 写入绑定关系]
    D --> H[购物车/订单以 cms_user.id 为业务主体]
    F --> H
    G --> H
```

- 一个 `users` 认证账号仅对应一条 `cms_user`（`uk_user_id`）；手机号 `uk_mobile` 防重复注册。
- 同一第三方平台的 `openid` 唯一（`uk_provider_openid`）；`unionid` 用于跨应用打通，避免同一用户产生多个账号。

### 3.2 模块交互矩阵

| 交互场景 | 发起模块 | 接收模块 | 数据载体 / 动作 |
| --- | --- | --- | --- |
| 注册资料同步 | 认证模块（`users`） | 用户模块 | 创建认证账号后同步写入 `cms_user`（`uk_user_id` 一对一） |
| 第三方授权登录 | 用户模块 | 用户模块 | `provider + openid` 匹配 `cms_user_oauth`，解析到 `cms_user`，必要时用 `unionid` 合并 |
| 用户身份传递 | 用户模块 | 交易模块 | `cms_user.id` 作为购物车 `user_id` 与订单 `user_id` |
| 上传图片自动压缩 | 内容/商品模块 | 工具配置模块 | 读取启用的压缩配置，按规则生成图片 |
| 商品按分类展示 | 商品模块 | 内容分类模块 | `category_id` 关联 `cms_product_category` |
| 购物车加入 SKU | 交易模块 | 商品模块 | `sku_id` 校验库存与状态 |
| 结算计算运费 | 交易模块 | 交易模块（运费规则） | 区域 + 件重/金额匹配 `cms_shipping_rule` |
| 下单生成明细 | 交易模块 | 商品模块 | 读取 SKU 当前价格/规格写入快照 |
| 支付/发货影响库存 | 交易模块 | 商品模块 | 更新 `cms_product_sku.stock` / `locked_stock` |
| 前台页脚展示联络 | 系统配置模块 | 展示层 | 读取 `cms_webmaster_contact` 启用项 |
| 全站参数读取 | 各模块 | 系统配置模块 | 按 `config_group` 加载 `cms_system_config` |

### 3.3 关键一致性设计

| 设计点 | 说明 |
| --- | --- |
| **用户主体统一** | Laravel `users` 仅作认证凭据，会员资料、积分、余额与交易身份统一由 `cms_user.id` 承载，两者通过 `uk_user_id` 一对一绑定；避免交易表直接依赖框架认证表。 |
| **第三方账号唯一性** | `uk_provider_openid` 保证同一平台 `openid` 不重复绑定；`unionid` 用于开放平台跨应用识别同一用户，防止重复建档。 |
| **无限级分类** | 采用「邻接表 `parent_id` + 物化路径 `path` + 层级 `level`」混合模型，兼顾树形结构与高效查询；`parent_id` 用 NULL 表示根节点，以满足外键约束。 |
| **冗余字段一致性** | 商品表的 `min_price`/`max_price`/`total_stock` 与 SKU 表为冗余关系，需在 SKU 增删改时同步更新，以换取列表查询性能。 |
| **订单快照** | 订单明细保存商品名、规格、图片、成交价快照，避免商品后续改价/改名影响历史订单。 |
| **库存两段式** | `stock` 为可用库存，`locked_stock` 为占用库存；下单锁库存、支付扣库存、取消释放库存，避免超卖。 |
| **删除策略** | 历史订单相关（`cms_order`、`cms_order_item` 的 product/sku 外键）使用 RESTRICT 保证可追溯；购物车、SKU、规格等从属数据使用 CASCADE 保证无孤儿记录；配送规则删除置 NULL。 |
| **软删除** | 分类、商品、SKU、订单、配置类表均含 `deleted_at`，业务删除不物理移除，便于恢复与审计。 |
| **唯一性约束** | 商品货号 `product_no`、SKU 编码 `sku_code`、订单号 `order_no`、购物车 `(user_id, sku_id)`、配置 `(config_group, config_key)`、用户 `user_id`、手机号 `mobile`、第三方 `(provider, openid)` 均设唯一索引防重复。 |
| **金额精度** | 金额字段使用 `DECIMAL` 而非浮点，杜绝精度误差；常规金额（价格/余额/运费）用 `DECIMAL(10,2)`，累计消费金额用 `DECIMAL(12,2)`，重量用 `DECIMAL(10,3)`。 |
