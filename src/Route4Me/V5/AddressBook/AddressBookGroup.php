<?php

namespace Route4Me\V5\AddressBook;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

/**
 * V5 address book groups and group-filtered addresses.
 */
class AddressBookGroup
{
    /**
     * Retrieve address book groups, preserving the response envelope.
     *
     * @return array
     */
    public function getAddressBookGroups()
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ADDRESS_BOOK_GROUPS,
            'method' => 'GET',
        ]);
    }

    /**
     * Retrieve addresses matching the supplied group filter.
     *
     * @param array $options Filter rules, requested fields, limit, offset, display and bounding_box.
     * @return array The complete fields, results and total response envelope.
     */
    public function getAddressesByGroupFilter(array $options)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ADDRESS_BOOK_GROUPS_FILTER_ALL,
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => Route4Me::generateRequestParameters(['rules', 'fields', 'limit', 'offset', 'display', 'bounding_box'], $options),
        ]);
    }
}
