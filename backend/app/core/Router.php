<?php
namespace app\core;

use app\exceptions\ApiException;

/**
 * 路由类
 */
class Router
{
    private array $routes = [];
    private array $middlewares = [];
    private string $prefix = '';

    /**
     * 添加路由组
     */
    public function group(array $options, callable $callback): void
    {
        $previousPrefix = $this->prefix;
        $previousMiddlewares = $this->middlewares;

        if (isset($options['prefix'])) {
            $this->prefix .= $options['prefix'];
        }

        if (isset($options['middleware'])) {
            $middlewares = is_array($options['middleware']) ? $options['middleware'] : [$options['middleware']];
            $this->middlewares = array_merge($this->middlewares, $middlewares);
        }

        $callback($this);

        $this->prefix = $previousPrefix;
        $this->middlewares = $previousMiddlewares;
    }

    /**
     * GET路由
     */
    public function get(string $path, string $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    /**
     * POST路由
     */
    public function post(string $path, string $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    /**
     * PUT路由
     */
    public function put(string $path, string $handler): void
    {
        $this->addRoute('PUT', $path, $handler);
    }

    /**
     * DELETE路由
     */
    public function delete(string $path, string $handler): void
    {
        $this->addRoute('DELETE', $path, $handler);
    }

    /**
     * 添加路由
     */
    private function addRoute(string $method, string $path, string $handler): void
    {
        $fullPath = $this->prefix . $path;
        $this->routes[$method][$fullPath] = [
            'handler' => $handler,
            'middlewares' => $this->middlewares
        ];
    }

    /**
     * 分发请求
     */
    public function dispatch(string $method, string $uri): array
    {
        $routes = $this->routes[$method] ?? [];
        
        foreach ($routes as $path => $route) {
            $pattern = $this->pathToPattern($path);
            if (preg_match($pattern, $uri, $matches)) {
                // 提取路由参数
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                
                // 执行中间件
                foreach ($route['middlewares'] as $middleware) {
                    $middlewareClass = "app\\middleware\\{$middleware}";
                    if (class_exists($middlewareClass)) {
                        $middlewareInstance = new $middlewareClass();
                        $middlewareInstance->handle();
                    }
                }
                
                // 解析处理器
                list($controllerName, $action) = explode('@', $route['handler']);
                $controllerClass = "app\\controllers\\{$controllerName}";
                
                if (!class_exists($controllerClass)) {
                    throw new ApiException('控制器不存在', 404, 404);
                }
                
                $controller = new $controllerClass();
                
                if (!method_exists($controller, $action)) {
                    throw new ApiException('方法不存在', 404, 404);
                }
                
                return $controller->$action($params);
            }
        }
        
        throw new ApiException('接口不存在', 404, 404);
    }

    /**
     * 路径转正则
     */
    private function pathToPattern(string $path): string
    {
        $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }
}
