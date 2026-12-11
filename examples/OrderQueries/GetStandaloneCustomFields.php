<?php

namespace Route4Me;

use Route4Me\V5\Orders\CustomFields;

require_once __DIR__ . '/cli.php';

runOrderQueryExample('GetStandaloneCustomFields.php', 0, 0, static function ($args) {
    $fields = new CustomFields();

    return $fields->get();
});
