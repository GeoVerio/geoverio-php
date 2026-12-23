<?php
declare(strict_types=1);
use GeoVerio\Client;
require __DIR__ . '/../src/Client.php';

function check(bool $ok): void {
    if (!$ok) throw new LogicException('Unexpected result');
}
$urls = [];
$c = new Client('fixture', function ($url, $headers) use (&$urls) {
    check(in_array('Authorization: Bearer fixture', $headers, true));
    $urls[] = $url;
    return [200, '{"ok":true}'];
});
check($c->lookupIp('2001:db8::1', ['network','location'])['ok']);
$c->autocomplete('100 Main', 2, 'TX');
$c->salesTax('100 Main St #4');
$c->quickPaycheck(1250.25, ['state'=>'TX', 'frequency'=>'weekly']);
check($urls === [
    'https://ip.geoverio.com/v1/ip/2001%3Adb8%3A%3A1?fields=network%2Clocation',
    'https://autocomplete.geoverio.com/v1/autocomplete?q=100%20Main&limit=2&state=TX',
    'https://tax.geoverio.com/v1/tax?address=100%20Main%20St%20%234',
    'https://payroll.geoverio.com/v1/paycheck/quick?gross=1250.25&state=TX&frequency=weekly',
]);
foreach ([302,401,429,500,200] as $status) {
    try {
        (new Client('fixture', fn() => [$status, 'not JSON']))->lookupIp('8.8.8.8');
        throw new LogicException('Expected failure');
    } catch (RuntimeException $e) {
        check(!str_contains($e->getMessage(), 'fixture'));
        check($e->getCode() === ($status === 200 ? 0 : $status));
    }
}
foreach ([fn() => new Client("bad\nkey"), fn() => $c->lookupIp('bad'), fn() => $c->quickPaycheck(-1), fn() => $c->autocomplete('abc',21)] as $bad) {
    try { $bad(); throw new LogicException('Expected failure'); }
    catch (InvalidArgumentException) {}
}
echo "PHP SDK fixtures passed\n";
