# Register a virtual telematics vendor account

Use the account API key and the member's ID. Registration returns the vendor account details, including the telematics API token that callers use for subsequent requests.

~~~php
use Route4Me\Route4Me;
use Route4Me\V5\TelematicsPlatform\Registration;

Route4Me::setApiKey(getenv('ROUTE4ME_API_KEY'));
$registration = Registration::registerVirtualAccount($memberId);
$token = $registration['api_token'];
~~~
