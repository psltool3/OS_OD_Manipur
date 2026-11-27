<?php
// Disable timeouts (can run for several minutes)
@set_time_limit(0);
@ini_set('max_execution_time', '0');
@ini_set('memory_limit', '1024M');

require('../util/Connection.php');
require('../structures/Warehouse.php');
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

// Uttarakhand Warehouse API endpoint
$apiUrl = 'https://epos.mn.gov.in/Metadata/api/metadata/mlswidemetadatanew';

// Build list of months to try: if user passed month/year, prioritize it;
// otherwise try previous months (as current month has no data yet on epos)
$monthsToTry = [];
if (isset($_GET['month']) && isset($_GET['year'])) {
    $monthsToTry[] = [
        'month' => str_pad((string)$_GET['month'], 2, '0', STR_PAD_LEFT),
        'year'  => (string)$_GET['year']
    ];
}

$prevMonth = date('m', strtotime('-1 month'));
$prevYear  = date('Y', strtotime('-1 month'));
$prevMonth2 = date('m', strtotime('-2 months'));
$prevYear2  = date('Y', strtotime('-2 months'));

$defaultCandidates = [
    ['month' => '09', 'year' => '2026'],
    ['month' => $prevMonth, 'year' => $prevYear],
    ['month' => $prevMonth2, 'year' => $prevYear2],
    ['month' => date('m'), 'year' => date('Y')]
];

foreach ($defaultCandidates as $cand) {
    $found = false;
    foreach ($monthsToTry as $m) {
        if ($m['month'] === $cand['month'] && $m['year'] === $cand['year']) {
            $found = true;
            break;
        }
    }
    if (!$found) {
        $monthsToTry[] = $cand;
    }
}

$warehouseData = [];
$loadedMonth = '';
$loadedYear = '';
$lastError = '';

foreach ($monthsToTry as $candidate) {
    $mVal = $candidate['month'];
    $yVal = $candidate['year'];

    $apiData = [
        'month' => $mVal,
        'year'  => $yVal
    ];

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
    $err = curl_error($curl);
    curl_close($curl);

    if ($err) {
        $lastError = "Connection error: " . $err;
        continue;
    }

    if ($httpCode !== 200) {
        $lastError = "HTTP error code: " . $httpCode;
        continue;
    }

    $apiResponse = json_decode($response, true);
    if (!$apiResponse || !is_array($apiResponse)) {
        $lastError = "Invalid JSON response";
        continue;
    }

    if (isset($apiResponse['status']) && (string)$apiResponse['status'] !== '200') {
        $lastError = "API status: " . ($apiResponse['status'] ?? '') . " - " . ($apiResponse['message'] ?? '');
        continue;
    }

    if (isset($apiResponse['data']) && is_array($apiResponse['data']) && count($apiResponse['data']) > 0) {
        $warehouseData = $apiResponse['data'];
        $loadedMonth = $mVal;
        $loadedYear = $yVal;
        break;
    } elseif (isset($apiResponse['details']) && is_array($apiResponse['details']) && count($apiResponse['details']) > 0) {
        $warehouseData = $apiResponse['details'];
        $loadedMonth = $mVal;
        $loadedYear = $yVal;
        break;
    }
}

if (empty($warehouseData)) {
    echo "<div class='alert alert-warning' style='margin:20px;'><h4>No Warehouse data found from API.</h4><p>" . htmlspecialchars($lastError) . "</p></div>";
    echo "<p style='margin:20px;'><a href='../Warehouse.php' class='btn btn-default'>Back to Warehouse</a></p>";
    require('Fullui.php');
    exit();
}

// Backup existing warehouse properties to preserve storage, warehousetype, type when API returns 'NA'
$existingWarehouses = [];
$resExisting = mysqli_query($con, "SELECT id, name, storage, warehousetype, type FROM warehouse");
if ($resExisting) {
    while ($rowEx = mysqli_fetch_assoc($resExisting)) {
        $idKey = (string)$rowEx['id'];
        $existingWarehouses[$idKey] = $rowEx;
    }
}

// Clear existing data before pushing fresh data to prevent duplicates
mysqli_query($con, "TRUNCATE TABLE warehouse");

$insertedCount = 0;
$errorCount = 0;

mysqli_autocommit($con, false);

foreach ($warehouseData as $data) {
    try {
        if (empty($data['id']) || empty($data['name']) || empty($data['district'])) {
            $errorCount++;
            continue;
        }

        $warehouse = new Warehouse;

        $districtFormatted = formatDistrict($data['district'] ?? '');
        $warehouse->setDistrict(mysqli_real_escape_string($con, $districtFormatted));

        $nameFormatted = formatName($data['name'] ?? '');
        $warehouse->setName(mysqli_real_escape_string($con, $nameFormatted));

        $idRaw = trim((string)($data['id'] ?? ''));
        // Trim leading zeros if purely numeric (e.g. 0513002 -> 513002 to match DB and Leg1/Leg2 routing IDs)
        $idFormatted = preg_match('/^0\d+$/', $idRaw) ? ltrim($idRaw, '0') : $idRaw;
        if ($idFormatted === '') {
            $idFormatted = $idRaw;
        }
        $warehouse->setId(mysqli_real_escape_string($con, $idFormatted));

        // Preserve or assign warehousetype (BG, IG, FCI)
        $warehousetype = '';
        if (isset($existingWarehouses[$idFormatted]['warehousetype']) && !empty($existingWarehouses[$idFormatted]['warehousetype'])) {
            $warehousetype = $existingWarehouses[$idFormatted]['warehousetype'];
        } elseif (isset($existingWarehouses[$idRaw]['warehousetype']) && !empty($existingWarehouses[$idRaw]['warehousetype'])) {
            $warehousetype = $existingWarehouses[$idRaw]['warehousetype'];
        } else {
            if (stripos($nameFormatted, 'BG_') !== false || stripos($nameFormatted, 'BUFFER') !== false) {
                $warehousetype = 'BG';
            } else {
                $warehousetype = 'IG';
            }
        }
        $warehouse->setWarehousetype(mysqli_real_escape_string($con, $warehousetype));

        // Preserve or assign type (Motorable, Non-Motorable)
        $type = 'Motorable';
        if (isset($existingWarehouses[$idFormatted]['type']) && !empty($existingWarehouses[$idFormatted]['type'])) {
            $type = $existingWarehouses[$idFormatted]['type'];
        } elseif (isset($existingWarehouses[$idRaw]['type']) && !empty($existingWarehouses[$idRaw]['type'])) {
            $type = $existingWarehouses[$idRaw]['type'];
        } elseif (!empty($data['type']) && in_array(strtolower($data['type']), ['motorable', 'non-motorable'])) {
            $type = ucfirst(strtolower($data['type']));
        }
        $warehouse->setType(mysqli_real_escape_string($con, $type));

        $latVal = (float)($data['latitude'] ?? 0);
        $lngVal = (float)($data['longitude'] ?? 0);
        $warehouse->setLatitude($latVal);
        $warehouse->setLongitude($lngVal);

        // Storage: if numeric use it; if 'NA', preserve from existing DB; else default 0
        $storageVal = 0;
        if (isset($data['storage']) && is_numeric($data['storage']) && (float)$data['storage'] >= 0) {
            $storageVal = (float)$data['storage'];
        } elseif (isset($existingWarehouses[$idFormatted]['storage']) && is_numeric($existingWarehouses[$idFormatted]['storage'])) {
            $storageVal = (float)$existingWarehouses[$idFormatted]['storage'];
        } elseif (isset($existingWarehouses[$idRaw]['storage']) && is_numeric($existingWarehouses[$idRaw]['storage'])) {
            $storageVal = (float)$existingWarehouses[$idRaw]['storage'];
        }
        $warehouse->setStorage($storageVal);

        // Parse inventories: Wheat/Rice and FRice
        $invRice = 0;
        $invFrice = 0;
        if (isset($data['inventories']) && is_array($data['inventories'])) {
            foreach ($data['inventories'] as $inv) {
                $comm = trim($inv['commodity'] ?? '');
                $val = (float)($inv['inventory'] ?? 0);
                if (stripos($comm, 'FRice') !== false) {
                    $invFrice = $val;
                } elseif (stripos($comm, 'Rice') !== false) {
                    $invRice = $val;
                } elseif (stripos($comm, 'Wheat') !== false) {
                    if ($invRice == 0) {
                        $invRice = $val;
                    }
                }
            }
        } else {
            $invRice = (float)($data['inventory'] ?? $data['inventory_rice'] ?? 0);
            $invFrice = (float)($data['inventory_frice'] ?? 0);
        }

        $warehouse->setInventory($invRice);
        $warehouse->setInventoryFrice($invFrice);
        $warehouse->setUniqueid(substr(uniqid("WH_"), 0, 15));

        // Coordinate and numerical validity checks (matching FPS and Warehouse.php)
        $isLatValid = isValidCoordinate($latVal, 'latitude');
        $isLngValid = isValidCoordinate($lngVal, 'longitude');
        $isStorageValid = (is_numeric($storageVal) && (float)$storageVal >= 0);
        $isInvRiceValid = (is_numeric($invRice) && (float)$invRice >= 0);
        $isInvFriceValid = (is_numeric($invFrice) && (float)$invFrice >= 0);

        if (!$isLatValid || !$isLngValid || !$isStorageValid || !$isInvRiceValid || !$isInvFriceValid) {
            $isActive = '0';
        } else {
            $isActive = (isset($data['active']) && (string)$data['active'] === '0') ? '0' : '1';
        }
        $warehouse->setActive($isActive);

        $insertQuery = $warehouse->insert($warehouse);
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

writeLog("User -> " . (isset($_SESSION['user']) ? $_SESSION['user'] : 'SYSTEM') . " | Warehouse loaded from API ($loadedMonth/$loadedYear) -> Total Inserted: $insertedCount | Errors: $errorCount");

?>
<div class="row" style="margin: 20px;">
    <div class="col-md-8 col-md-offset-2">
        <div class="panel panel-default" style="box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <div class="panel-heading" style="background-color: #95b75d; color: white;">
                <h3 class="panel-title" style="color: white; font-weight: bold;"><i class="fa fa-check-circle"></i> Warehouse Data Load Complete</h3>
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
                        <td>epos.uk.gov.in / mlswidemetadatanew</td>
                    </tr>
                    <tr>
                        <th>Period</th>
                        <td><?php echo date('F Y', strtotime("$loadedYear-$loadedMonth-01")); ?> (<?php echo "$loadedMonth/$loadedYear"; ?>)</td>
                    </tr>
                </table>
                <div class="alert alert-info" style="margin-top: 15px;">
                    <i class="fa fa-spinner fa-spin"></i> Redirecting to Warehouse page in 3 seconds...
                </div>
                <a href="../Warehouse.php" class="btn btn-primary pull-right">Go to Warehouse Page Now</a>
            </div>
        </div>
    </div>
</div>

<script type='text/javascript'>
setTimeout(function() {
    window.location.href = '../Warehouse.php';
}, 3000);
</script>

<?php
require('Fullui.php');
?>
