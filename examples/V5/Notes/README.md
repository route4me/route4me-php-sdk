# V5 Notes examples

Install the SDK with Composer. Set `ROUTE4ME_API_KEY` through your environment or secret manager, then run the desired script with PHP. Do not put credentials in source files or command arguments. The examples report outcomes without displaying note contents or private response fields.

| Script | Additional environment inputs |
| --- | --- |
| `CreateNote.php` | `ROUTE4ME_ROUTE_ID`, `ROUTE4ME_NOTE_CONTENTS` |
| `BulkCreateNotes.php` | `ROUTE4ME_NOTES_JSON`: JSON array of note objects, each with `route_id` and `strNoteContents` |
| `GetNote.php` | `ROUTE4ME_NOTE_ID` |
| `UpdateNote.php` | `ROUTE4ME_NOTE_ID`, `ROUTE4ME_NOTE_CONTENTS`, `ROUTE4ME_NOTE_UPDATE_TYPE`, `ROUTE4ME_NOTE_DEVICE_TYPE` |
| `DeleteNote.php` | `ROUTE4ME_NOTE_ID` |
| `GetNotesByRoute.php` | `ROUTE4ME_ROUTE_ID` |
| `GetNotesByDestination.php` | `ROUTE4ME_DESTINATION_ID` |
| `GetNoteCustomTypes.php` | None |
| `CreateNoteCustomType.php` | `ROUTE4ME_NOTE_TYPE_NAME`, `ROUTE4ME_NOTE_TYPE_VALUES_JSON`: JSON array of allowed strings |

For example, after setting the required inputs:

```sh
php examples/V5/Notes/GetNote.php
```

Creation, bulk creation, update, deletion and custom type creation change account data. Each script requires explicit inputs for its target or payload. Route and destination listing examples request the first page of 20 notes; use the returned collection metadata and `page`/`per_page` parameters to retrieve additional pages in your application.

`createNote` adds a note to a route with `POST https://wh.route4me.com/modules/api/v5.0/notes`. Creation, each note in a bulk request and updates accept `workflow_id` and `workflow_action_id`.

`updateNote` requires `strNoteContents`. The API clears `strUpdateType` and `device_type` if you omit them. To edit only the text, supply the note's current values in `ROUTE4ME_NOTE_UPDATE_TYPE` and `ROUTE4ME_NOTE_DEVICE_TYPE`. The update example requires both inputs to prevent accidental clearing.

The Notes custom-type operations use `/notes/custom-types` with `note_custom_type` and `note_custom_type_values`.
