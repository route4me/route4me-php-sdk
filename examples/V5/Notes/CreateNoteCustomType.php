<?php

namespace Route4Me\Examples\V5\Notes;

use Route4Me\V5\Notes\Notes;

require_once __DIR__ . '/_bootstrap.php';

exit(runExample(static function (Notes $notes) {
    return $notes->createNoteCustomType([
        'note_custom_type' => requiredEnvironment('ROUTE4ME_NOTE_TYPE_NAME'),
        'note_custom_type_values' => environmentArray('ROUTE4ME_NOTE_TYPE_VALUES_JSON'),
    ]);
}));
