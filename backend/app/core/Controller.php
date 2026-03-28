<?php
namespace app\core;

use app\services\LogService;

/**
 * 控制器基类
 */
abstract class Controller
{
    protected ?array $user = null;

    public function __construct()
    {
        // 从全局变量获取当前用户
        global $currentUser;
        $this->user = $currentUser ?? null;
    }

    /**
     * 成功响应
     */
    protected function success($data = null, string $message = '操作成功'): array
    {
        return [
            'code' => 0,
            'message' => $message,
            'data' => $data
        ];
    }

    /**
     * 失败响应
     */
    protected function error(string $message = '操作失败', int $code = 400): array
    {
        return [
            'code' => $code,
            'message' => $message,
            'data' => null
        ];
    }

    /**
     * 获取请求参数
     */
    protected function input(string $key = null, $default = null)
    {
        if ($key === null) {
            return $_REQUEST;
        }
        return $_REQUEST[$key] ?? $default;
    }

    /**
     * 获取分页参数
     */
    protected function getPagination(): array
    {
        $page = max(1, (int)$this->input('page', 1));
        $pageSize = min(100, max(1, (int)$this->input('pageSize', 10)));
        $offset = ($page - 1) * $pageSize;
        
        return [
            'page' => $page,
            'pageSize' => $pageSize,
            'offset' => $offset
        ];
    }

    /**
     * 记录操作日志
     */
    protected function log(string $action, string $module, string $detail = ''): void
    {
        $logService = new LogService();
        $logService->addLog(
            $this->user['id'] ?? null,
            $this->user['username'] ?? '',
            $action,
            $module,
            $detail,
            $this->getClientIp()
        );
    }

    /**
     * 获取客户端IP
     */
    protected function getClientIp(): string
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        }
        return $_SERVER['REMOTE_ADDR'] ?? '';
    }

    /**
     * 验证必填字段
     */
    protected function validate(array $rules): array
    {
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            $value = $this->input($field);
            $ruleList = explode('|', $rule);
            
            foreach ($ruleList as $r) {
                if ($r === 'required' && ($value === null || $value === '')) {
                    $errors[$field] = "{$field} 不能为空";
                    break;
                }
                if (strpos($r, 'min:') === 0) {
                    $min = (int)substr($r, 4);
                    if (strlen($value) < $min) {
                        $errors[$field] = "{$field} 长度不能小于 {$min}";
                        break;
                    }
                }
                if (strpos($r, 'max:') === 0) {
                    $max = (int)substr($r, 4);
                    if (strlen($value) > $max) {
                        $errors[$field] = "{$field} 长度不能大于 {$max}";
                        break;
                    }
                }
                if ($r === 'numeric' && !is_numeric($value)) {
                    $errors[$field] = "{$field} 必须是数字";
                    break;
                }
                if ($r === 'integer' && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $errors[$field] = "{$field} 必须是整数";
                    break;
                }
            }
        }
        
        return $errors;
    }

    /**
     * 获取平台标识
     */
    protected function getPlatform(): int
    {
        $platform = $_SERVER['HTTP_X_PLATFORM'] ?? 'guest';
        return $platform === 'girlfriend' ? 1 : 2;
    }
}
