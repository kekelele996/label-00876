# 女朋友点菜系统 - 项目设计文档

## 系统架构

```mermaid
flowchart TD
    subgraph Frontend["前端层"]
        GF[女朋友端<br/>Vue3 + Element Plus]
        Guest[访客端<br/>Vue3 + Element Plus]
        Admin[管理后台<br/>Vue3 + Element Plus]
    end
    
    subgraph Backend["后端层 - PHP"]
        Router[路由层]
        Controller[控制器层]
        Service[服务层]
        Model[模型层]
        Middleware[中间件]
    end
    
    subgraph Database["数据层"]
        MySQL[(MySQL 8.0)]
    end
    
    GF --> |HTTP/JSON| Router
    Guest --> |HTTP/JSON| Router
    Admin --> |HTTP/JSON| Router
    
    Router --> Middleware
    Middleware --> Controller
    Controller --> Service
    Service --> Model
    Model --> MySQL
```

## ER 图

```mermaid
erDiagram
    users ||--o{ orders : "下单"
    users ||--o{ cart_items : "购物车"
    users ||--o{ reviews : "评价"
    users ||--o{ reservations : "预约"
    
    categories ||--o{ dishes : "包含"
    
    dishes ||--o{ cart_items : "加入"
    dishes ||--o{ order_items : "购买"
    dishes ||--o{ reviews : "评价"
    dishes ||--o{ reservations : "预约"
    dishes ||--o{ dish_visibility : "可见性"
    
    orders ||--o{ order_items : "包含"
    
    reviews ||--o| review_replies : "回复"
    
    users {
        int id PK
        string username
        string password
        string nickname
        string avatar
        string phone
        int user_type "1女朋友2访客3管理员"
        int status
        datetime created_at
    }
    
    categories {
        int id PK
        string name
        string icon
        int sort_order
        int status
        datetime created_at
    }
    
    dishes {
        int id PK
        int category_id FK
        string name
        string description
        decimal price
        string image
        int stock
        int sales
        int status
        datetime created_at
    }
    
    dish_visibility {
        int id PK
        int dish_id FK
        int platform "1女朋友端2访客端"
        int is_visible
    }
    
    cart_items {
        int id PK
        int user_id FK
        int dish_id FK
        int quantity
        datetime created_at
    }
    
    orders {
        int id PK
        string order_no
        int user_id FK
        decimal total_amount
        int payment_type "1亲亲支付2普通支付"
        int payment_status
        int order_status
        string remark
        datetime paid_at
        datetime created_at
    }
    
    order_items {
        int id PK
        int order_id FK
        int dish_id FK
        string dish_name
        decimal dish_price
        int quantity
        decimal subtotal
    }
    
    reservations {
        int id PK
        int user_id FK
        int dish_id FK
        date reserve_date
        string remark
        int status
        datetime created_at
    }
    
    reviews {
        int id PK
        int user_id FK
        int dish_id FK
        int order_id FK
        int rating
        string content
        string images
        datetime created_at
    }
    
    review_replies {
        int id PK
        int review_id FK
        int admin_id FK
        string content
        datetime created_at
    }
    
    operation_logs {
        int id PK
        int user_id FK
        string action
        string module
        string detail
        string ip
        datetime created_at
    }
    
    system_config {
        int id PK
        string config_key
        string config_value
        string description
    }
```

## 接口清单

### 认证模块 (AuthController)
| 方法 | 路径 | 描述 |
|------|------|------|
| POST | /api/auth/login | 用户登录 |
| POST | /api/auth/register | 用户注册 |
| POST | /api/auth/logout | 退出登录 |
| GET | /api/auth/info | 获取用户信息 |

### 分类模块 (CategoryController)
| 方法 | 路径 | 描述 |
|------|------|------|
| GET | /api/categories | 获取分类列表 |
| POST | /api/admin/categories | 新增分类 |
| PUT | /api/admin/categories/{id} | 更新分类 |
| DELETE | /api/admin/categories/{id} | 删除分类 |

### 菜品模块 (DishController)
| 方法 | 路径 | 描述 |
|------|------|------|
| GET | /api/dishes | 获取菜品列表(前台) |
| GET | /api/admin/dishes | 获取菜品列表(后台) |
| POST | /api/admin/dishes | 新增菜品 |
| PUT | /api/admin/dishes/{id} | 更新菜品 |
| DELETE | /api/admin/dishes/{id} | 删除菜品 |
| PUT | /api/admin/dishes/{id}/visibility | 设置菜品可见性 |

### 购物车模块 (CartController)
| 方法 | 路径 | 描述 |
|------|------|------|
| GET | /api/cart | 获取购物车 |
| POST | /api/cart | 加入购物车 |
| PUT | /api/cart/{id} | 更新数量 |
| DELETE | /api/cart/{id} | 删除商品 |
| DELETE | /api/cart | 清空购物车 |

### 订单模块 (OrderController)
| 方法 | 路径 | 描述 |
|------|------|------|
| GET | /api/orders | 获取订单列表 |
| POST | /api/orders | 创建订单 |
| POST | /api/orders/{id}/pay | 支付订单 |
| GET | /api/admin/orders | 管理端订单列表 |
| PUT | /api/admin/orders/{id}/status | 更新订单状态 |

### 预约模块 (ReservationController)
| 方法 | 路径 | 描述 |
|------|------|------|
| GET | /api/reservations | 获取预约列表 |
| POST | /api/reservations | 新增预约 |
| DELETE | /api/reservations/{id} | 取消预约 |
| GET | /api/admin/reservations | 管理端预约列表 |

### 评价模块 (ReviewController)
| 方法 | 路径 | 描述 |
|------|------|------|
| GET | /api/reviews | 获取评价列表 |
| POST | /api/reviews | 新增评价 |
| GET | /api/admin/reviews | 管理端评价列表 |
| POST | /api/admin/reviews/{id}/reply | 回复评价 |

### 用户管理模块 (UserController)
| 方法 | 路径 | 描述 |
|------|------|------|
| GET | /api/admin/users | 获取用户列表 |
| PUT | /api/admin/users/{id} | 更新用户 |
| PUT | /api/admin/users/{id}/status | 更新用户状态 |

### 系统模块 (SystemController)
| 方法 | 路径 | 描述 |
|------|------|------|
| GET | /api/install/check | 检查安装状态 |
| POST | /api/install | 执行安装 |
| GET | /api/admin/logs | 获取操作日志 |
| GET | /api/admin/dashboard | 获取仪表盘数据 |

## UI/UX 规范

### 色彩系统
- **主色调**: #FF6B9D (粉色，温馨甜蜜感)
- **辅助色**: #FFB6C1 (浅粉)
- **强调色**: #FF4081 (深粉)
- **成功色**: #67C23A
- **警告色**: #E6A23C
- **危险色**: #F56C6C
- **信息色**: #909399
- **背景色**: #FFF5F8 (淡粉背景)
- **卡片背景**: #FFFFFF
- **文字主色**: #303133
- **文字次色**: #606266
- **边框色**: #FFCDD2

### 字体规范
- **主字体**: "PingFang SC", "Microsoft YaHei", sans-serif
- **标题字号**: 20px/18px/16px
- **正文字号**: 14px
- **辅助字号**: 12px

### 组件规范
- **卡片圆角**: 12px
- **按钮圆角**: 8px
- **输入框圆角**: 6px
- **卡片阴影**: 0 2px 12px rgba(255, 107, 157, 0.1)
- **间距系统**: 8px / 16px / 24px / 32px

### 交互规范
- 按钮 Hover 效果：颜色加深10%，transform: translateY(-2px)
- Loading 状态：使用 Element Plus 的 loading 指令
- 操作反馈：使用 ElMessage 组件
- 表单验证：实时验证 + 提交验证
