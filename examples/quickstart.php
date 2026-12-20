<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use function NetParamad\PromptPay\generate;
use function NetParamad\PromptPay\parse;
use function NetParamad\PromptPay\validate;

$payload = generate([
    'id' => '0812345678',
    'amount' => 300,
]);

$qr = parse($payload);

echo 'Payload: ' . $payload . PHP_EOL;
echo 'Valid: ' . ($qr->valid ? 'yes' : 'no') . PHP_EOL;
echo 'Amount: ' . $qr->amount . ' THB' . PHP_EOL;

if (!validate($payload)->valid) {
    fwrite(STDERR, 'Unexpected invalid payload' . PHP_EOL);
    exit(1);
}
