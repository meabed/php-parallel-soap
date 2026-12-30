<?php

/**
 * Parallel SOAP calls against the local test server; no network access needed.
 *
 *     composer install
 *     composer dev-server          # in one terminal
 *     php example/local.php        # in another
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Meabed\ParallelSoap\ParallelSoapClient;

$client = new ParallelSoapClient(__DIR__ . '/../tests/Fixtures/calculator.wsdl', [
    'location' => 'http://127.0.0.1:8999',
    'resFn' => static fn ($method, $res) => $res->{$method . 'Result'} ?? $res,
]);
$client->setCurlOptions([CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 30]);

$client->setMulti(true);
$labels = [
    $client->Add(['intA' => 4, 'intB' => 3]) => '4 + 3',
    $client->Multiply(['intA' => 6, 'intB' => 7]) => '6 * 7',
    $client->Divide(['intA' => 1, 'intB' => 0]) => '1 / 0',
];

foreach ($client->run() as $id => $response) {
    $text = $response instanceof SoapFault ? 'fault: ' . $response->getMessage() : $response;
    echo "{$labels[$id]} = {$text}\n";
}
