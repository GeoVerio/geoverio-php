# GeoVerio for PHP · 0.1.0

Use PHP 8.1+ with cURL and JSON. To install directly from GitHub once the tag is available, run the following from your Composer application.

```sh
composer config repositories.geoverio vcs https://github.com/GeoVerio/geoverio-php.git
composer require geoverio/geoverio-php:0.1.0
```

## Four operations

Set `GEOVERIO_API_KEY` in your server environment. Supply only sample data when testing. Each operation uses your API allowance.

```php
<?php
require 'vendor/autoload.php';

$client = new GeoVerio\Client(getenv('GEOVERIO_API_KEY') ?: '');
$ip = $client->lookupIp('8.8.8.8');
$matches = $client->autocomplete('100 Main St', 4, 'CA');
$tax = $client->salesTax('100 Main St, Chico, CA 95928');
$estimate = $client->quickPaycheck(2000, ['state' => 'TX', 'frequency' => 'biweekly']);
```

Methods return decoded associative arrays. Check for unavailable IP fields, confirm the customer's selected address, and verify `rate.status` equals `resolved` before using `rate.total_rate`. Quick paycheck calculations use defaults for omitted fields. Review the [API documentation](https://www.geoverio.com/docs) for assumptions.

Invalid inputs can raise `InvalidArgumentException`. HTTP and transport failures raise `RuntimeException` with the HTTP status as code when available. Handle code 429 by reducing request volume. Requests time out after 12 seconds with a four-second connection limit and no redirects or automatic retries. Never expose credentials, serialize the client, or log query URLs and request headers.

## Test

Run `php tests/client.php` for an offline fixture suite. The optional second constructor argument is a transport closure receiving the URL and header array. Return an array containing the HTTP status and raw response body. Only use a trusted transport because it receives the authorization header.

No open-source license has been assigned to this release.
