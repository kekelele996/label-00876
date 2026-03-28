<?php
/**
 * API 路由配置
 */

/** @var \app\core\Router $router */

// 安装相关
$router->get('/api/install/check', 'SystemController@checkInstall');
$router->post('/api/install', 'SystemController@install');

// 认证相关（无需登录）
$router->post('/api/auth/login', 'AuthController@login');
$router->post('/api/auth/register', 'AuthController@register');

// 公开接口
$router->get('/api/categories', 'CategoryController@list');
$router->get('/api/dishes', 'DishController@list');
$router->get('/api/dishes/{id}', 'DishController@detail');
$router->get('/api/dishes/{id}/reviews', 'ReviewController@dishReviews');

// 需要登录的接口
$router->group(['middleware' => 'AuthMiddleware'], function ($router) {
    // 认证
    $router->get('/api/auth/info', 'AuthController@info');
    $router->post('/api/auth/logout', 'AuthController@logout');
    $router->post('/api/auth/change-password', 'AuthController@changePassword');
    $router->put('/api/auth/profile', 'AuthController@updateProfile');
    
    // 购物车
    $router->get('/api/cart', 'CartController@list');
    $router->post('/api/cart', 'CartController@add');
    $router->put('/api/cart/{id}', 'CartController@update');
    $router->delete('/api/cart/{id}', 'CartController@delete');
    $router->delete('/api/cart', 'CartController@clear');
    $router->get('/api/cart/count', 'CartController@count');
    
    // 订单
    $router->get('/api/orders', 'OrderController@list');
    $router->get('/api/orders/{id}', 'OrderController@detail');
    $router->post('/api/orders', 'OrderController@create');
    $router->post('/api/orders/{id}/pay', 'OrderController@pay');
    $router->post('/api/orders/{id}/cancel', 'OrderController@cancel');
    
    // 预约
    $router->get('/api/reservations', 'ReservationController@list');
    $router->post('/api/reservations', 'ReservationController@create');
    $router->post('/api/reservations/{id}/cancel', 'ReservationController@cancel');
    
    // 评价
    $router->post('/api/reviews', 'ReviewController@create');
    $router->get('/api/reviews/my', 'ReviewController@myReviews');
    
    // 上传
    $router->post('/api/upload/image', 'UploadController@image');
});

// 管理后台接口
$router->group(['prefix' => '/api/admin', 'middleware' => 'AdminMiddleware'], function ($router) {
    // 仪表盘
    $router->get('/dashboard', 'SystemController@dashboard');
    
    // 分类管理
    $router->get('/categories', 'CategoryController@adminList');
    $router->get('/categories/all', 'CategoryController@all');
    $router->post('/categories', 'CategoryController@create');
    $router->put('/categories/{id}', 'CategoryController@update');
    $router->delete('/categories/{id}', 'CategoryController@delete');
    
    // 菜品管理
    $router->get('/dishes', 'DishController@adminList');
    $router->post('/dishes', 'DishController@create');
    $router->put('/dishes/{id}', 'DishController@update');
    $router->delete('/dishes/{id}', 'DishController@delete');
    $router->put('/dishes/{id}/visibility', 'DishController@setVisibility');
    
    // 订单管理
    $router->get('/orders', 'OrderController@adminList');
    $router->put('/orders/{id}/status', 'OrderController@updateStatus');
    
    // 预约管理
    $router->get('/reservations', 'ReservationController@adminList');
    $router->put('/reservations/{id}/status', 'ReservationController@updateStatus');
    
    // 评价管理
    $router->get('/reviews', 'ReviewController@adminList');
    $router->post('/reviews/{id}/reply', 'ReviewController@reply');
    
    // 用户管理
    $router->get('/users', 'UserController@adminList');
    $router->post('/users', 'UserController@create');
    $router->put('/users/{id}', 'UserController@update');
    $router->put('/users/{id}/status', 'UserController@updateStatus');
    $router->delete('/users/{id}', 'UserController@delete');
    
    // 操作日志
    $router->get('/logs', 'SystemController@logs');
});
