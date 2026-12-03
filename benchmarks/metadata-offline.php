<?php

namespace Route4Me;

use RuntimeException;

function curl_init()
{
    throw new RuntimeException('Metadata workload must not open a provider connection');
}
