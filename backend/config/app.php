<?php
/**
 * 应用配置
 */
return [
    'debug' => true,
    'app_name' => '女朋友点菜系统',
    'jwt_secret' => getenv('JWT_SECRET') ?: 'CHANGE_ME_BEFORE_PRODUCTION',
    'jwt_expire' => 86400 * 7, // 7天
    'upload_path' => PUBLIC_PATH . '/uploads',
    'upload_url' => '/uploads',
];
