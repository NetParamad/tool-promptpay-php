<?php

declare(strict_types=1);

namespace NetParamad\PromptPay;

final class ValidationResult
{
    /**
     * @param list<string> $errors
     */
    public function __construct(
        public readonly bool $valid,
        public readonly array $errors,
    ) {
    }
}
