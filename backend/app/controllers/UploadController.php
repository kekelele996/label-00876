<?php
namespace app\controllers;

use app\core\Controller;
use app\exceptions\ApiException;

/**
 * 上传控制器
 */
class UploadController extends Controller
{
    private array $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    private int $maxSize = 5 * 1024 * 1024; // 5MB
    
    // MIME 类型到扩展名的安全映射
    private array $mimeToExt = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];

    /**
     * 上传图片
     */
    public function image(): array
    {
        // 检查是否有文件上传
        if (empty($_FILES)) {
            throw new ApiException('没有接收到上传文件，请检查请求');
        }
        
        if (!isset($_FILES['file'])) {
            throw new ApiException('请选择要上传的文件');
        }
        
        $file = $_FILES['file'];
        
        // 检查上传错误
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors = [
                UPLOAD_ERR_INI_SIZE => '文件超过了PHP配置的最大上传大小',
                UPLOAD_ERR_FORM_SIZE => '文件超过了表单指定的最大大小',
                UPLOAD_ERR_PARTIAL => '文件只被部分上传',
                UPLOAD_ERR_NO_FILE => '没有文件被上传',
                UPLOAD_ERR_NO_TMP_DIR => '服务器缺少临时文件夹',
                UPLOAD_ERR_CANT_WRITE => '文件写入失败',
                UPLOAD_ERR_EXTENSION => '文件上传被扩展阻止'
            ];
            $errorMsg = $errors[$file['error']] ?? '未知上传错误';
            throw new ApiException($errorMsg);
        }
        
        // 检查文件类型
        $mimeType = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        } else {
            $mimeType = $file['type'] ?? '';
        }
        
        if (!in_array($mimeType, $this->allowedTypes)) {
            throw new ApiException('不支持的文件类型: ' . $mimeType);
        }
        
        // 检查文件大小
        if ($file['size'] > $this->maxSize) {
            throw new ApiException('文件大小不能超过5MB');
        }
        
        // 根据检测到的 MIME 类型获取安全的扩展名（忽略用户提供的文件扩展名，防止 RCE）
        $ext = $this->mimeToExt[$mimeType] ?? null;
        if (!$ext) {
            throw new ApiException('不支持的文件类型');
        }
        $filename = date('Ymd') . '_' . uniqid() . '.' . $ext;
        
        // 创建目录
        $uploadDir = PUBLIC_PATH . '/uploads/' . date('Y/m');
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                throw new ApiException('创建上传目录失败，请检查目录权限');
            }
        }
        
        $filepath = $uploadDir . '/' . $filename;
        
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            throw new ApiException('上传失败，无法移动文件到目标目录');
        }
        
        // 设置文件权限
        chmod($filepath, 0644);
        
        $url = '/uploads/' . date('Y/m') . '/' . $filename;
        
        // 记录日志（仅在用户已登录时）
        if ($this->user) {
            $this->log('上传文件', '文件管理', "上传文件: {$filename}");
        }
        
        return $this->success([
            'url' => $url,
            'filename' => $filename
        ], '上传成功');
    }
}
