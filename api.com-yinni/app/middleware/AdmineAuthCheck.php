<?php
declare (strict_types = 1);

namespace app\middleware;

/**
 * 后台登录态验证
 */
class AdmineAuthCheck
{
    /**
     * 处理请求
     *
     * @param \think\Request $request
     * @param \Closure       $next
     * @return Response
     */
    public function handle($request, \Closure $next)
    {
        // 获取请求信息
        $path = $request->pathinfo();
        $url = $request->url(true);
        $requestUri = $request->server('REQUEST_URI');
        
        // 调试日志
        \think\facade\Log::write("中间件调试 - Path: {$path}", 'debug');
        \think\facade\Log::write("中间件调试 - URL: {$url}", 'debug');
        \think\facade\Log::write("中间件调试 - REQUEST_URI: {$requestUri}", 'debug');
        
        // 检查是否为登录接口或公开下载接口 - 使用更宽松的匹配
        $isLoginEndpoint = false;
        $isPublicDownload = false;
        
        // 检查各种可能的路径格式
        if (strpos($path, 'auth/login') !== false ||
            strpos($url, 'auth/login') !== false ||
            strpos($requestUri, 'auth/login') !== false ||
            strpos($path, 'admin/auth/login') !== false ||
            strpos($url, 'admin/auth/login') !== false ||
            strpos($requestUri, 'admin/auth/login') !== false) {
            $isLoginEndpoint = true;
        }
        
        // 检查是否为公开下载接口
        if (strpos($path, 'Down/publicDownload') !== false ||
            strpos($url, 'Down/publicDownload') !== false ||
            strpos($requestUri, 'Down/publicDownload') !== false ||
            strpos($path, 'admin/Down/publicDownload') !== false ||
            strpos($url, 'admin/Down/publicDownload') !== false ||
            strpos($requestUri, 'admin/Down/publicDownload') !== false ||
            strpos($path, 'Down/download') !== false ||
            strpos($url, 'Down/download') !== false ||
            strpos($requestUri, 'Down/download') !== false ||
            strpos($path, 'admin/Down/download') !== false ||
            strpos($url, 'admin/Down/download') !== false ||
            strpos($requestUri, 'admin/Down/download') !== false) {
            $isPublicDownload = true;
        }
        
        if ($isLoginEndpoint) {
            \think\facade\Log::write("登录接口被识别，跳过认证检查", 'debug');
            return $next($request);
        }
        
        if ($isPublicDownload) {
            \think\facade\Log::write("公开下载接口被识别，跳过认证检查", 'debug');
            return $next($request);
        }
        
        // 其他接口需要认证
        $signHeader = $request->header('Sign');
        $timestamp = $request->header('timestamp');
        if ($signHeader && $timestamp) {
            // 从环境变量读取密钥
            $secretKey = env('ADMIN_SIGN_KEY', 'dalaohu');
            $csign = md5($timestamp . $secretKey);
            if ($csign != $signHeader) {
                return json(['code' => 0, 'message' => '请使用有效的客户端登录#2']);
            }
        } else {
            return json(['code' => 0, 'message' => '请使用有效的客户端登录']);
        }

        $jwt = $request->header('Authorization');
        if (empty($jwt)) {
            return json(['code' => 0, 'message' => 'NOAUTH Authentication required.']);
        }
        
        // 处理Bearer前缀
        if (strpos($jwt, 'Bearer ') === 0) {
            $jwt = substr($jwt, 7);
        }

        // 验证JWT token
        try {
            $payload = \app\common\service\JwtAuth::parse($jwt);
            if (!$payload) {
                return json(['code' => 0, 'message' => 'NOAUTH Authentication required.']);
            }
        } catch (\Exception $e) {
            return json(['code' => 0, 'message' => 'NOAUTH Authentication required.']);
        }

        return $next($request);
    }
}
