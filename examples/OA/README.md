# OA user account examples

Set `R4M_API_KEY` in your environment and run the examples from the SDK root after installing its Composer autoloader. Each command makes one request. The resource methods preserve the configured API key and global host.

| Resource | Script and commands |
| --- | --- |
| Affiliates | `php examples/OA/Affiliates.php list [LIMIT]`, `active`, `get AFFILIATE_ID`, `update AFFILIATE_ID FIELDS_JSON_FILE` |
| Administrators | `php examples/OA/Admins.php list`, `active`, `get ADMIN_ID`, `update ADMIN_ID FIELDS_JSON_FILE` |
| Devices | `php examples/OA/Users.php devices list`, `member MEMBER_ID`, `get DEVICE_ID`, `track DEVICE_ID`, `stop DEVICE_ID TIMESTAMP` |
| Participants | `php examples/OA/Users.php participants list`, `inactive`, `get PARTICIPANT_ID`, `register FIELDS_JSON_FILE`, `update PARTICIPANT_ID FIELDS_JSON_FILE` |
| Connections | `php examples/OA/Users.php participants connections [LIMIT [OFFSET]]`, `connection PARTICIPANT_ID CONNECTION_ID`, `rename PARTICIPANT_ID CONNECTION_ID NAME` |
| User vendors | `php examples/OA/Users.php vendors list`, `active`, `get VENDOR_USER_ID`, `update VENDOR_USER_ID FIELDS_JSON_FILE` |

Repeat the script and resource prefix for each command. For example, `php examples/OA/Users.php devices track DEVICE_ID` reads a track. Quote arguments containing spaces. The device-stop argument is the stop timestamp.

The SDK classes are `Route4Me\OA\Affiliates`, `Admins`, `Devices`, `Participants` and `UserVendors`. `UserVendors` accesses `/api/v1/user/vendors`, distinct from the OA vendor catalogue. All methods return the complete decoded response. Device tracks are bare arrays; other operations preserve their `data` and any `metadata` fields. Consume `$result` in your application: the examples print only completion because responses can include credentials and personal data.

JSON input files contain an object with the desired fields. Keep passwords in private input files rather than command arguments.

| Operation | Supported fields |
| --- | --- |
| Affiliate update | `is_active`, `company_name`, `first_name`, `phone_number`, `email`, `website`, `last_name` |
| Administrator update | `website`, `last_name`, `password`, `is_active`, `phone_number`, `first_name`, `locale`, `timezone`, `company_name` |
| Participant registration | `password`, `affiliate_user_id`, `email`, `phone_number`, `last_name`, `website`, `company_name`, `origin_r4m_member_id`, `first_name` |
| Participant update | `is_active`, `affiliate_user_id`, `phone_number`, `last_name`, `first_name`, `company_name`, `website` |
| User-vendor update | `is_active`, `vendor_id`, `phone_number`, `last_name`, `website`, `company_name`, `first_name` |

Use JSON booleans for `is_active`, numbers for `origin_r4m_member_id` and `vendor_id`, and strings for the other fields. Unknown and null fields are omitted by the SDK's parameter helper. Connection renaming sends only `name`. Affiliate listing supports `limit`; the connections list supports `limit` and `offset`.

## Creation, active state and table pages

`UserMutations.php` provides explicit commands for the complementary operations. Run `php examples/OA/UserMutations.php` with the resource and action shown in that file. Creating users or connections, setting an active state, deleting a connection and creating an API key change account data; supply the intended IDs and JSON files explicitly. No target is selected automatically.

The new methods are `Affiliates::createAffiliate/setAffiliateActive`, `Admins::createAdmin/setAdminActive`, `Participants::createParticipant/setParticipantActive/createTelematicsConnection/deleteTelematicsConnection/drawParticipants/drawTelematicsConnections`, and `UserVendors::createVendor/setVendorActive`. Each state method takes a boolean; the CLI requires the literal `true` or `false`. The published files named "deactivate" contain `is_active: true`, so the SDK makes the chosen state explicit. Affiliate creation uses the corrected `/user/affiliates` endpoint; administrator creation uses `/user/admins`.

| Create operation | JSON fields |
| --- | --- |
| Affiliate | `password`, `last_name`, `phone_number`, `email`, `first_name`, `company_name`, `website` |
| Administrator | `company_name`, `first_name`, `password`, `last_name`, `website`, `email`, `phone_number` |
| Participant | `affiliate_user_id`, `phone_number`, `origin_r4m_member_id`, `website`, `last_name`, `email`, `company_name`, `first_name`, `password` |
| Participant connection | `participant_user_id`, `name`, `vendor_id`, `validate_remote_credentials`, `api_key`, `vehicle_position_refresh_rate` |
| User vendor | `password`, `email`, `vendor_id`, `phone_number`, `last_name`, `website`, `company_name`, `first_name` |

For `participants connection-create`, the SDK sends the account key from `R4M_API_KEY` as a Bearer token in the `Authorization` header. Put the telematics connection credential in the JSON file's `api_key` field. Supply `participant_user_id` in the file independently of the participant ID in the request path. Keep the file private and avoid logging returned account data.

The draw methods read table pages using multipart `start`, `length` and `draw` fields; they do not import records. Returned `data`, `recordsTotal`, `recordsFiltered` and `draw` are preserved.

`ApiKeys` requires an explicit OA authentication token in its constructor. `getApiKeys($params)` supports `offset` and `limit`; `createApiKey($userId)` requires an explicit user ID. These requests send only the documented `x-auth-token` authentication header, without appending the configured account key. The example reads `R4M_OA_AUTH_TOKEN` for its `keys` commands. New operations do not follow redirects, and existing method behavior remains unchanged. All examples print only completion, so consume `$result` in your application to use returned records or keys.

## Logout

Run `php examples/OA/Logout.php`. To identify an existing OA session, set `R4M_OA_SESSION_COOKIE` to its Cookie header value in the environment. An absent or empty value omits the header. The example prints only request completion.

`Route4Me\OA\Authentication::logout()` sends a GET to `https://oa.route4me.com/api/v1/user/logout`. An optional cookie applies only to this call. The method returns the decoded response and raises the SDK’s usual API errors. The published example returns `{"status":"logout"}`. [Reference response](https://github.com/route4me/route4me-curl/blob/643121fcc1fec191296281da8d972f9c5e432346/Linux/Route4Me%20OA/Login%20and%20Logout/User_logout_RESPONSE.json)
