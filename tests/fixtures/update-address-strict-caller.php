<?php

declare(strict_types = 1);

namespace Route4Me\TestFixtures;

use Route4Me\V5\AddressBook\UpdateAddress;

function constructStrictUpdateAddress($value) : UpdateAddress
{
    return new UpdateAddress($value);
}
