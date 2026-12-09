<?php

namespace Route4Me;

// Instrumentation-only substitutes; never loaded by the timing sample mode.
// Delegate to PHP's built-ins, retaining loose comparisons and returned key types.
function property_exists($objectOrClass, $property)
{
    ++$GLOBALS['metadata_work_counts']['property_exists_calls'];

    return \property_exists($objectOrClass, $property);
}

function array_search($needle, $haystack, $strict = false)
{
    ++$GLOBALS['metadata_work_counts']['array_search_calls'];

    return \array_search($needle, $haystack, $strict);
}
