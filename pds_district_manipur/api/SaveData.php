<?php
require('../util/Connection.php');
require('../util/SessionCheck.php');
require('../util/Logger.php');

require('Header.php');

set_time_limit(300); // Set to 300 seconds (5 minutes), or 0 for no limit


$query = "SELECT * FROM optimised_table ORDER BY last_updated DESC LIMIT 1";
$result = mysqli_query($con,$query);
$response = array();
$id = "";
while($row = mysqli_fetch_array($result))
{
	$id= $row["id"];
}


$tablename = "optimiseddata_".$id;

if (!empty($id)) {
	$col_res = mysqli_query($con, "SHOW COLUMNS FROM `" . $tablename . "` LIKE 'new_name_district'");
	if ($col_res && $col_row = mysqli_fetch_assoc($col_res)) {
		$col_type = strtolower($col_row['Type']);
		if (preg_match('/^var?char\((\d+)\)/', $col_type, $m) && (int)$m[1] < 255) {
			mysqli_query($con, "ALTER TABLE `" . $tablename . "` MODIFY COLUMN `new_name_district` VARCHAR(255) DEFAULT NULL");
		}
	}
}

foreach ($_POST as $key => $value) {
	if (substr($key, -11) === '_iddistance' or substr($key, -9) === '_idreason' or $value===""){
		continue;
	}
	$parts = explode("_", $key,3);
	$fromid = mysqli_real_escape_string($con, $parts[0]);
	$toid = mysqli_real_escape_string($con, str_replace('_', '.', $parts[1]));
	$commodity = mysqli_real_escape_string($con, str_replace('_', '.', isset($parts[2]) ? $parts[2] : ''));
	if($value=="yes"){
		$query = "UPDATE " . $tablename . " SET approve_district='yes' WHERE from_id='$fromid' AND to_id='$toid' AND commodity='$commodity'";
		writeLog("District User ->" ." Save Data | approve district change yes ->". $_SESSION['district_user'] . "| " . $fromid . " - " . $toid . " - " . $commodity);
	}
	else if($value=="no"){
		$query = "UPDATE " . $tablename . " SET approve_district='', new_id_district='' WHERE from_id='$fromid' AND to_id='$toid' AND commodity='$toid'";
		$filteredPost = $_POST;
		unset($filteredPost['username'], $filteredPost['password']);
		writeLog("District User ->" ." Save Data | approve district change no ->". $_SESSION['district_user'] . "| " . $fromid . " - " . $toid . " - " . $commodity);
	}
	else{
		$value_escaped = mysqli_real_escape_string($con, $value);
		$warehouse_table = "warehouse_" . $id;
		$wh_check = !empty($id) ? mysqli_query($con, "SHOW TABLES LIKE '$warehouse_table'") : false;
		if ((!$wh_check || mysqli_num_rows($wh_check) == 0) && !empty($id)) {
			$lower_wh_table = "warehouse_" . strtolower($id);
			$wh_check_lower = mysqli_query($con, "SHOW TABLES LIKE '$lower_wh_table'");
			if ($wh_check_lower && mysqli_num_rows($wh_check_lower) > 0) {
				$warehouse_table = $lower_wh_table;
				$wh_check = $wh_check_lower;
			}
		}
		$name = "";
		if ($wh_check && mysqli_num_rows($wh_check) > 0) {
			$result_name = mysqli_query($con, "SELECT name FROM " . $warehouse_table . " WHERE id='$value_escaped'");
			if ($result_name && mysqli_num_rows($result_name) > 0) {
				$row_name = mysqli_fetch_assoc($result_name);
				$name = $row_name['name'];
			}
		}
		if ($name === "") {
			$query_name = "SELECT name FROM warehouse WHERE id='$value_escaped'";
			$result_name = mysqli_query($con,$query_name);
			if ($result_name && mysqli_num_rows($result_name) > 0) {
				$row_name = mysqli_fetch_assoc($result_name);
				$name = $row_name['name'];
			}
		}
		$name_escaped = mysqli_real_escape_string($con, $name);
		$reason_escaped = mysqli_real_escape_string($con, isset($_POST[$key."_idreason"]) ? $_POST[$key."_idreason"] : '');
		$distance_escaped = mysqli_real_escape_string($con, isset($_POST[$key."_iddistance"]) ? $_POST[$key."_iddistance"] : '');
		$query = "UPDATE " . $tablename . " SET new_id_district='$value_escaped', new_name_district='$name_escaped', approve_district='yes', new_distance_district='$distance_escaped', reason_district='$reason_escaped' WHERE from_id='$fromid' AND to_id='$toid'";
		
		writeLog("District User ->" ." Save Data | district user change id ->". $_SESSION['district_user'] . "| " . $fromid . " - " . $toid .  " - " . $commodity . "| " . $value);
		
	}
	mysqli_query($con,$query);
}
mysqli_close($con);

echo "<script>window.location.href = '../Home.php';</script>";
?>
<?php require('Fullui.php');  ?>