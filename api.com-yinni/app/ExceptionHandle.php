<?php

namespace app;

use app\exception\ApiValidateException;
use app\exception\AuthErrorException;
use app\exception\NoticeErrorException;
use app\exception\RunErrorException;
use app\exception\SupplierErrorException;
use Exception;
use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\db\exception\PDOException;
use think\exception\Handle;
use think\exception\HttpException;
use think\exception\HttpResponseException;
use think\exception\ValidateException;
use think\Response;
use Throwable;

/**
 * 应用异常处理类
 */
class ExceptionHandle extends Handle
{
    /**
     * 不需要记录信息（日志）的异常类列表
     * @var array
     */
    protected $ignoreReport = [
        HttpException::class,
        HttpResponseException::class,
        ModelNotFoundException::class,
        DataNotFoundException::class,
        ValidateException::class,
    ];

    /**
     * 记录异常信息（包括日志或者其它方式记录）
     *
     * @access public
     * @param Throwable $exception
     * @return void
     */
    public function report(Throwable $exception): void
    {
        // 使用内置的方式记录异常日志
//        parent::report($exception);


        if (!$this->isIgnoreReport($exception)) {
            // 收集异常数据
            if (true) {
                $data = [
                    'file'    => $exception->getFile(),
                    'line'    => $exception->getLine(),
                    'message' => $this->getMessage($exception),
                    'code'    => $this->getCode($exception),
                ];
                $log = "[{$data['code']}]{$data['message']}[{$data['file']}:{$data['line']}]";
            } else {
                $data = [
                    'code'    => $this->getCode($exception),
                    'message' => $this->getMessage($exception),
                ];
                $log = "[{$data['code']}]{$data['message']}";
            }

            if (true) {
                $log .= PHP_EOL . $exception->getTraceAsString();
            }

            try {
                $this->app->log->record($log, 'error');
            } catch (Exception $e) {
            }
        }
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @access public
     * @param \think\Request $request
     * @param Throwable $e
     * @return Response
     */
    public function render($request, Throwable $e): Response
    {
        // 设置响应编码为UTF-8
        header('Content-Type: application/json; charset=utf-8');

        if (
            strpos($e->getMessage(), 'controller not exists') !== false ||
            strpos($e->getMessage(), 'method not exists') !== false
        ) {
            return json(makeErrorData([], "Please verify your request path and retry"));
        }

        if ($e instanceof SupplierErrorException) {
            return json(makeErrorData([], "The network is currently busy!!"));
        }
        $request->rootDomain();
//        数据异常错误
        $applicationName = app('http')->getName();
        if ($applicationName === 'api') {
            $controller = $request->controller();
            if (in_array($controller, [
                'Order',
                'Daifu'
            ])) {
                if ($e instanceof PDOException) {
                    return json(makeErrorData([], "The network is currently busy!"));
                }
            }
        }
//        return json(makeErrorData([
//            $applicationName,
//            $request->rootDomain(),
//            $request->controller(),
//            $request->domain(),
//            $request->panDomain(),
//            $e->getMessage(),
//            $e->getFile(),
//            $e->getLine(),
//            $e->getCode(),
//            $e->getPrevious(),
//            $e->getTraceAsString(),
//        ]));
        // 添加自定义异常处理机制
        // 参数验证错误
        if ($e instanceof ApiValidateException) {
            return json(makeErrorData([], $e->getMessage()));
        }
        if ($e instanceof RunErrorException) {
            return json(makeErrorData([], $e->getMessage()));
        }
        if ($e instanceof AuthErrorException) {
            return json(makeErrorData([], $e->getMessage(), 50008));
        }
        if ($e instanceof ValidateException) {
            return json(makeErrorData([], $e->getMessage()));
        }


        if ($e instanceof NoticeErrorException) {
            return response($e->getMessage());
        }

        // 处理IP验证失败的情况
        if (strpos($e->getMessage(), 'IP not allowed') !== false) {
            return response('fail');
        }

        // 其他错误交给系统处理
        return parent::render($request, $e);
    }
}
