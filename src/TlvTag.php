<?php

declare(strict_types=1);

namespace NetParamad\PromptPay;

final class TlvTag
{
    public function __construct(
        /** Two-digit tag id, e.g. "29". */
        public readonly string $id,
        /** Declared value length. */
        public readonly int $length,
        /** Raw value. */
        public readonly string $value,
    ) {
    }
}
