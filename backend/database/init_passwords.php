<?php
/**
 * 生成密码哈希脚本
 * 用于初始化测试账号密码
 */

echo "admin123: " . password_hash('admin123', PASSWORD_DEFAULT) . "\n";
echo "love123: " . password_hash('love123', PASSWORD_DEFAULT) . "\n";
echo "guest123: " . password_hash('guest123', PASSWORD_DEFAULT) . "\n";
