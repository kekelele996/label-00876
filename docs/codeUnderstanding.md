# 认证授权链路分析

## 1. 整体链路概述

用户请求从进入系统到最终到达控制器方法的完整流程如下：

1. 前端发送HTTP请求到后端入口文件 `/backend/public/index.php`
2. 入口文件处理流程：
   - 定义常量和自动加载器
   - 处理CORS跨域请求
   - 解析请求URI（使用`parse_url`和`rtrim`处理）
   - 处理JSON请求体并合并到`$_REQUEST`
   - 实例化Router类并加载路由定义文件`routes/api.php`
   - 调用`dispatch`方法分发请求
3. Router.dispatch() 方法：
   - 根据HTTP方法筛选路由
   - 遍历注册的路由，使用正则表达式匹配当前请求的路径和方法
   - 提取路径参数（如{id}）
   - 执行该路由对应的中间件（AuthMiddleware等）
   - 解析控制器和方法名，实例化控制器并调用对应方法
4. AuthMiddleware.handle() 方法：
   - 获取JWT Token（尝试多种方式读取Authorization header）
   - 验证Token有效性和完整性
   - 从Token中提取user_id
   - 通过UserModel从数据库查询用户信息
   - 设置全局变量$currentUser供后续使用
5. 控制器方法接收路径参数和全局$currentUser，执行业务逻辑

**AdminMiddleware 补充分析：**
- AdminMiddleware通过调用AuthMiddleware的handle方法实现了认证和授权的两级验证
- 依赖全局变量$currentUser检查用户类型是否为管理员（user_type == 3）
- 这种依赖AuthMiddleware的设计减少了代码重复，但增加了隐式依赖关系

---

## 2. 详细分析

### 2.1 Router 请求匹配机制

**路由注册方式：**
Router类支持路由组定义和中间件继承机制：
1. 支持get/post/put/delete等HTTP方法的路由注册
2. 支持group方法定义路由组，路由组可以有前缀和中间件
3. 路由组中的路由会继承组的前缀和中间件

**路由存储结构：**
```php
$routes[$method][$fullPath] = [
    'handler' => $handler,
    'middlewares' => $inheritedMiddlewares + $routeMiddlewares
];
```

**路由匹配过程：**
1. dispatch方法首先根据HTTP方法筛选路由
2. 调用pathToPattern方法将路由路径（如"/users/{id}"）转换为正则表达式（如"#^/users/(?P<id>[^/]+)$#"）
3. 使用preg_match匹配请求URI，提取命名捕获组作为路径参数
4. 路径参数通过array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY)提取，只保留字符串键名的匹配结果

**路径参数传递：**
- 提取的路径参数作为数组传递给控制器方法
- 控制器方法需要接收一个数组参数来获取这些参数

**中间件执行机制：**
- 路由匹配成功后，按顺序执行该路由对应的所有中间件
- 中间件通过实例化并调用handle方法执行
- 如果中间件抛出异常，请求会被终止并返回错误响应

### 2.2 AuthMiddleware 校验步骤

AuthMiddleware的handle方法执行以下校验步骤：
1. 调用getToken()方法获取JWT Token
2. 检查Token是否存在，不存在则抛出401异常
3. 使用JWT::verify()方法验证Token的签名和有效期
4. 检查Payload中是否包含user_id
5. 使用UserModel::find()查询用户信息
6. 检查用户是否存在
7. 检查用户状态是否为启用（status == 1）
8. 设置全局变量$currentUser为用户信息

**全局变量$currentUser的风险：**
- **作用域污染**：全局变量在整个脚本生命周期内都可访问，容易被意外修改
- **并发安全**：在PHP-FPM等多进程环境下，每个请求是独立进程，所以不会有并发问题，但在CLI模式下可能有问题
- **可测试性差**：依赖全局变量的代码难以进行单元测试
- **隐式依赖**：控制器和其他代码依赖$currentUser但没有明确声明，降低代码可读性

### 2.3 Token 获取逻辑分析

**设计原因：**
- 不同服务器环境下，Authorization header的存储位置可能不同：
  - 标准环境：$_SERVER['HTTP_AUTHORIZATION']
  - Apache环境：$_SERVER['REDIRECT_HTTP_AUTHORIZATION']
  - CGI/FastCGI环境：可能需要通过getallheaders()获取
  - 某些特殊配置：$_SERVER['Authorization']（首字母大写）
- 最后尝试从$_GET['token']获取，支持通过URL参数传递Token的场景

**安全隐患：**
- **多源获取增加攻击面**：攻击者可能利用某些环境的特性伪造Token
- **URL参数传递不安全**：Token出现在URL中会被服务器日志记录，增加泄露风险
- **缺乏优先级控制**：如果多个源都有Token，只有第一个被使用，可能导致预期外的行为

### 2.4 PHP 8.x 类型安全评估

| 分析维度 | 当前实现方式 | 潜在问题 | 风险等级 |
|---------|-------------|---------|---------|
| 方法参数类型 | 部分方法使用了类型声明（如string, array, int） | Router的group方法的$options参数没有类型声明，可能接收任意类型 | P2 |
| 返回值类型 | 大部分方法有返回值类型声明 | 部分方法返回值类型可以更精确，如Model::find()返回?array，无法保证数组元素的类型 | P2 |
| 空值处理 | 使用了?string和?array等nullable类型 | 数组元素的类型没有约束，如$currentUser是数组但内部元素类型不确定，可能导致类型错误 | P1 |
| 联合类型 | 未使用联合类型 | 某些变量可能接受多种类型但没有声明，如$options['middleware']可以是字符串或数组，但代码中只处理了数组情况 | P2 |
| 类型强制转换 | 依赖PHP的自动类型转换 | 缺乏显式类型检查，如从数据库查询结果直接使用，可能导致类型错误（如字符串与整数比较） | P1 |
| 属性类型 | 类属性使用了类型声明 | 部分属性类型可以更精确，如Router::$routes可以声明为更具体的数组结构 | P3 |
| 数据库类型映射 | 使用PDO查询直接返回数组，无类型映射 | 数据库字段类型与PHP类型不匹配，如整型字段返回字符串，可能导致类型错误 | P1 |
| 异常处理类型 | 自定义ApiException有明确的类型声明 | 异常处理依赖字符串匹配，缺乏类型安全的异常分类 | P2 |

---

## 3. 整体设计合理性总结

该认证链路设计基本满足功能需求，实现了路由分发、JWT认证和权限控制。优点包括：路由系统灵活支持路径参数、中间件机制实现了横切关注点分离、JWT工具类封装了完整的Token生成和验证逻辑。但在类型安全、全局变量使用和Token获取方式上存在改进空间。整体设计在中小型项目中可行，但在大型高并发场景下需要优化类型约束和全局状态管理。