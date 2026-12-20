<?php

declare(strict_types=1);

namespace NetParamad\PromptPay;

/**
 * Decoded PromptPay QR payload.
 *
 * `amount` is a decimal string exactly as found in tag 54 (for example
 * "300.00") so no binary floating-point rounding is introduced.
 */
final class ParsedQr
{
    /**
     * @param list<string> $errors
     * @param list<TlvTag> $tags
     */
    public function __construct(
        public readonly string $raw,
        public readonly bool $valid,
        public readonly array $errors,
        public readonly string $type,
        public readonly bool $isDynamic,
        public readonly ?string $amount,
        public readonly ?string $currency,
        public readonly Receiver $receiver,
        public readonly ?string $ref1,
        public readonly ?string $ref2,
        public readonly ?string $merchantName,
        public readonly ?string $city,
        public readonly array $tags,
    ) {
    }

    /** Read a top-level tag value by id, e.g. get('29'). */
    public function get(string $id): ?string
    {
        return Tlv::toTagMap($this->tags)[$id] ?? null;
    }
}
