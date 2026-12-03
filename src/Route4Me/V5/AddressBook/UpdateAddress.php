<?php

namespace Route4Me\V5\AddressBook;

/**
 * Address Book API UpdateAddress structure.
 *
 * @since 1.2.8
 * @phpstan-consistent-constructor
 */
class UpdateAddress extends ResponseAddress
{
    /**
     * @param array|int $service_time - The service time in seconds or array of address values.
     */
    public function __construct($service_time)
    {
        if (is_array($service_time)) {
            parent::__construct($service_time);
        } else {
            $this->setServiceTime($service_time);
        }
    }

    public static function fromArray(array $params)
    {
        return new static($params);
    }

    private function setServiceTime(int $service_time)
    {
        $this->service_time = $service_time;
    }
}
