<?php

namespace Route4Me\Benchmarks\NativeBulk {
    use RuntimeException;

    final class Transport
    {
        public static array $requests = [];
        public static int $payloadBytes = 0;
        public static ?int $failAt = null;
        public static bool $batchStatus = true;

        public static function reset(?int $failAt = null, bool $batchStatus = true) : void
        {
            self::$requests = [];
            self::$payloadBytes = 0;
            self::$failAt = $failAt;
            self::$batchStatus = $batchStatus;
        }

        public static function send($handle) : string
        {
            $options = $handle->options;
            $url = $options[CURLOPT_URL] ?? '';
            $prefix = 'https://wh.route4me.com/modules/api/v5.0/address-book/addresses';
            if ($url === $prefix) {
                $kind = 'scalar';
            } elseif ($url === $prefix . '/batch-create') {
                $kind = 'chunked';
            } else {
                throw new RuntimeException('Unexpected offline endpoint or credential');
            }
            if (empty($options[CURLOPT_POST]) || isset($options[CURLOPT_CUSTOMREQUEST])
                || !in_array('Authorization: Bearer offline-placeholder', $options[CURLOPT_HTTPHEADER] ?? [], true)
                || !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER] ?? [], true)
            ) {
                throw new RuntimeException('Expected JSON POST');
            }
            $wire = $options[CURLOPT_POSTFIELDS] ?? null;
            if (!is_string($wire)) {
                throw new RuntimeException('Expected encoded request body');
            }
            $body = json_decode($wire, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($body)) {
                throw new RuntimeException('Expected object body');
            }
            if ($kind === 'chunked') {
                if (array_keys($body) !== ['data'] || !is_array($body['data']) || $body['data'] === []
                    || array_keys($body['data']) !== range(0, count($body['data']) - 1)
                ) {
                    throw new RuntimeException('Expected nonempty data list');
                }
            } elseif (!isset($body['address_1']) || isset($body['data'])) {
                throw new RuntimeException('Expected one address object');
            }
            self::$requests[] = ['kind' => $kind, 'body' => $wire];
            self::$payloadBytes += strlen($wire);
            if (count(self::$requests) === self::$failAt) {
                $handle->code = 422;

                return '{"error":"synthetic request failure"}';
            }
            $handle->code = 200;
            if ($kind === 'chunked') {
                return json_encode(['status' => self::$batchStatus], JSON_THROW_ON_ERROR);
            }

            // Synthetic replies characterize the SDK return type, not server ordering.
            return json_encode([
                'address_id' => (int)$body['address_reference_no'] + 1,
                'address_1' => $body['address_1'],
            ], JSON_THROW_ON_ERROR);
        }

        public static function records() : array
        {
            $records = [];
            foreach (self::$requests as $request) {
                $body = json_decode($request['body'], true, 512, JSON_THROW_ON_ERROR);
                foreach ($request['kind'] === 'scalar' ? [$body] : $body['data'] as $row) {
                    $records[] = $row;
                }
            }

            return $records;
        }
    }
}

namespace Route4Me {
    use Route4Me\Benchmarks\NativeBulk\Transport;
    use RuntimeException;

    // All SDK cURL calls stay in process. No real cURL handle is created.
    function curl_init()
    {
        return (object)['options' => [], 'code' => 200];
    }

    function curl_setopt_array($handle, array $options)
    {
        $handle->options = $options + $handle->options;

        return true;
    }

    function curl_setopt($handle, $option, $value)
    {
        $handle->options[$option] = $value;

        return true;
    }

    function curl_exec($handle)
    {
        return Transport::send($handle);
    }

    function curl_getinfo($handle, $option)
    {
        if ($option !== CURLINFO_HTTP_CODE) {
            throw new RuntimeException('Unexpected cURL info option');
        }

        return $handle->code;
    }

    function curl_error($handle)
    {
        return '';
    }

    function curl_close($handle)
    {
    }
}
