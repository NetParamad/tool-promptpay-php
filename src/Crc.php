<?php

declare(strict_types=1);

namespace NetParamad\PromptPay;

/** CRC-16/CCITT-FALSE — the variant EMVCo QR uses. */
final class Crc
{
    private const CRC_TAG = '6304';

    private function __construct()
    {
    }

    /** Compute the four-character uppercase hex CRC of a payload. */
    public static function crc16(string $input): string
    {
        $crc = 0xFFFF;
        $length = strlen($input);

        for ($i = 0; $i < $length; $i++) {
            $crc ^= ord($input[$i]) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) !== 0
                    ? (($crc << 1) ^ 0x1021) & 0xFFFF
                    : ($crc << 1) & 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /** True when the payload ends with a valid `63 04` CRC tag. */
    public static function verify(string $payload): bool
    {
        if (strlen($payload) < 8) {
            return false;
        }
        if (substr($payload, -8, 4) !== self::CRC_TAG) {
            return false;
        }

        $provided = strtoupper(substr($payload, -4));

        return self::crc16(substr($payload, 0, -4)) === $provided;
    }

    /**
     * Strip a trailing `63 04` CRC tag by structure, never by raw regex:
     * a tag value ending in `6304XXXX` is data, not a CRC tag.
     */
    private static function stripTrailingCrc(string $payload): string
    {
        try {
            $tags = Tlv::parse($payload);
            $last = $tags !== [] ? $tags[count($tags) - 1] : null;
            if ($last !== null && $last->id === '63' && $last->length === 4) {
                return substr($payload, 0, strlen($payload) - (4 + $last->length));
            }
        } catch (TlvException) {
            // Not a well-formed TLV payload — leave it untouched.
        }

        return $payload;
    }

    /** Append (or replace) the `63 04` CRC tag. */
    public static function withCrc(string $payload): string
    {
        $body = self::stripTrailingCrc($payload);

        return $body . self::CRC_TAG . self::crc16($body . self::CRC_TAG);
    }
}
