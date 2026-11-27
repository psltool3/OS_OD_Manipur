<?php
// Disable timeouts
@set_time_limit(0);
@ini_set('max_execution_time', '0');
@ini_set('memory_limit', '1024M');

require('../util/Connection.php');
require('../structures/District.php');
require('../util/SessionFunction.php');
require('../util/SessionCheck.php');
require('../util/Logger.php');
require('../util/Security.php');
require('Header.php');

if (!SessionCheck()) {
    return;
}

function formatName($name) {
    $name = preg_replace('/[^a-zA-Z\s]/', '', $name);
    $name = strtoupper(trim($name));
    return trim($name);
}

function formatDistrict($district)
{
    if (!$district) return '';
    $clean = strtoupper(preg_replace('/[^A-Za-z]/', '', $district));
    
    $map = [
        'UTTARKASHI'      => 'UTTARKASHI',
        'CHAMOLI'         => 'CHAMOLI',
        'RUDRAPRAYAG'     => 'RUDRAPRAYAG',
        'TEHRIGARHWAL'    => 'TEHRIGARHWAL',
        'TEHRI'           => 'TEHRIGARHWAL',
        'DEHRADUN'        => 'DEHRADUN',
        'GARHWAL'         => 'GARHWAL',
        'PAURIGARHWAL'    => 'GARHWAL',
        'PAURI'           => 'GARHWAL',
        'PITHORAGARH'     => 'PITHORAGARH',
        'BAGESHWAR'       => 'BAGESHWAR',
        'CHAMPAWAT'       => 'CHAMPAWAT',
        'NAINITAL'        => 'NAINITAL',
        'UDHAMSINGHNAGAR' => 'UDHAMSINGHNAGAR',
        'UDAMSINGHNAGAR'  => 'UDHAMSINGHNAGAR',
        'USNAGAR'         => 'UDHAMSINGHNAGAR',
        'HARIDWAR'        => 'HARIDWAR',
        'HARDWAR'         => 'HARIDWAR',
        'ALMORA'          => 'ALMORA'
    ];
    
    if (isset($map[$clean])) {
        return $map[$clean];
    }
    
    return formatName($district);
}

// Fetch district details from Uttarakhand Metadata API
$apiUrl = 'https://epos.uk.gov.in/Metadata/api/metadata/Districtlist';
$apiData = new stdClass();

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => $apiUrl,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 60,
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => 'POST',
    CURLOPT_POSTFIELDS => json_encode($apiData),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/json'
    ],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false
]);

$response = curl_exec($curl);
$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
$error = curl_error($curl);
curl_close($curl);

if ($error) {
    echo "<div class='alert alert-danger' style='margin:20px;'><h4>Error connecting to District API:</h4> " . htmlspecialchars($error) . "</div>";
    echo "<p style='margin:20px;'><a href='../District.php' class='btn btn-default'>Back to Districts</a></p>";
    require('Fullui.php');
    exit();
}
if ($httpCode !== 200) {
    echo "<div class='alert alert-danger' style='margin:20px;'><h4>District API returned error status:</h4> " . htmlspecialchars($httpCode) . "</div>";
    echo "<p style='margin:20px;'><a href='../District.php' class='btn btn-default'>Back to Districts</a></p>";
    require('Fullui.php');
    exit();
}

$apiResponse = json_decode($response, true);
if (!$apiResponse || !is_array($apiResponse)) {
    echo "<div class='alert alert-danger' style='margin:20px;'><h4>Invalid API response or API returned error.</h4></div>";
    echo "<p style='margin:20px;'><a href='../District.php' class='btn btn-default'>Back to Districts</a></p>";
    require('Fullui.php');
    exit();
}

$districtsData = $apiResponse['districtlist'] ?? $apiResponse['data'] ?? $apiResponse['lstDistricts'] ?? null;
if (empty($districtsData)) {
    echo "<div class='alert alert-warning' style='margin:20px;'><h4>No districts data found in API response.</h4></div>";
    echo "<p style='margin:20px;'><a href='../District.php' class='btn btn-default'>Back to Districts</a></p>";
    require('Fullui.php');
    exit();
}

// Clear existing districts before pushing fresh data to prevent duplicates
mysqli_query($con, "TRUNCATE TABLE districts");

$insertedCount = 0;
$errorCount = 0;
$processedNames = [];

foreach ($districtsData as $data) {
    try {
        $districtName = $data['district_name'] ?? $data['District'] ?? $data['name'] ?? '';
        $districtCode = $data['district_code'] ?? $data['Id'] ?? $data['id'] ?? uniqid();

        if (empty($districtName)) {
            $errorCount++;
            continue;
        }

        $formattedName = formatDistrict($districtName);
        if (empty($formattedName) || in_array($formattedName, $processedNames)) {
            continue;
        }
        $processedNames[] = $formattedName;

        $district = new District;
        $district->setId(!empty($districtCode) ? (string)$districtCode : uniqid());
        $district->setName($formattedName);

        $insertQuery = $district->insert($district);
        if (mysqli_query($con, $insertQuery)) {
            $insertedCount++;
            writeLog("User -> " . ($_SESSION['user'] ?? 'SYSTEM') .
                " | District loaded from API -> " . $formattedName);
        } else {
            $errorCount++;
        }

    } catch (Exception $e) {
        $errorCount++;
        continue;
    }
}

mysqli_close($con);

// Summary display
echo "<div style='font-family:sans-serif; margin:30px;'>";
echo "<h3>Data Load Complete</h3>";
echo "<pre style='font-size:14px; background:#f5f5f5; padding:15px; border-radius:5px;'>";
echo "-------------------------\n";
echo "New records inserted : $insertedCount\n";
echo "Records with errors  : $errorCount\n";
echo "-------------------------\n";
echo "Source: Districtlist API (epos.uk.gov.in)\n";
echo "</pre>";
echo "<p>Redirecting to Districts page in 3 seconds...</p>";
echo "<p><a href='../District.php' class='btn btn-primary'>Back to Districts</a></p>";
echo "</div>";

// Redirect to District page after completion
echo "<script type='text/javascript'>";
echo "setTimeout(function() {";
echo "window.location.href = '../District.php';";
echo "}, 3000);";
echo "</script>";

require('Fullui.php');
?>
