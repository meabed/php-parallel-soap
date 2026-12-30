---
name: php-parallel-soap
description: Call SOAP services from PHP one at a time or in parallel with meabed/php-parallel-soap. Use when a project requires that package or uses ParallelSoapClient, when many SOAP calls are slow because they run one after another, or when replacing SoapClient with a curl-based client.
---

# php-parallel-soap

`Meabed\ParallelSoap\ParallelSoapClient` extends the native `SoapClient` and sends requests over curl. In parallel mode it queues calls and runs them together.

## Install

```bash
composer require meabed/php-parallel-soap
```

It needs PHP 8.2 or later with `ext-soap` and `ext-curl`. Version 3 used the class `Soap\ParallelSoapClient`; replace that import.

## Create the client

```php
use Meabed\ParallelSoap\ParallelSoapClient;

$client = new ParallelSoapClient($wsdl, [
    'soap_version' => SOAP_1_1,
    // Optional: return the value inside <MethodResult> instead of the whole response object.
    'resFn' => fn ($method, $res) => $res->{$method . 'Result'} ?? $res,
]);
$client->setCurlOptions([CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 30]);
```

- Native `SoapClient` options work, such as `location`. Set timeouts, TLS and authentication with `setCurlOptions()`, because curl sends the request.
- Never turn off `CURLOPT_SSL_VERIFYPEER` for a real service. Set `CURLOPT_CAINFO` for a private certificate authority.

## One call

```php
try {
    $sum = $client->Add(['intA' => 4, 'intB' => 3]); // "7"
} catch (SoapFault $fault) {
    // Server fault, unknown method, or no connection.
}
```

## Many calls

```php
$client->setMulti(true);

$ids = [];
foreach ($orders as $order) {
    $ids[$order->number] = $client->GetOrder(['number' => $order->number]);
}

$responses = $client->run();

foreach ($ids as $number => $id) {
    $response = $responses[$id] ?? null;
    if ($response === null || $response instanceof SoapFault) {
        // This call failed; the others are not affected.
        continue;
    }
}
```

## Rules

- In parallel mode a call returns a request id. Read results from the array that `run()` returns, by id.
- `run()` does not throw for a failed call. Check each result with `instanceof SoapFault`.
- An unknown method returns a string that starts with `ParallelSoapClient::ERROR_STR` instead of an id, so it has no entry in the results.
- `run()` switches back to single mode. Call `setMulti(true)` again before the next batch.
- Two calls with the same method and arguments get the same id and are sent once. Do not use a batch to repeat a write.
- `run([$id1, $id2])` runs part of the queue. With exactly one id it returns raw XML, not an array.
- Single calls return scalar values as strings; parallel results keep the type from the WSDL.
- All queued calls start at the same time. Split a large list, for example with `array_chunk($orders, 20)`, to respect the service's limits.

## Debug

- `setLogSoapRequest(true)` with a PSR-3 `logger` option logs each request. Request XML can contain credentials.
- `$client->curlInfo[$id]` holds the status code and timings of a parallel call.
