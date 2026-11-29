<?php
declare(strict_types=1);
namespace DevShelf;
final class ApiError extends \RuntimeException {
    public function __construct(public int $status, public string $errorCode, public array $details=[]) { parent::__construct($errorCode); }
}
