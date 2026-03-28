# 女朋友点菜系统

一个温馨甜蜜的点菜系统，专为女朋友打造，同时支持访客模式。

## How to Run

### 使用 Docker 运行（推荐）

```bash
# 1. 克隆项目后，进入项目根目录
cd label-00876

# 2. 构建并启动所有服务
docker-compose up -d --build

# 3. 等待服务启动完成后，访问安装页面进行初始化配置
# 安装页面: http://localhost:8081/install
```

### 手动运行

#### 数据库
```bash
# 创建数据库并导入初始数据
mysql -u root -p < backend/database/schema.sql
```

#### 后端
```bash
cd backend
# 配置 config/database.php 中的数据库连接信息
# 使用 PHP 内置服务器运行
php -S 0.0.0.0:8080 -t public
```

#### 前端管理后台
```bash
cd frontend-admin
npm install
npm run dev
# 访问 http://localhost:5173
```

#### 前端女朋友端
```bash
cd frontend-girlfriend
npm install
npm run dev
# 访问 http://localhost:5174
```

#### 前端访客端
```bash
cd frontend-guest
npm install
npm run dev
# 访问 http://localhost:5175
```

## Services

| 服务 | 端口 | 描述 |
|------|------|------|
| 管理后台 | 8081 | 后台管理系统 |
| 女朋友端 | 8082 | 女朋友专属点菜页面 |
| 访客端 | 8083 | 访客点菜页面 |
| PHP后端 | 8080 | API服务 |
| MySQL | 3307 | 数据库服务 |

## 测试账号

### 管理员账号
- 用户名: admin
- 密码: admin123

### 女朋友账号
- 用户名: girlfriend
- 密码: love123

### 访客账号
- 用户名: guest
- 密码: guest123

## 题目内容

帮我完成一个女朋友点菜的页面系统，要求有前端后台管理，使用mysql数据库，及时交互，页面美观大方，使用php语言，前端女朋友使用要可以点菜，对想吃的可以预约添加，点菜系统有购物车功能，吃完后要有评价打分，使用仿真支付功能，使用亲亲支付，后台要对菜品、分类可以编辑，对评价要有回复功能，对用户要有管理功能，还要有访客页面，对他们使用另一套页面支付，后端要可以对两个前台页面单独操作，菜品控制对两个页面单独展示，使用install页面安装配置

---

## 系统功能

### 女朋友端
- 🍽️ 浏览菜品（按分类筛选）
- 🛒 购物车功能
- 📅 预约想吃的菜品
- 💕 亲亲支付（特殊支付方式）
- ⭐ 评价打分系统

### 访客端
- 🍽️ 浏览菜品（独立可见性控制）
- 🛒 购物车功能
- 💰 普通支付方式
- ⭐ 评价打分系统

### 管理后台
- 📊 数据仪表盘
- 🍜 菜品管理（支持双端独立显示控制）
- 📁 分类管理
- 👥 用户管理
- 📝 订单管理
- 💬 评价管理（支持回复）
- 📅 预约管理
- 📋 操作日志

## 技术栈

- **前端**: Vue 3 + Vite + Element Plus + Pinia + Axios
- **后端**: PHP 8.0 + 自定义MVC框架
- **数据库**: MySQL 8.0
- **容器化**: Docker + Docker Compose
