<?php

namespace Route4Me\V5\PodWorkflows;

use Route4Me\Common as Common;

/**
 * The proof of delivery workflow API Action structure.
 *
 * @since 1.2.10
 */
class Action extends Common
{
    /**
     * Title of action.
     */
    public ?string $title = null;

    /**
     * Type of action.
     */
    public ?string $type = null;

    /**
     * If true, the action is required.
     */
    public ?bool $required = null;

    /**
     * Sequential lists of Option models, or an action-specific options map.
     */
    public ?array $options = null;

    public function __construct(?array $params = null)
    {
        if ($params !== null) {
            foreach ($this as $key => $value) {
                if (isset($params[$key])) {
                    if ($key === 'options') {
                        $options = (array)$params[$key];
                        if ($options !== [] && array_keys($options) !== range(0, count($options) - 1)) {
                            $this->{$key} = $options;
                        } else {
                            $this->{$key} = [];
                            foreach ($options as $option => $value) {
                                array_push($this->{$key}, new Option($value));
                            }
                        }
                    } else {
                        $this->{$key} = $params[$key];
                    }
                }
            }
        }
    }
}
