<?php

namespace Route4Me\V5\AddressBook;

/**
 * Address Book API UpdateAddress structure.
 *
 * @since 1.2.8
 */
class UpdateAddress extends ResponseAddress
{
    /**
     * @param int $service_time - The service time in seconds.
     */
    public function __construct(int $service_time)
    {
        $this->service_time = $service_time;
    }

    /**
     * Hydrate an update without changing the scalar constructor contract.
     * Subclasses retain Common's existing construction and assignment behavior.
     */
    public static function fromArray(array $params)
    {
        if (static::class !== self::class) {
            return parent::fromArray($params);
        }

        $address = new self(0);
        // An omitted field must not turn into a service-time update of zero.
        $address->service_time = null;
        $address->hydrateAddressValues($params);

        return $address;
    }

    private function hydrateAddressValues(array $params)
    {
        parent::__construct($params);
    }
}
