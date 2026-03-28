<?php
namespace app\utils;

/**
 * JWT工具类
 */
class JWT
{
    private static string $secret;
    private static int $expire;

    /**
     * 初始化配置
     */
    private static function init(): void
    {
        if (!isset(self::$secret)) {
            $config = require CONFIG_PATH . '/app.php';
            
            // 优先读取安装时动态生成的 jwt_secret
            $installedConfigFile = CONFIG_PATH . '/app.installed.php';
            if (file_exists($installedConfigFile)) {
                $installedConfig = require $installedConfigFile;
                if (!empty($installedConfig['jwt_secret'])) {
                    self::$secret = $installedConfig['jwt_secret'];
                } else {
                    self::$secret = $config['jwt_secret'];
                }
            } else {
                self::$secret = $config['jwt_secret'];
            }
            
            self::$expire = $config['jwt_expire'];
        }
    }

    /**
     * 生成Token
     */
    public static function generate(array $payload): string
    {
        self::init();
        
        $header = [
            'typ' => 'JWT',
            'alg' => 'HS256'
        ];
        
        $payload['iat'] = time();
        $payload['exp'] = time() + self::$expire;
        
        $headerEncoded = self::base64UrlEncode(json_encode($header));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));
        
        $signature = hash_hmac('sha256', "{$headerEncoded}.{$payloadEncoded}", self::$secret, true);
        $signatureEncoded = self::base64UrlEncode($signature);
        
        return "{$headerEncoded}.{$payloadEncoded}.{$signatureEncoded}";
    }

    /**
     * 验证Token
     */
    public static function verify(string $token): ?array
    {
        self::init();
        
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        
        list($headerEncoded, $payloadEncoded, $signatureEncoded) = $parts;
        
        $signature = self::base64UrlDecode($signatureEncoded);
        $expectedSignature = hash_hmac('sha256', "{$headerEncoded}.{$payloadEncoded}", self::$secret, true);
        
        if (!hash_equals($signature, $expectedSignature)) {
            return null;
        }
        
        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);
        
        if (!$payload || !isset($payload['exp']) || $payload['exp'] < time()) {
            return null;
        }
        
        return $payload;
    }

    /**
     * Base64 URL编码
     */
    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL解码
     */
    private static function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
