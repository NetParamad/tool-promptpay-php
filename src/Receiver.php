<?php

declare(strict_types=1);

namespace NetParamad\PromptPay;

final class Receiver
{
    public function __construct(
        public readonly ?string $mobile = null,
        public readonly ?string $nationalId = null,
        public readonly ?string $ewalletId = null,
        public readonly ?string $billerId = null,
    ) {
    }
}
