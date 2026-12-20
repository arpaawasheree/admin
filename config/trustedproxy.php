<?php

$proxies = array_filter(array_map(
    'trim',
    explode(',', (string) env('TRUSTED_PROXIES', ''))
));
$isIpOrCidr = static function (string $proxy): bool {
    if (filter_var($proxy, FILTER_VALIDATE_IP)) {
        return true;
    }

    $parts = explode('/', $proxy);
    if (count($parts) !== 2 || ! filter_var($parts[0], FILTER_VALIDATE_IP) || ! ctype_digit($parts[1])) {
        return false;
    }

    $maxPrefix = str_contains($parts[0], ':') ? 128 : 32;

    return (int) $parts[1] >= 0 && (int) $parts[1] <= $maxPrefix;
};

return [
    'proxies' => array_values(array_filter($proxies, $isIpOrCidr)),
];
