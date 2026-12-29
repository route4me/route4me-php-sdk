<?php

namespace Route4Me;

use WeakReference;

class CurlHttpClient
{
    public $ch;
    public $debug = false;
    public $error_msg;
    private $interfaceBindings = [];

    public function __construct($debug = false)
    {
        $this->debug = $debug;
        $this->init();
    }

    public function init()
    {
        // initialize curl handle
        $this->ch = curl_init();
        //set various options
        //set error in case http return code bigger than 300
        curl_setopt($this->ch, CURLOPT_FAILONERROR, true);
        // use gzip if possible
        curl_setopt($this->ch, CURLOPT_ENCODING, 'gzip, deflate');
        curl_setopt($this->ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($this->ch, CURLOPT_SSL_VERIFYHOST, 2);
    }

    /**
     * Set username/pass for basic http auth.
     *
     * @param string user
     * @param string pass
     */
    public function setCredentials($username, $password)
    {
        curl_setopt($this->ch, CURLOPT_USERPWD, "$username:$password");
    }

    /**
     * Set referrer.
     *
     * @param string referrer url
     */
    public function setReferrer($referrer_url)
    {
        curl_setopt($this->ch, CURLOPT_REFERER, $referrer_url);
    }

    /**
     * Set client's userAgent.
     *
     * @param string user agent
     */
    public function setUserAgent($userAgent)
    {
        curl_setopt($this->ch, CURLOPT_USERAGENT, $userAgent);
    }

    /**
     * Set to receive output headers in all output functions.
     *
     * @param bool true to include all response headers with output, false otherwise
     */
    public function includeResponseHeaders($value)
    {
        curl_setopt($this->ch, CURLOPT_HEADER, $value);
    }

    /**
     * Set proxy to use for each curl request.
     *
     * @param string proxy
     */
    public function setProxy($proxy)
    {
        curl_setopt($this->ch, CURLOPT_PROXY, $proxy);
    }

    /**
     * Send post data to target URL
     * return data returned from url or false if error occured.
     *
     * @param string url
     * @param mixed post data (assoc array ie. $foo['post_var_name'] = $value or as string like var=val1&var2=val2)
     * @param string ip address to bind (default null)
     * @param int timeout in sec for complete curl operation (default 10)
     *
     * @return string data
     */
    public function sendPostData($url, $postdata, $ip = null, $timeout = 10)
    {
        if (!$this->setRequestInterface($ip)) {
            return false;
        }

        //set various curl options first
        // set url to post to
        curl_setopt($this->ch, CURLOPT_URL, $url);
        // return into a variable rather than displaying it
        curl_setopt($this->ch, CURLOPT_RETURNTRANSFER, true);

        //set curl function timeout to $timeout
        curl_setopt($this->ch, CURLOPT_TIMEOUT, $timeout);

        //set method to post
        curl_setopt($this->ch, CURLOPT_POST, true);
        // set post string
        curl_setopt($this->ch, CURLOPT_POSTFIELDS, $postdata);

        //and finally send curl request
        $result = curlExecRedir($this->ch);
        if (curl_errno($this->ch)) {
            if ($this->debug) {
                echo "Error Occured in Curl\n";
                echo 'Error number: ' . curl_errno($this->ch) . "\n";
                echo 'Error message: ' . curl_error($this->ch) . "\n";
            }

            return false;
        } else {
            return $result;
        }
    }

    /**
     * fetch data from target URL
     * return data returned from url or false if error occured.
     *
     * @param string url
     * @param string ip address to bind (default null)
     * @param int timeout in sec for complete curl operation (default 5)
     *
     * @return string data
     */
    public function fetchUrl($url, $ip = null, $timeout = 5)
    {
        if (!$this->setRequestInterface($ip)) {
            return false;
        }

        // set url to post to
        curl_setopt($this->ch, CURLOPT_URL, $url);

        //set method to get
        curl_setopt($this->ch, CURLOPT_HTTPGET, true);
        // return into a variable rather than displaying it
        curl_setopt($this->ch, CURLOPT_RETURNTRANSFER, true);

        //set curl function timeout to $timeout
        curl_setopt($this->ch, CURLOPT_TIMEOUT, $timeout);

        //and finally send curl request
        $result = curlExecRedir($this->ch);
        if (curl_errno($this->ch)) {
            if ($this->debug) {
                echo "Error Occured in Curl\n";
                echo 'Error number: ' . curl_errno($this->ch) . "\n";
                echo 'Error message: ' . curl_error($this->ch) . "\n";
            }

            return false;
        } else {
            return $result;
        }
    }

    /**
     * Fetch data from target URL
     * and store it directly to file.
     *
     * @param string url
     * @param resource value stream resource(ie. fopen)
     * @param string ip address to bind (default null)
     * @param int timeout in sec for complete curl operation (default 5)
     *
     * @return bool true on success false othervise
     */
    public function fetchIntoFile($url, $fp, $ip = null, $timeout = 5)
    {
        if (!$this->setRequestInterface($ip)) {
            return false;
        }

        // set url to post to
        curl_setopt($this->ch, CURLOPT_URL, $url);
        //set method to get
        curl_setopt($this->ch, CURLOPT_HTTPGET, true);
        // store data into file rather than displaying it
        curl_setopt($this->ch, CURLOPT_FILE, $fp);

        //set curl function timeout to $timeout
        curl_setopt($this->ch, CURLOPT_TIMEOUT, $timeout);

        //and finally send curl request
        $result = curlExecRedir($this->ch);
        if (curl_errno($this->ch)) {
            if ($this->debug) {
                echo "Error Occured in Curl\n";
                echo 'Error number: ' . curl_errno($this->ch) . "\n";
                echo 'Error message: ' . curl_error($this->ch) . "\n";
            }

            return false;
        } else {
            return true;
        }
    }

    /**
     * Send multipart post data to the target URL
     * return data returned from url or false if error occured
     * (contribution by vule nikolic, vule@dinke.net).
     *
     * @param string url
     * @param array assoc post data array ie. $foo['post_var_name'] = $value
     * @param array assoc                     $file_field_array,    contains file_field name = value - path pairs
     * @param string ip address to bind (default null)
     * @param int timeout in sec for complete curl operation (default 30 sec)
     *
     * @return string data
     */
    public function sendMultipartPostData($url, $postdata, $file_field_array = [], $ip = null, $timeout = 30)
    {
        if (!$this->setRequestInterface($ip)) {
            return false;
        }

        //set various curl options first
        // set url to post to
        curl_setopt($this->ch, CURLOPT_URL, $url);
        // return into a variable rather than displaying it
        curl_setopt($this->ch, CURLOPT_RETURNTRANSFER, true);

        //set curl function timeout to $timeout
        curl_setopt($this->ch, CURLOPT_TIMEOUT, $timeout);
        //set method to post
        curl_setopt($this->ch, CURLOPT_POST, true);
        // disable Expect header
        // hack to make it working
        $headers = ['Expect: '];
        curl_setopt($this->ch, CURLOPT_HTTPHEADER, $headers);
        // initialize result post array
        $result_post = [];
        //generate post string
        $post_array = [];
        $post_string_array = [];

        if (!is_array($postdata)) {
            return false;
        }

        foreach ($postdata as $key => $value) {
            $post_array[$key] = $value;
            $post_string_array[] = urlencode($key) . '=' . urlencode($value);
        }

        $post_string = implode('&', $post_string_array);
        if ($this->debug) {
            echo "Post String: $post_string\n";
        }

        // set post string
        //curl_setopt($this->ch, CURLOPT_POSTFIELDS, $post_string);
        // set multipart form data - file array field-value pairs
        if (!empty($file_field_array)) {
            foreach ($file_field_array as $var_name => $var_value) {
                if ($var_value === '' || $var_value === null) {
                    unset($file_field_array[$var_name]);
                    continue;
                }

                if (strpos(PHP_OS, 'WIN') !== false) {
                    $var_value = str_replace('/', '\\', $var_value);
                } // win hack
                $file_field_array[$var_name] = new \CURLFile($var_value);
            }
        }

        // set post data
        $result_post = array_merge($post_array, $file_field_array);
        if (!curl_setopt($this->ch, CURLOPT_POSTFIELDS, $result_post)) {
            return false;
        }

        //and finally send curl request
        $result = curlExecRedir($this->ch);
        if (curl_errno($this->ch)) {
            if ($this->debug) {
                echo "Error Occured in Curl\n";
                echo 'Error number: ' . curl_errno($this->ch) . "\n";
                echo 'Error message: ' . curl_error($this->ch) . "\n";
            }

            return false;
        } else {
            return $result;
        }
    }

    /**
     * Change only bindings set by this client, without owning public handles.
     */
    private function setRequestInterface($ip)
    {
        $handleKey = is_object($this->ch) ? spl_object_id($this->ch) : (int)$this->ch;
        $binding = $this->interfaceBindings[$handleKey] ?? null;
        if ($binding instanceof WeakReference && $binding->get() !== $this->ch) {
            unset($this->interfaceBindings[$handleKey]);
        }
        if (!$ip && !isset($this->interfaceBindings[$handleKey])) {
            return true;
        }
        if ($ip && $this->debug) {
            echo "Binding to ip $ip\n";
        }
        if (!curl_setopt($this->ch, CURLOPT_INTERFACE, $ip ?: '')) {
            if ($this->debug) {
                echo "Error Occured in Curl\n";
                echo $this->getErrorMsg();
            }

            return false;
        }
        if ($ip) {
            if (!isset($this->interfaceBindings[$handleKey])) {
                // Prune only when recording another bound handle, never on the
                // ordinary unbound path or repeated calls on the same handle.
                if ($this->interfaceBindings !== []) {
                    $resources = is_resource($this->ch) ? get_resources('curl') : [];
                    foreach ($this->interfaceBindings as $key => $previousBinding) {
                        if (($previousBinding instanceof WeakReference && $previousBinding->get() === null)
                            || (is_int($previousBinding) && !isset($resources[$previousBinding]))) {
                            unset($this->interfaceBindings[$key]);
                        }
                    }
                }
                $this->interfaceBindings[$handleKey] = is_object($this->ch)
                    ? WeakReference::create($this->ch)
                    : (int)$this->ch;
            }
        } else {
            unset($this->interfaceBindings[$handleKey]);
        }

        return true;
    }

    /**
     * Set file location where cookie data will be stored and send on each new request.
     *
     * @param string absolute path to cookie file (must be in writable dir)
     */
    public function storeCookies($cookie_file)
    {
        // use cookies on each request (cookies stored in $cookie_file)
        curl_setopt($this->ch, CURLOPT_COOKIEJAR, $cookie_file);
        curl_setopt($this->ch, CURLOPT_COOKIEFILE, $cookie_file);
    }

    /**
     * Set custom cookie.
     *
     * @param string cookie
     */
    public function setCookie($cookie)
    {
        curl_setopt($this->ch, CURLOPT_COOKIE, $cookie);
    }

    /**
     * Get last URL info
     * usefull when original url was redirected to other location.
     *
     * @return string url
     */
    public function getEffectiveUrl()
    {
        return curl_getinfo($this->ch, CURLINFO_EFFECTIVE_URL);
    }

    /**
     * Get http response code.
     *
     * @return int
     */
    public function getHttpResponseCode()
    {
        return curl_getinfo($this->ch, CURLINFO_HTTP_CODE);
    }

    /**
     * Return last error message and error number.
     *
     * @return string error msg
     */
    public function getErrorMsg()
    {
        $err = 'Error number: ' . curl_errno($this->ch) . "\n";
        $err .= 'Error message: ' . curl_error($this->ch) . "\n";

        return $err;
    }

    /**
     * Close curl session and free resource
     * Usually no need to call this function directly
     * in case you do you have to call init() to recreate curl.
     */
    public function close()
    {
        //close curl session and free up resources
        if (PHP_VERSION_ID < 80000) {
            curl_close($this->ch);
            unset($this->interfaceBindings[(int)$this->ch]);
        }
        $this->ch = null;
    }
}

/**
 * This function allows curl to follow redirects without using CURLOPT_FOLLOWLOCATION
 * which is disabled when using open_basedir or safe_mode.
 */
function curlExecRedir($ch)
{
    static $curl_loops = 0;
    static $curl_max_loops = 20;

    if ($curl_loops++ >= $curl_max_loops) {
        $curl_loops = 0;

        return false;
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Expect:']);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_VERBOSE, false);
    $data = curl_exec($ch);
    if ($data === false) {
        $curl_loops = 0;

        return false;
    }

    $data = str_replace("\r", "\n", str_replace("\r\n", "\n", $data));
    list($header, $data) = explode("\n\n", $data, 2);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    //echo "*** Got HTTP code: $http_code ***\n";
    //echo "**  Got headers: \n$header\n\n";

    if ($http_code == 301 || $http_code == 302) {
        $matches = [];
        if (!preg_match('/^Location:[ \t]*([^\n]*)$/im', $header, $matches)) {
            $curl_loops = 0;

            return $data;
        }

        $new_url = curlResolveRedirectUrl(
            curl_getinfo($ch, CURLINFO_EFFECTIVE_URL),
            trim($matches[1], " \t")
        );
        if ($new_url === null) {
            $curl_loops = 0;

            return $data;
        }

        // If we're redirected, we should revert to GET.
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_URL, $new_url);

        return curlExecRedir($ch);
    } else {
        $curl_loops = 0;

        return $data;
    }
}

/**
 * Resolve a Location reference using RFC 3986 section 5.2.
 * @internal
 */
function curlResolveRedirectUrl($baseUrl, $reference)
{
    if ($reference === '') {
        return null;
    }

    // Keep absent and empty query components distinct, including on PHP 7.4.
    $parse = static function ($value) {
        if (preg_match('/[\x00-\x1f\x7f]/', $value)) {
            return null;
        }

        $pattern = '~^(?:([a-z][a-z0-9+.-]*):)?(?://([^/?#]*))?([^?#]*)(?:\?([^#]*))?(?:#([^#]*))?$~iD';
        if (!preg_match($pattern, $value, $parts, PREG_UNMATCHED_AS_NULL)) {
            return null;
        }

        // Some servers send literal percent signs and backslashes in paths and queries.
        // Keep the stricter checks on the authority and fragment.
        foreach ([$parts[2], $parts[5]] as $component) {
            if ($component !== null && (strpos($component, '\\') !== false || preg_match('/%(?![0-9a-f]{2})/i', $component))) {
                return null;
            }
        }
        if ($parts[2] !== null && ($parts[2] === '' || strpos($parts[2], ' ') !== false || parse_url('http://' . $parts[2]) === false)) {
            return null;
        }

        if ($parts[1] === null && $parts[2] === null && strpos(explode('/', $parts[3], 2)[0], ':') !== false) {
            return null;
        }

        return ['scheme' => $parts[1], 'authority' => $parts[2], 'path' => $parts[3], 'query' => $parts[4], 'fragment' => $parts[5]];
    };

    $target = $parse($reference);
    if ($target === null) {
        return null;
    }

    if ($target['scheme'] !== null && $target['authority'] === null) {
        return null;
    }

    if ($target['scheme'] === null) {
        $base = $parse($baseUrl);
        if ($base === null || $base['scheme'] === null || $base['authority'] === null) {
            return null;
        }
        $target['scheme'] = $base['scheme'];
        if ($target['authority'] === null) {
            $target['authority'] = $base['authority'];
            if ($target['path'] === '') {
                $target['path'] = $base['path'];
                $target['query'] = $target['query'] ?? $base['query'];
            } else {
                if ($target['path'][0] !== '/') {
                    $lastSlash = strrpos($base['path'], '/');
                    $directory = $lastSlash === false ? '' : substr($base['path'], 0, $lastSlash + 1);
                    if ($base['authority'] !== null && $base['path'] === '') {
                        $directory = '/';
                    }
                    $target['path'] = $directory . $target['path'];
                }
                $target['path'] = curlRemoveRedirectDotSegments($target['path']);
            }
        } else {
            $target['path'] = curlRemoveRedirectDotSegments($target['path']);
        }
    } else {
        $target['path'] = curlRemoveRedirectDotSegments($target['path']);
    }

    $url = $target['scheme'] . ':'
        . ($target['authority'] === null ? '' : '//' . $target['authority'])
        . $target['path']
        . ($target['query'] === null ? '' : '?' . $target['query'])
        . ($target['fragment'] === null ? '' : '#' . $target['fragment']);

    return str_replace(' ', '%20', $url);
}

/**
 * @internal
 */
function curlRemoveRedirectDotSegments($path)
{
    $result = '';
    while ($path !== '') {
        if (strpos($path, '../') === 0) {
            $path = substr($path, 3);
        } elseif (strpos($path, './') === 0) {
            $path = substr($path, 2);
        } elseif (strpos($path, '/./') === 0 || $path === '/.') {
            $path = '/' . substr($path, 3);
        } elseif (strpos($path, '/../') === 0 || $path === '/..') {
            $path = '/' . substr($path, 4);
            $lastSlash = strrpos($result, '/');
            $result = $lastSlash === false ? '' : substr($result, 0, $lastSlash);
        } elseif ($path === '.' || $path === '..') {
            $path = '';
        } else {
            $nextSlash = strpos($path, '/', $path[0] === '/' ? 1 : 0);
            $length = $nextSlash === false ? strlen($path) : $nextSlash;
            $result .= substr($path, 0, $length);
            $path = substr($path, $length);
        }
    }

    return $result;
}
