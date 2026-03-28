-- 女朋友点菜系统数据库初始化脚本
-- 创建数据库
CREATE DATABASE IF NOT EXISTS gf_order_system 
    DEFAULT CHARACTER SET utf8mb4 
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE gf_order_system;

-- 用户表
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE COMMENT '用户名',
    password VARCHAR(255) NOT NULL COMMENT '密码',
    nickname VARCHAR(50) DEFAULT '' COMMENT '昵称',
    avatar VARCHAR(255) DEFAULT '' COMMENT '头像',
    phone VARCHAR(20) DEFAULT '' COMMENT '手机号',
    user_type TINYINT NOT NULL DEFAULT 2 COMMENT '用户类型:1女朋友2访客3管理员',
    status TINYINT NOT NULL DEFAULT 1 COMMENT '状态:0禁用1启用',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_type (user_type),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户表';

-- 分类表
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL COMMENT '分类名称',
    icon VARCHAR(50) DEFAULT '' COMMENT '图标',
    sort_order INT NOT NULL DEFAULT 0 COMMENT '排序',
    status TINYINT NOT NULL DEFAULT 1 COMMENT '状态:0禁用1启用',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_sort (sort_order),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='分类表';

-- 菜品表
CREATE TABLE IF NOT EXISTS dishes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL COMMENT '分类ID',
    name VARCHAR(100) NOT NULL COMMENT '菜品名称',
    description TEXT COMMENT '描述',
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT '价格',
    image VARCHAR(255) DEFAULT '' COMMENT '图片',
    stock INT NOT NULL DEFAULT 999 COMMENT '库存',
    sales INT NOT NULL DEFAULT 0 COMMENT '销量',
    status TINYINT NOT NULL DEFAULT 1 COMMENT '状态:0下架1上架',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category_id),
    INDEX idx_status (status),
    INDEX idx_sales (sales)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='菜品表';

-- 菜品可见性表
CREATE TABLE IF NOT EXISTS dish_visibility (
    id INT PRIMARY KEY AUTO_INCREMENT,
    dish_id INT NOT NULL COMMENT '菜品ID',
    platform TINYINT NOT NULL COMMENT '平台:1女朋友端2访客端',
    is_visible TINYINT NOT NULL DEFAULT 1 COMMENT '是否可见:0不可见1可见',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_dish_platform (dish_id, platform),
    INDEX idx_platform (platform),
    INDEX idx_visible (is_visible)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='菜品可见性表';

-- 购物车表
CREATE TABLE IF NOT EXISTS cart_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL COMMENT '用户ID',
    dish_id INT NOT NULL COMMENT '菜品ID',
    quantity INT NOT NULL DEFAULT 1 COMMENT '数量',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_user_dish (user_id, dish_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='购物车表';

-- 订单表
CREATE TABLE IF NOT EXISTS orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_no VARCHAR(32) NOT NULL UNIQUE COMMENT '订单号',
    user_id INT NOT NULL COMMENT '用户ID',
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT '总金额',
    payment_type TINYINT NOT NULL DEFAULT 2 COMMENT '支付方式:1亲亲支付2普通支付',
    payment_status TINYINT NOT NULL DEFAULT 0 COMMENT '支付状态:0未支付1已支付',
    order_status TINYINT NOT NULL DEFAULT 0 COMMENT '订单状态:0待处理1已确认2已完成3已取消',
    remark VARCHAR(255) DEFAULT '' COMMENT '备注',
    paid_at DATETIME DEFAULT NULL COMMENT '支付时间',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_order_no (order_no),
    INDEX idx_status (order_status),
    INDEX idx_payment_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='订单表';

-- 订单详情表
CREATE TABLE IF NOT EXISTS order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL COMMENT '订单ID',
    dish_id INT NOT NULL COMMENT '菜品ID',
    dish_name VARCHAR(100) NOT NULL COMMENT '菜品名称',
    dish_price DECIMAL(10,2) NOT NULL COMMENT '菜品价格',
    dish_image VARCHAR(255) DEFAULT '' COMMENT '菜品图片',
    quantity INT NOT NULL DEFAULT 1 COMMENT '数量',
    subtotal DECIMAL(10,2) NOT NULL COMMENT '小计',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='订单详情表';

-- 预约表
CREATE TABLE IF NOT EXISTS reservations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL COMMENT '用户ID',
    dish_id INT NOT NULL COMMENT '菜品ID',
    reserve_date DATE NOT NULL COMMENT '预约日期',
    remark VARCHAR(255) DEFAULT '' COMMENT '备注',
    status TINYINT NOT NULL DEFAULT 0 COMMENT '状态:0待确认1已确认2已完成3已取消',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_dish (dish_id),
    INDEX idx_date (reserve_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='预约表';

-- 评价表
CREATE TABLE IF NOT EXISTS reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL COMMENT '用户ID',
    dish_id INT NOT NULL COMMENT '菜品ID',
    order_id INT DEFAULT NULL COMMENT '订单ID',
    rating TINYINT NOT NULL DEFAULT 5 COMMENT '评分1-5',
    content TEXT COMMENT '评价内容',
    images VARCHAR(1000) DEFAULT '' COMMENT '评价图片JSON',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_dish (dish_id),
    INDEX idx_order (order_id),
    INDEX idx_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='评价表';

-- 评价回复表
CREATE TABLE IF NOT EXISTS review_replies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    review_id INT NOT NULL COMMENT '评价ID',
    admin_id INT NOT NULL COMMENT '管理员ID',
    content TEXT NOT NULL COMMENT '回复内容',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_review (review_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='评价回复表';

-- 操作日志表
CREATE TABLE IF NOT EXISTS operation_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT DEFAULT NULL COMMENT '用户ID',
    username VARCHAR(50) DEFAULT '' COMMENT '用户名',
    action VARCHAR(50) NOT NULL COMMENT '操作类型',
    module VARCHAR(50) NOT NULL COMMENT '模块',
    detail TEXT COMMENT '详情',
    ip VARCHAR(45) DEFAULT '' COMMENT 'IP地址',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_module (module),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='操作日志表';

-- 系统配置表
CREATE TABLE IF NOT EXISTS system_config (
    id INT PRIMARY KEY AUTO_INCREMENT,
    config_key VARCHAR(50) NOT NULL UNIQUE COMMENT '配置键',
    config_value TEXT COMMENT '配置值',
    description VARCHAR(255) DEFAULT '' COMMENT '描述',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统配置表';

-- 初始化数据
-- 注意：密码使用PHP password_hash函数生成的bcrypt哈希

-- 管理员账号 (密码: admin123)
INSERT INTO users (username, password, nickname, user_type, status) VALUES
('admin', '$2y$12$uAKGumA6zmMnpQd/Jv7KS.RWJbRn/SH7JgWxQ.ZdB4EphhHME4NOu', '系统管理员', 3, 1);

-- 女朋友账号 (密码: love123)
INSERT INTO users (username, password, nickname, user_type, status) VALUES
('girlfriend', '$2y$12$XQVCKbonD7iSuzFzRuZ4j.Wtdp6E9sA3vYrFxPrzG0eYJyV4DezU6', '亲爱的', 1, 1);

-- 访客账号 (密码: guest123)
INSERT INTO users (username, password, nickname, user_type, status) VALUES
('guest', '$2y$12$4vZeD2JQNUfQfnVKT60eMOwZ2GHSJxpq4G.Ww06Knb96.FrvM1K9a', '访客用户', 2, 1);

-- 分类数据
INSERT INTO categories (name, icon, sort_order, status) VALUES
('主食', 'KnifeFork', 1, 1),
('热菜', 'Dish', 2, 1),
('凉菜', 'DishDot', 3, 1),
('汤品', 'Bowl', 4, 1),
('甜点', 'Lollipop', 5, 1),
('饮品', 'GobletFull', 6, 1);

-- 菜品数据
INSERT INTO dishes (category_id, name, description, price, image, stock, sales, status) VALUES
(1, '米饭', '香喷喷的白米饭', 2.00, '', 999, 100, 1),
(1, '面条', '手工拉面', 12.00, '', 999, 80, 1),
(1, '饺子', '猪肉白菜馅饺子', 18.00, '', 999, 60, 1),
(2, '宫保鸡丁', '经典川菜，香辣可口', 28.00, '', 50, 120, 1),
(2, '糖醋里脊', '酸甜可口，外酥里嫩', 32.00, '', 50, 95, 1),
(2, '红烧肉', '肥而不腻，入口即化', 38.00, '', 30, 85, 1),
(2, '清蒸鲈鱼', '新鲜鲈鱼，清蒸保鲜', 58.00, '', 20, 45, 1),
(3, '凉拌黄瓜', '清爽解腻', 12.00, '', 999, 150, 1),
(3, '皮蛋豆腐', '经典凉菜', 15.00, '', 999, 88, 1),
(4, '番茄蛋汤', '酸甜开胃', 15.00, '', 999, 200, 1),
(4, '紫菜蛋花汤', '营养美味', 12.00, '', 999, 180, 1),
(5, '提拉米苏', '意式经典甜点', 28.00, '', 30, 65, 1),
(5, '芒果班戟', '新鲜芒果制作', 22.00, '', 40, 78, 1),
(6, '奶茶', '手工现调奶茶', 15.00, '', 999, 300, 1),
(6, '鲜榨果汁', '当季新鲜水果', 18.00, '', 999, 250, 1);

-- 菜品可见性 (默认所有菜品在两端都可见)
INSERT INTO dish_visibility (dish_id, platform, is_visible)
SELECT id, 1, 1 FROM dishes;
INSERT INTO dish_visibility (dish_id, platform, is_visible)
SELECT id, 2, 1 FROM dishes;

-- 系统配置
INSERT INTO system_config (config_key, config_value, description) VALUES
('site_name', '女朋友点菜系统', '网站名称'),
('site_description', '专属于你的点菜系统', '网站描述'),
('installed', '1', '是否已安装'),
('install_time', NOW(), '安装时间');
