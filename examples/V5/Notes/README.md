# V5 Notes examples

Install the SDK with Composer. Set `ROUTE4ME_API_KEY` through your environment or secret manager, then run the desired script with PHP. Do not put credentials in source files or command arguments. The examples report outcomes without displaying note contents or private response fields.

| Script | Additional environment inputs |
| --- | --- |
| `CreateNote.php` | `ROUTE4ME_ROUTE_ID`, `ROUTE4ME_NOTE_CONTENTS` |
| `BulkCreateNotes.php` | `ROUTE4ME_NOTES_JSON`: JSON array of note objects, each with `route_id` and `strNoteContents` |
| `GetNote.php` | `ROUTE4ME_NOTE_ID` |
| `UpdateNote.php` | `ROUTE4ME_NOTE_ID`, `ROUTE4ME_NOTE_CONTENTS` |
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

`createNote` also covers adding a note to a route: both use `POST https://wh.route4me.com/modules/api/v5.0/notes`. Optional destination and metadata fields are documented in the wrapper. A `file` JSON field is passed as supplied; it does not load a local file.

The Notes custom-type operations use `/notes/custom-types` and `note_custom_type`/`note_custom_type_values` fields. They are separate from the `/custom-note-type` resource, which uses `type`/`values` fields.
