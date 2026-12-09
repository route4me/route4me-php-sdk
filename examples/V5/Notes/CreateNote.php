<?php

namespace Route4Me\Examples\V5\Notes;

use Route4Me\V5\Notes\Notes;

require_once __DIR__ . '/_bootstrap.php';

exit(runExample(static function (Notes $notes) {
    return $notes->createNote([
        'route_id' => requiredEnvironment('ROUTE4ME_ROUTE_ID'),
        'strNoteContents' => requiredEnvironment('ROUTE4ME_NOTE_CONTENTS'),
    ]);
}));
