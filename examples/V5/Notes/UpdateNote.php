<?php

namespace Route4Me\Examples\V5\Notes;

use Route4Me\V5\Notes\Notes;

require_once __DIR__ . '/_bootstrap.php';

exit(runExample(static function (Notes $notes) {
    return $notes->updateNote(requiredEnvironment('ROUTE4ME_NOTE_ID'), [
        'strNoteContents' => requiredEnvironment('ROUTE4ME_NOTE_CONTENTS'),
        // Supply the current values to preserve them during a text edit.
        'strUpdateType' => requiredEnvironment('ROUTE4ME_NOTE_UPDATE_TYPE'),
        'device_type' => requiredEnvironment('ROUTE4ME_NOTE_DEVICE_TYPE'),
    ]);
}));
