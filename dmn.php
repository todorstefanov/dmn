<?php
include 'set.php';
require_once 'exceptions.php';

function parseHeaders($headerString) {

    $headers = [];

    $lines = explode("\r\n", $headerString);

    

    foreach ($lines as $line) {

        if (strpos($line, ':') !== false) {

            list($name, $value) = explode(':', $line, 2);

            $headers[trim($name)] = trim($value);

        } elseif (strpos($line, 'HTTP/') === 0) {

            // Store the status line

            $headers['Status'] = trim($line);

        }

    }

    

    return $headers;

}

function getRequestHeaders(): array {
    if (function_exists('getallheaders')) {
        return getallheaders();
    }

    if (function_exists('apache_request_headers')) {
        return apache_request_headers();
    }

    $headers = [];
    foreach ($_SERVER as $name => $value) {
        if (str_starts_with($name, 'HTTP_')) {
            $headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
            $headers[$headerName] = $value;
        }
    }

    return $headers;
}

$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isJavaClient = preg_match('/(?:Java\/|Apache-HttpClient\/)/i', $userAgent) === 1;
$requestHeaders = getRequestHeaders();
$requestBody = file_get_contents('php://input');
if ($requestBody === false) {
    throw new RuntimeException('Unable to read the request body.');
}
$contentType = strtolower(trim(explode(';', $requestHeaders['Content-Type'] ?? $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
$isJsonRequest = $contentType === 'application/json' || str_ends_with($contentType, '+json');
$body = $isJsonRequest ? json_decode($requestBody) : ($requestBody === '' ? null : $requestBody);
$requestParams = array_merge($_GET, $_POST);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Allow: GET, POST, HEAD, OPTIONS');
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
    header('Allow: GET, POST, HEAD, OPTIONS');
    http_response_code(200);
    exit;
}

$displayMatches = [];
obfuscateSqlInjectionValues($requestParams, $displayMatches, 'Params');
obfuscateSqlInjectionValues($requestHeaders, $displayMatches, 'Requestheaders');
obfuscateSqlInjectionValues($body, $displayMatches, 'Payload');
logSqlInjectionMatches($displayMatches);

function renderRequestTable($params, $headers) {
    echo '<table border="1"><thead><tr><th>Paramname</th><th>Value</th></tr></thead><tbody>';

    foreach ($params as $name => $value) {
        $displayValue = is_scalar($value) || $value === null
            ? (string) $value
            : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        echo '<tr><td>' . htmlspecialchars((string) $name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</td><td>' . htmlspecialchars($displayValue === false ? '' : $displayValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</td></tr>';
    }

    foreach ($headers as $name => $value) {
        echo '<tr><td>' . htmlspecialchars('Header: ' . $name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</td><td>' . htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</td></tr>';
    }

    echo '</tbody></table>';
}

function renderObfuscatedValuesTable($matches) {
    if (empty($matches)) {
        return;
    }

    echo '<h3>Original values (stored log uses scenario labels)</h3>';
    echo '<table border="1"><thead><tr><th>Path</th><th>Scenario</th><th>Original value</th></tr></thead><tbody>';
    foreach ($matches as $match) {
        echo '<tr><td>' . htmlspecialchars($match['path'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</td><td>' . htmlspecialchars($match['scenario'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</td><td>' . htmlspecialchars($match['original'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</td></tr>';
    }
    echo '</tbody></table>';
}

function renderRequestPayload(mixed $payload, bool $isJson): void {
    if ($payload === null) {
        return;
    }

    $displayValue = $isJson
        ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        : (string) $payload;
    echo '<h3>' . ($isJson ? 'JSON payload' : 'Raw request body') . '</h3><pre>'
        . htmlspecialchars($displayValue === false ? '' : $displayValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        . '</pre>';
}



if(empty($requestParams)){

		?>

<html>

<head>

	<title>StefanovWeb DMN log</title>

</head>

<body>

	<div id="tableData">
		<?php 

		if (!$isJavaClient) {
			renderRequestTable([], $requestHeaders);
			renderRequestPayload($body, $isJsonRequest);
			renderObfuscatedValuesTable($displayMatches);
		}

		// print_r($body);

		?>
	</div>

	<h2>GET action</h2>
	<p>To invoke an action, send a GET request with the <code>action</code> query parameter, for example <code>dmn.php?action=404</code>. Supported status actions are <code>400</code>, <code>403</code>, <code>404</code>, and <code>500</code>. For Java HTTP clients, other action values are returned in the response; browser requests display their parameters and headers in a table. You can also include an optional <code>message</code> parameter, for example <code>dmn.php?action=example&amp;message=Something+went+wrong</code>.</p>


</body>

</html>

	<?php

	

	}

		



	;

	if (isset($_GET['action'])) {



		switch ($_GET['action']) {

			case '404':

				http_response_code(404); die();

				break;

			case '500':

				http_response_code(500); die();

				break;

			case '400':

				http_response_code(400); die();

				break;

			case '403':

				http_response_code(403); die();

				break;

			default:

					if ($isJavaClient && isset($_GET['message'])) {

						 echo 'action='.$_GET['action'].'&message='.$_GET['message'].'&errorCode='.$_GET['message'].'&merchantUniqueId='.date('d-m-Y H:i:s').rand(1, 10000);

						

					}elseif ($isJavaClient){

					echo 'action='.$_GET['action'];

					}

				break;

		}

	};

	if (!empty($requestParams) && !$isJavaClient) {
		?>
<html>
<head>
	<title>StefanovWeb DMN request</title>
</head>
<body>
	<h2>Incoming request</h2>
	<?php renderRequestTable($requestParams, $requestHeaders); ?>
	<?php renderRequestPayload($body, $isJsonRequest); ?>
	<?php renderObfuscatedValuesTable($displayMatches); ?>
</body>
</html>
		<?php
	}



$main  = array();

$main['server_name'] = $_SERVER['SERVER_NAME'] ?? '';

$main['remote_addr'] = $_SERVER['REMOTE_ADDR'] ?? '';

foreach ($requestHeaders as $key => $value) {

	$strkey = strtolower($key);

	// echo $strkey .'-' . $value. '</br>';

  $main[$strkey] = $value;

}



$main['URI'] = 'DMN';

$dmncontent = array();

if (!empty($requestParams) || !empty($requestBody)) {

	$dmncontent = array(



		'Date' => date('d-m-Y H:i:s'),

		'Requestheaders' => $main,

		'Params' => $requestParams,

		'Payload'=> $body

	);



} else {

	$dmncontent = array(

		'Date' => date('d-m-Y H:i:s'),

		'Requestheaders' => $main,

		'payload' => 'N/A'

	);

}


$obfuscatedMatches = [];
$storedContent = obfuscateSqlInjectionValues($dmncontent, $obfuscatedMatches);
$sqlparams = json_encode($storedContent, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);



try {

    $conn = new PDO(
        "mysql:host=$servername;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_EMULATE_PREPARES => false]
    );

    // set the PDO error mode to exception

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);



$sql = "INSERT INTO `log` (`JSON`) VALUES (:payload)";

$stmt = $conn->prepare($sql);               // <-- prepare on $pdo
$stmt->bindParam(':payload', $sqlparams, PDO::PARAM_STR);  // <-- bind on $stmt
$stmt->execute();



    /*
    // use exec() because no results are returned

    $conn->exec($sql);
	*/
    //echo "New record created successfully";

    }

	catch(PDOException $e)

    {

   error_log($e->getMessage());
   // Logging must not corrupt the HTTP response or disclose database availability.

    }



	$conn = null;









?>

