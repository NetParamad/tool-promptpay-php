<?php

declare(strict_types=1);

namespace NetParamad\PromptPay;

use InvalidArgumentException;

/** Thrown when a TLV structure cannot be parsed or encoded. */
final class TlvException extends InvalidArgumentException
{
}
