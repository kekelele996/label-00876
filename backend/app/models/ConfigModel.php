<?php
namespace app\models;

use app\core\Model;

/**
 * 系统配置模型
 */
class ConfigModel extends Model
{
    protected string $table = 'system_config';

    /**
     * 获取配置值
     */
    public function getValue(string $key): ?string
    {
        $config = $this->findBy(['config_key' => $key]);
        return $config ? $config['config_value'] : null;
    }

    /**
     * 设置配置值
     */
    public function setValue(string $key, string $value, string $description = ''): bool
    {
        $existing = $this->findBy(['config_key' => $key]);
        
        if ($existing) {
            return $this->update($existing['id'], ['config_value' => $value]);
        } else {
            $this->create([
                'config_key' => $key,
                'config_value' => $value,
                'description' => $description
            ]);
            return true;
        }
    }

    /**
     * 检查是否已安装
     */
    public function isInstalled(): bool
    {
        try {
            $value = $this->getValue('installed');
            return $value === '1';
        } catch (\Exception $e) {
            return false;
        }
    }
}
