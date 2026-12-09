<?php

namespace Route4Me\Examples\TelematicsGateway;

use InvalidArgumentException;
use Route4Me\Enum\Endpoint;
use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use RuntimeException;
use Throwable;

require_once __DIR__ . '/../../vendor/autoload.php';

function requiredEnvironment($name)
{
    $value = getenv($name);
    if ($value === false || trim($value) === '') {
        throw new InvalidArgumentException('Set ' . $name . ' before running this example.');
    }

    return $value;
}

function positiveEnvironmentInteger($name)
{
    $value = filter_var(requiredEnvironment($name), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($value === false) {
        throw new InvalidArgumentException($name . ' must be a positive integer.');
    }

    return $value;
}

function configureConnectionRequest()
{
    // These methods authenticate with api_token, not an unrelated account API key.
    Route4Me::setApiKey(null);
    Route4Me::setBaseUrl(Endpoint::BASE_URL);
}

function reportResult($result, $operation)
{
    if ($result === false || (is_array($result) && ($result['status'] ?? null) === false)) {
        throw new RuntimeException('The operation was not confirmed.');
    }
    if ($result === null || $result === []) {
        echo $operation . ' returned no data.' . PHP_EOL;
    } elseif ($result === true) {
        echo $operation . ' completed without response data.' . PHP_EOL;
    } else {
        // Responses may include API tokens, passwords and account details.
        echo $operation . ' response received; private details are not displayed.' . PHP_EOL;
    }
}

function runExample(callable $operation)
{
    $previousKey = Route4Me::getApiKey();
    $previousBaseUrl = Route4Me::getBaseUrl();

    try {
        $operation();

        return 0;
    } catch (InvalidArgumentException $error) {
        fwrite(STDERR, $error->getMessage() . PHP_EOL);

        return 1;
    } catch (ApiError $error) {
        fwrite(STDERR, 'Request failed with HTTP status ' . $error->getCode() . '.' . PHP_EOL);

        return 1;
    } catch (Throwable $error) {
        fwrite(STDERR, 'Example failed; no private response details are displayed.' . PHP_EOL);

        return 1;
    } finally {
        Route4Me::setApiKey($previousKey);
        Route4Me::setBaseUrl($previousBaseUrl);
    }
}
