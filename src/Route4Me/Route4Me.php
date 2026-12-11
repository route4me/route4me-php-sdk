<?php

namespace Route4Me;

use Route4Me\Enum\Endpoint;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;

class Route4Me
{
    public static $apiKey;
    public static $baseUrl = Endpoint::BASE_URL;

    public static function setApiKey($apiKey)
    {
        self::$apiKey = $apiKey;
    }

    public static function getApiKey()
    {
        return self::$apiKey;
    }

    public static function setBaseUrl($baseUrl)
    {
        self::$baseUrl = $baseUrl;
    }

    public static function getBaseUrl()
    {
        return self::$baseUrl;
    }

    /**
     * Encodes one value, such as an ID, for use as a single URL path segment.
     *
     * The value cannot add path segments, a query string or a fragment, so it
     * cannot change which endpoint a request reaches. An empty value, "." and
     * ".." are rejected because they would point the request at the parent path.
     * A "/" is rejected rather than encoded, because the API servers decode
     * "%2F" back to "/" before they match a route.
     *
     * @param mixed $value
     *
     * @throws BadParam
     */
    public static function pathSegment($value) : string
    {
        $value = (string)$value;

        if ($value === '' || $value === '.' || $value === '..' || strpos($value, '/') !== false) {
            throw new BadParam('Invalid path segment: "' . $value . '"');
        }

        return rawurlencode($value);
    }

    /**
     * Make request with CURL.
     *
     * @since 1.2.3 changed error handling
     * @since 1.2.8 added $options['return_headers']
     *
     * @param array  $options
     *   string url                        - HTTP URL.
     *   string method                     - HTTP method.
     *   string api_key                    - API key to access to route4me server.
     *   bool   include_api_key            - Apply automatic account authentication (default true).
     *   bool   follow_redirects           - Follow HTTP redirects (default true).
     *   array  query                      - Array of query parameters.
     *   array  body                       - Array of body parameters.
     *   string HTTPHEADER                 - Content type of body e.g.
     *                                       'Content-Type: application/json'
     *                                       'Content-Type: multipart/form-data'
     *   array  HTTPHEADERS                - Array of headers.
     *   string FILE                       - Path to uploading file.
     *   array  return_headers             - Array of response headers to return as a result.
     *   bool   return_raw                 - Preserve successful response bytes instead of decoding them.
     * @throws ApiError
     */
    public static function makeRequst($options)
    {
        $method = $options['method'] ?? 'GET';
        $query = isset($options['query'])
            ? array_filter($options['query'], function ($x) {
                return !is_null($x);
            }) : [];

        $body = $options['body'] ?? null;
        $file = $options['FILE'] ?? null;
        $headers = [
            'User-Agent: Route4Me php-sdk',
        ];

        $return_headers = ($options['return_headers'] ?? null);
        $followRedirects = ($options['follow_redirects'] ?? true) !== false;

        if (isset($options['HTTPHEADER'])) {
            $headers[] = $options['HTTPHEADER'];
        }

        if (isset($options['HTTPHEADERS'])) {
            foreach ($options['HTTPHEADERS'] as $header) {
                $headers[] = $header;
            }
        }

        // Per-request host override; falls back to the global default so existing
        // setBaseUrl() callers are unaffected. Prevents one call's host from leaking
        // into a later unrelated request.
        $baseUrl = $options['baseUrl'] ?? self::getBaseUrl();

        // The street data service keeps the API key in the query string, as before.
        $includeApiKey = ($options['include_api_key'] ?? true) !== false;
        $keyInQuery = $includeApiKey && parse_url((string)$baseUrl, PHP_URL_HOST) === parse_url(Endpoint::STREET_DATA, PHP_URL_HOST);

        $apiKey = $includeApiKey ? (string)self::getApiKey() : '';

        if ($keyInQuery) {
            $query = array_merge($query, ['api_key' => self::getApiKey()]);
        } else {
            // Everywhere else the API key travels only in the Authorization header,
            // never in the URL, so it does not end up in access logs, proxies or
            // browser history. A caller-supplied api_key query value was always
            // replaced by the global key before, so it is dropped rather than sent.
            unset($query['api_key']);
        }

        if (!$keyInQuery && $apiKey !== '') {
            // A header value is not encoded the way a query value was, so a
            // key with whitespace or control characters could add headers.
            if (preg_match('/[\x00-\x20\x7F]/', $apiKey)) {
                throw new BadParam('Invalid API key');
            }

            // An Authorization header the caller passes explicitly wins, so the
            // request never carries two of them.
            $callerAuthorization = array_filter($headers, function ($header) {
                return is_string($header) && stripos($header, 'authorization:') === 0;
            });

            if (!$callerAuthorization) {
                $headers[] = 'Authorization: Bearer ' . $apiKey;
            }
        }

        $ch = curl_init();

        $queryString = http_build_query($query);
        $url = isset($options['url'])
            ? $options['url'] . ($queryString !== '' ? '?' . $queryString : '')
            : '';

        $curlOpts = [
            CURLOPT_URL => $baseUrl . $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_FOLLOWLOCATION => $followRedirects,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => $headers,
        ];

        curl_setopt_array($ch, $curlOpts);

        // read response headers if need
        $response_headers = [];
        if ($return_headers) {
            curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($curl, $header) use (&$response_headers) {
                $len = strlen($header);
                $header = explode(':', $header, 2);
                if (count($header) >= 2) {
                    $response_headers[strtolower(trim($header[0]))] = trim($header[1]);
                }

                return $len;
            });
        }

        if ($file != null) {
            $cfile = new \CURLFile($file, '', '');
            $body['strFilename'] = $cfile;
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, $followRedirects);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        } else {
            switch ($method) {
                case 'DELETE':
                    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
                    break;
                case 'DELETEARRAY':
                    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($query));
                    break;
                case 'PUT':
                    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                    break;
                case 'POST':
                    if (isset($body)) {
                        if (isset($options['HTTPHEADER'])
                            && strpos($options['HTTPHEADER'], 'multipart/form-data') > 0) {
                            $bodyData = $body;
                        } else {
                            $bodyData = json_encode($body);
                        }
                        curl_setopt($ch, CURLOPT_POST, 1);
                        if ($followRedirects) {
                            curl_setopt($ch, CURLOPT_POSTREDIR, 7);
                        }
                        curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyData);
                    }
                    break;
                case 'ADD':
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($query));
                    break;
                case 'PATCH':
                    if (isset($body)) {
                        $bodyData = json_encode($body);
                        if (isset($options['HTTPHEADER'])) {
                            if (strpos($options['HTTPHEADER'], 'multipart/form-data') > 0) {
                                $bodyData = $body;
                            }
                        }
                        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
                        curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyData);
                    }
                    break;
            }

            if (is_numeric(array_search($method, ['DELETE', 'PUT']))) {
                if (isset($body)) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
                }
            }
        }

        $result = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        if (PHP_VERSION_ID < 80000) {
            curl_close($ch);
        }

        $returnRaw = ($options['return_raw'] ?? false) === true;
        if ($returnRaw && $result === false) {
            throw new ApiError($curlError, (int)$code);
        }

        $json = null;
        if (!$returnRaw && strpos($result, '<?xml') > -1) {
            $xml = simplexml_load_string($result);
            $json = self::object2array($xml);
        } else {
            $json = json_decode($result, true);
        }
        if ($code == 200 || $code == 201 || $code == 202 || $code == 204) {
            if (isset($json['errors'])) {
                throw new ApiError(implode(', ', $json['errors']), $code, $result);
            } else {
                // return response headers if they were asked for
                if (count($response_headers) !== 0) {
                    $res = [
                        'code' => $code,
                        'data' => $returnRaw ? $result : $json,
                    ];
                    foreach ($return_headers as $key => $value) {
                        // most headers has char '-' but it is forbidden in PHP names replace it with '_'
                        $res[strtolower(str_replace('-', '_', $value))] =
                            ($response_headers[$value] ?? null);
                    }

                    return $res;
                }
                if ($code == 204 && !$returnRaw) {
                    return true;
                }

                return $returnRaw ? $result : $json;
            }
        } elseif (isset($code) && (!isset($result) || !$result)) {
            throw new ApiError($curlError, $code, $result);
        } else {
            if (isset($json['messages'])) {
                $msg = '';
                foreach ($json['messages'] as $key => $value) {
                    if ($msg !== '') {
                        $msg .= PHP_EOL;
                    }
                    $msg .= $key . ': ' . (is_array($value) ? implode(', ', $value) : $value);
                }
                throw new ApiError($msg, $code, $result);
            } elseif (isset($json['error']) && !empty($json['error'])) {
                throw new ApiError($json['error'], $code, $result);
            } elseif (is_array($json['errors'] ?? null) && ($json['errors'] !== [] || isset($json['error']))) {
                $msg = '';
                foreach ($json['errors'] as $value) {
                    if (is_array($value)) {
                        throw new ApiError($result, $code, $result);
                    }
                    if ($msg !== '') {
                        $msg .= PHP_EOL;
                    }
                    $msg .= $value;
                }
                throw new ApiError($msg, $code, $result);
            } else {
                throw new ApiError($result, $code, $result);
            }
        }
    }

    /**
     * @param $object: JSON object
     */
    public static function object2array($object)
    {
        return @json_decode(@json_encode($object), 1);
    }

    /**
     * Prints on the screen main keys and values of the array.
     *
     * @param $results: object to be printed on the screen
     * @param $deepPrinting: if true, object will be printed recursively
     */
    public static function simplePrint($results, $deepPrinting = null)
    {
        if (isset($results)) {
            if (is_array($results)) {
                foreach ($results as $key => $result) {
                    if (is_array($result)) {
                        foreach ($result as $key1 => $result1) {
                            if (is_array($result1)) {
                                if ($deepPrinting) {
                                    echo "<br>$key1 ------><br>";
                                    self::simplePrint($result1, true);
                                    echo '------<br>';
                                } else {
                                    echo $key1 . ' --> ' . 'Array() <br>';
                                }
                            } else {
                                if (is_object($result1)) {
                                    if ($deepPrinting) {
                                        echo "<br>$key1 ------><br>";
                                        $oarray = (array)$result1;
                                        self::simplePrint($oarray, true);
                                        echo '------<br>';
                                    } else {
                                        echo $key1 . ' --> ' . 'Object <br>';
                                    }
                                } else {
                                    if (!is_null($result1)) {
                                        echo $key1 . ' --> ' . $result1 . '<br>';
                                    }
                                }
                            }
                        }
                    } else {
                        if (is_object($result)) {
                            if ($deepPrinting) {
                                echo "<br>$key ------><br>";
                                $oarray = (array)$result;
                                self::simplePrint($oarray, true);
                                echo '------<br>';
                            } else {
                                echo $key . ' --> ' . 'Object <br>';
                            }
                        } else {
                            if (!is_null($result)) {
                                echo $key . ' --> ' . $result . '<br>';
                            }
                        }
                    }
                    //echo "<br>";
                }
            }
        }
    }

    /**
     * Generates query or body parameters.
     *
     * @param $allFields: all known fields could be used for parameters generation
     * @param $params: input parameters (array or object)
     */
    public static function generateRequestParameters($allFields, $params)
    {
        $generatedParams = [];

        if (is_array($params)) {
            foreach ($allFields as $field) {
                if (isset($params[$field])) {
                    $generatedParams[$field] = $params[$field];
                }
            }
        } elseif (is_object($params)) {
            foreach ($allFields as $field) {
                if (isset($params->{$field})) {
                    $generatedParams[$field] = $params->{$field};
                }
            }
        }

        return $generatedParams;
    }

    /**
     * Returns an array of the object properties.
     *
     * @param $object: An object
     * @param $exclude: array of the object parameters to be excluded from the returned array
     */
    public static function getObjectProperties($object, $exclude)
    {
        $objectParameters = [];

        foreach (get_object_vars($object) as $key => $value) {
            if (property_exists($object, $key)) {
                if (!is_numeric(array_search($key, $exclude))) {
                    array_push($objectParameters, $key);
                }
            }
        }

        return $objectParameters;
    }

    /**
     * Returns url path generated from the array of the fields and parameters.
     *
     * @param $allFields; array of the paossible fields (parameter names)
     * @param $params: input parameters (array or object)
     */
    public static function generateUrlPath($allFields, $params)
    {
        $generatedPath = '';

        if (is_array($params)) {
            foreach ($allFields as $field) {
                if (isset($params[$field])) {
                    $generatedPath .= self::pathSegment($params[$field]) . '/';
                }
            }
        } elseif (is_object($params)) {
            foreach ($allFields as $field) {
                if (isset($params->{$field})) {
                    $generatedPath .= self::pathSegment($params->{$field}) . '/';
                }
            }
        }

        return $generatedPath;
    }

    public static function getFileRealPath($fileName)
    {
        $rpath = function_exists('curl_file_create') ? curl_file_create(realpath($fileName)) : '@' . realpath($fileName);

        return $rpath;
    }
}
