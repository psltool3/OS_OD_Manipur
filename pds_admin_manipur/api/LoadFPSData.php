<?php
// Disable timeouts (can run for several minutes)
@set_time_limit(0);
@ini_set('max_execution_time', '0');
@ini_set('memory_limit', '1024M');

require('../util/Connection.php');
require('../structures/FPS.php');
require('../util/SessionFunction.php');
require('../util/SessionCheck.php');
require('../util/Logger.php');
require('../util/Security.php');
require('Header.php');

function formatName($name)
{
    if (!$name) return '';
    $name = preg_replace('/[^a-zA-Z0-9\s_\-\.]/', '', $name);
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
    
    return strtoupper(trim(preg_replace('/[^a-zA-Z\s]/', '', $district)));
}

function isValidCoordinate($value, $type)
{
    if ($value === null || $value === '')
        return false;
    if (!is_numeric($value))
        return false;
    $v = (float) $value;
    return $type === 'latitude' ? ($v > 0 && $v < 40) : ($v > 65 && $v < 100);
}

// Current month & year (send as strings to match API requirement)
$currentMonth = (string) date('n');
$currentYear = (string) date('Y');

$apiData = [
    'month' => $currentMonth,
    'year' => $currentYear
];

// Uttarakhand API endpoint
$apiUrl = 'https://epos.mn.gov.in/Metadata/api/metadata/shopwidemetadatanew';

// Initialize cURL (higher timeout because response size is 2MB+)
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => $apiUrl,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 240,
    CURLOPT_CONNECTTIMEOUT => 30,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => 'POST',
    CURLOPT_POSTFIELDS => json_encode($apiData),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/json'
    ],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
    CURLOPT_PROXY => ''
]);

$response = curl_exec($curl);
$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
$error = curl_error($curl);
curl_close($curl);

if ($error) {
    echo "<div class='alert alert-danger' style='margin:20px;'><h4>Error connecting to API:</h4> " . htmlspecialchars($error) . "</div>";
    echo "<p style='margin:20px;'><a href='../FPS.php' class='btn btn-default'>Back to FPS</a></p>";
    require('Fullui.php');
    exit();
}
if ($httpCode !== 200) {
    echo "<div class='alert alert-danger' style='margin:20px;'><h4>API returned error code:</h4> " . htmlspecialchars($httpCode) . "</div>";
    echo "<p style='margin:20px;'><a href='../FPS.php' class='btn btn-default'>Back to FPS</a></p>";
    require('Fullui.php');
    exit();
}

$apiResponse = json_decode($response, true);
if (!$apiResponse || !is_array($apiResponse)) {
    echo "<div class='alert alert-danger' style='margin:20px;'><h4>Invalid API response or API returned error.</h4></div>";
    echo "<p style='margin:20px;'><a href='../FPS.php' class='btn btn-default'>Back to FPS</a></p>";
    require('Fullui.php');
    exit();
}

// Check for status error code if present (e.g. 404 No Data Found)
if (isset($apiResponse['status']) && (string)$apiResponse['status'] !== '200') {
    echo "<div class='alert alert-danger' style='margin:20px;'><h4>API returned error status:</h4> " . htmlspecialchars($apiResponse['status']) . " - " . htmlspecialchars($apiResponse['message'] ?? 'Unknown error') . "</div>";
    echo "<p style='margin:20px;'><a href='../FPS.php' class='btn btn-default'>Back to FPS</a></p>";
    require('Fullui.php');
    exit();
}

// Check for old format error code if present
if (isset($apiResponse['rep_code']) && $apiResponse['rep_code'] !== '200') {
    echo "<div class='alert alert-danger' style='margin:20px;'><h4>API returned error code:</h4> " . htmlspecialchars($apiResponse['rep_code']) . "</div>";
    echo "<p style='margin:20px;'><a href='../FPS.php' class='btn btn-default'>Back to FPS</a></p>";
    require('Fullui.php');
    exit();
}

// Support details, data, and direct array response formats
if (isset($apiResponse['data']) && is_array($apiResponse['data'])) {
    $fpsData = $apiResponse['data'];
} elseif (isset($apiResponse['details']) && is_array($apiResponse['details'])) {
    $fpsData = $apiResponse['details'];
} else {
    $fpsData = $apiResponse; // Direct array response
}

if (empty($fpsData)) {
    echo "<div class='alert alert-warning' style='margin:20px;'><h4>No FPS data found for $currentMonth/$currentYear.</h4></div>";
    echo "<p style='margin:20px;'><a href='../FPS.php' class='btn btn-default'>Back to FPS</a></p>";
    require('Fullui.php');
    exit();
}

// Clear existing data before pushing fresh data to prevent duplicates
mysqli_query($con, "TRUNCATE TABLE fps");

$insertedCount = 0;
$errorCount = 0;

mysqli_autocommit($con, false);

foreach ($fpsData as $data) {
    try {
        if (empty($data['id']) || empty($data['name']) || empty($data['district'])) {
            $errorCount++;
            continue;
        }

        $fps = new FPS;
        $districtFormatted = formatDistrict($data['district'] ?? '');
        $fps->setDistrict(mysqli_real_escape_string($con, $districtFormatted));

        $nameFormatted = formatName($data['name'] ?? '');
        $fps->setName(mysqli_real_escape_string($con, $nameFormatted));

        $fps->setId(mysqli_real_escape_string($con, $data['id'] ?? ''));
        $fps->setType(mysqli_real_escape_string($con, $data['type'] ?? 'Normal FPS'));

        $latVal = (float)($data['latitude'] ?? 0);
        $lngVal = (float)($data['longitude'] ?? 0);
        $fps->setLatitude($latVal);
        $fps->setLongitude($lngVal);

        $wheatDemand = 0;
        $riceDemand = 0;
        $friceDemand = 0;

        if (isset($data['demands']) && is_array($data['demands'])) {
            foreach ($data['demands'] as $d) {
                $commodity = trim($d['commodity'] ?? '');
                $demandVal = (float)($d['demand'] ?? 0);
                if (stripos($commodity, 'Wheat') !== false) {
                    $wheatDemand = $demandVal;
                } elseif (stripos($commodity, 'FRice') !== false || stripos($commodity, 'frice') !== false) {
                    $friceDemand = $demandVal;
                } elseif (stripos($commodity, 'Rice') !== false) {
                    $riceDemand = $demandVal;
                }
            }
        } else {
            $wheatDemand = (float)($data['demand'] ?? 0);
            $riceDemand = (float)($data['demand_rice'] ?? 0);
            $friceDemand = (float)($data['demand_frice'] ?? 0);
        }

        $fps->setDemand($wheatDemand);
        $fps->setDemandrice($riceDemand);
        $fps->setDemandfrice($friceDemand);
        $fps->setUniqueid(substr(uniqid("FPS_"), 0, 15));

        $isLatValid = isValidCoordinate($latVal, 'latitude');
        $isLngValid = isValidCoordinate($lngVal, 'longitude');
        $isDemandValid = (is_numeric($wheatDemand) && (float)$wheatDemand >= 0) &&
                         (is_numeric($riceDemand) && (float)$riceDemand >= 0) &&
                         (is_numeric($friceDemand) && (float)$friceDemand >= 0);

        if (!$isLatValid || !$isLngValid || !$isDemandValid) {
            $isActive = '0';
        } else {
            $isActive = (isset($data['active']) && (string)$data['active'] === '0') ? '0' : '1';
        }
        $fps->setActive($isActive);

        $insertQuery = $fps->insert($fps);
        if (mysqli_query($con, $insertQuery)) {
            $insertedCount++;
        } else {
            $errorCount++;
        }

    } catch (Exception $e) {
        $errorCount++;
        continue;
    }
}

mysqli_commit($con);
mysqli_autocommit($con, true);
mysqli_close($con);

writeLog("User -> " . (isset($_SESSION['user']) ? $_SESSION['user'] : 'SYSTEM') . " | FPS loaded from API -> Total Inserted: $insertedCount | Errors: $errorCount");

?>
<div class="row" style="margin: 20px;">
    <div class="col-md-8 col-md-offset-2">
        <div class="panel panel-default" style="box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <div class="panel-heading" style="background-color: #95b75d; color: white;">
                <h3 class="panel-title" style="color: white; font-weight: bold;"><i class="fa fa-check-circle"></i> Data Load Complete</h3>
            </div>
            <div class="panel-body">
                <table class="table table-bordered">
                    <tr>
                        <th style="width: 50%;">New records inserted</th>
                        <td style="color: green; font-weight: bold;"><?php echo $insertedCount; ?></td>
                    </tr>
                    <tr>
                        <th>Records with errors</th>
                        <td style="color: red; font-weight: bold;"><?php echo $errorCount; ?></td>
                    </tr>
                    <tr>
                        <th>Source</th>
                        <td>epos.uk.gov.in / shopwidemetadatanew</td>
                    </tr>
                    <tr>
                        <th>Period</th>
                        <td><?php echo date('F Y'); ?></td>
                    </tr>
                </table>
                <div class="alert alert-info" style="margin-top: 15px;">
                    <i class="fa fa-spinner fa-spin"></i> Redirecting to FPS page in 3 seconds...
                </div>
                <a href="../FPS.php" class="btn btn-primary pull-right">Go to FPS Page Now</a>
            </div>
        </div>
    </div>
</div>

<script type='text/javascript'>
setTimeout(function() {
    window.location.href = '../FPS.php';
}, 3000);
</script>

<?php
require('Fullui.php');
?>
