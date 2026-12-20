<?php

declare(strict_types=1);

namespace NetParamad\PromptPay;

/**
 * EMVCo TLV helpers.
 *
 * TLV lengths count bytes. Valid Thai QR payloads are ASCII, where bytes and
 * characters are the same thing.
 */
final class Tlv
{
    private function __construct()
    {
    }

    /**
     * Split an EMVCo payload into its top-level tags.
     *
     * @return list<TlvTag>
     *
     * @throws TlvException when the structure is malformed
     */
    public static function parse(string $input): array
    {
        $tags = [];
        $cursor = 0;
        $inputLength = strlen($input);

        while ($cursor < $inputLength) {
            if ($inputLength - $cursor < 4) {
                throw new TlvException("Incomplete tag header at position {$cursor}");
            }

            $id = substr($input, $cursor, 2);
            if (preg_match('/^\d{2}$/D', $id) !== 1) {
                throw new TlvException("Invalid tag id \"{$id}\" at position {$cursor}");
            }

            $lengthText = substr($input, $cursor + 2, 2);
            if (preg_match('/^\d{2}$/D', $lengthText) !== 1) {
                throw new TlvException("Invalid length for tag \"{$id}\" at position {$cursor}");
            }
            $length = (int) $lengthText;

            $start = $cursor + 4;
            $end = $start + $length;
            if ($end > $inputLength) {
                $remaining = $inputLength - $start;
                throw new TlvException(
                    "Tag \"{$id}\" declares {$length} chars but only {$remaining} remain",
                );
            }

            $tags[] = new TlvTag($id, $length, substr($input, $start, $length));
            $cursor = $end;
        }

        return $tags;
    }

    /** Encode one tag: id + 2-digit length + value. */
    public static function encodeTag(string $id, string $value): string
    {
        if (preg_match('/^\d{2}$/D', $id) !== 1) {
            throw new TlvException("Tag id must be two digits, got \"{$id}\"");
        }
        if (strlen($value) > 99) {
            throw new TlvException("Value for tag \"{$id}\" is longer than 99 chars");
        }

        return $id . str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT) . $value;
    }

    /**
     * Encode a list of [id, value] pairs in order.
     *
     * @param list<array{0: string, 1: string}> $tags
     */
    public static function encode(array $tags): string
    {
        $payload = '';

        foreach ($tags as $pair) {
            if (
                !is_array($pair)
                || !isset($pair[0], $pair[1])
                || !is_string($pair[0])
                || !is_string($pair[1])
            ) {
                throw new TlvException('Each TLV tag must be an [id, value] pair of strings');
            }

            $payload .= self::encodeTag($pair[0], $pair[1]);
        }

        return $payload;
    }

    /**
     * Turn a tag list into an id => value lookup.
     *
     * When a tag id appears more than once, the last occurrence wins — the
     * duplicate itself is reported by PromptPay::parse() validation.
     *
     * @param list<TlvTag> $tags
     *
     * @return array<string, string>
     */
    public static function toTagMap(array $tags): array
    {
        $map = [];
        foreach ($tags as $tag) {
            $map[$tag->id] = $tag->value;
        }

        return $map;
    }
}
