<?php
namespace app\exceptions;

/**
 * API异常类
 */
class ApiException extends \Exception
{
    private int $httpCode;

    public function __construct(string $message, int $code = 400, int $httpCode = 200)
    {
        parent::__construct($message, $code);
        $this->httpCode = $httpCode;
    }

    public function getHttpCode(): int
    {
        return $this->httpCode;
    }
}
