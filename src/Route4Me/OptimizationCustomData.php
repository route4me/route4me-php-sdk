<?php

namespace Route4Me;

trait OptimizationCustomData
{
    /**
     * Route custom data for optimization creation and retrieval.
     * For a V4 update, send only the intended fields in an array.
     * OptimizationProblem::update(['optimization_problem_id' => $id, 'parameters' => ['custom_data' => ['shift' => 'day']]]);
     * Use 'custom_data' => new \stdClass() to clear the map. A complete model can overwrite unrelated fields.
     * @var array<string|int, string>|\stdClass|null
     */
    public $custom_data;

    public function toArray()
    {
        return $this->withOptimizationCustomData(parent::toArray());
    }

    #[\ReturnTypeWillChange]
    public function jsonSerialize()
    {
        // Direct JSON serialization retains public null and empty fields.
        // V4 optimization updates serialize SDK parameter models through toArray().
        $fields = get_mangled_object_vars($this);
        foreach ($fields as $key => $value) {
            if (strpos($key, "\0") === 0) {
                unset($fields[$key]);
            }
        }

        return (object)$this->withOptimizationCustomData($fields);
    }

    private function withOptimizationCustomData(array $fields)
    {
        if (!isset($this->custom_data)) {
            unset($fields['custom_data']);
        } elseif (is_array($this->custom_data)) {
            // Even empty maps and maps keyed by consecutive integers are JSON objects.
            $fields['custom_data'] = (object)$this->custom_data;
        }

        return $fields;
    }
}
