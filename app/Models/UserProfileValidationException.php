<?php
declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;
use Throwable;

class UserProfileValidationException extends InvalidArgumentException {
    public function __construct(private array $fieldErrors, ?Throwable $previous = null) {
        parent::__construct((string) reset($fieldErrors), 0, $previous);
    }

    public function errors(): array {
        return $this->fieldErrors;
    }
}
