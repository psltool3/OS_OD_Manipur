<?php
require('../util/Connection.php');
require('../util/SessionCheck.php');
require('Header.php');
require('../util/Logger.php');
ini_set('max_input_vars', 23000000000000);
ini_set('memory_limit', '4G');
set_time_limit(300); // Set to 300 seconds (5 minutes), or 0 for no limit

//echo json_encode($_POST);

$query = "SELECT * FROM optimised_table ORDER BY last_updated DESC LIMIT 1";
$result = mysqli_query($con,$query);
$response = array();
$id = "";
while($row = mysqli_fetch_array($result))
{
	$id= $row["id"];
}

$tablename = "optimiseddata_".$id;
echo $tablename;
echo "</br>";
foreach ($_POST as $key => $value) {
	echo $value;
	echo "</br>";
	if (substr($key, -8) === '_approve'){
		$parts = explode("_", $key,3);
		$fromid = $parts[0];
		$toid = $parts[1];
		$commodity = $parts[2];
		$toid = str_replace('_', '.', $toid);
		$commodity = str_replace('_', '.', $commodity);
		$commodity = str_replace('.bool', '', $commodity);
		if($value=="yes"){
			$query = "UPDATE " . $tablename . " SET district_change_approve='yes' WHERE from_id='$fromid' AND to_id='$toid' AND commodity='$commodity'";
			writeLog("User ->" ." Save Data | approve district change yes ->". $_SESSION['user'] . "| " . $fromid . " - " . $toid . " - ". $commodity);
		}
		else if($value=="no"){
			$query = "UPDATE " . $tablename . " SET district_change_approve='no' WHERE from_id='$fromid' AND to_id='$toid' AND commodity='$commodity'";
			writeLog("User ->" ." Save Data | approve district change no ->". $_SESSION['user'] . "| " . $fromid . " - " . $toid . " - ". $commodity);
		}
		mysqli_query($con,$query);
		echo $query;
	}	
	if (substr($key, -11) === '_iddistance' or substr($key, -9) === '_idreason' or substr($key, -8) === '_approve' or $value===""){
		continue;
	}
	$parts = explode("_", $key,3);
	$fromid = $parts[0];
	$toid = $parts[1];
	$commodity = $parts[2];
	$toid = str_replace('_', '.', $toid);
	$commodity = str_replace('_', '.', $commodity);
	$commodity = str_replace(array('.bool', '_bool'), '', $commodity);
	if($value=="yes"){
		$query = "UPDATE " . $tablename . " SET approve_admin='yes', district_change_approve='yes' WHERE from_id='$fromid' AND to_id='$toid' AND commodity='$commodity'";
		writeLog("User ->" ." Save Data | approve admin change yes ->". $_SESSION['user'] . "| " . $fromid . " - " . $toid . " - ". $commodity);
	}
	else if($value=="same"){
		$query = "UPDATE " . $tablename . " SET approve_admin='yes', district_change_approve='no', new_id_admin=NULL, new_name_admin=NULL, new_distance_admin=NULL, reason_admin=NULL WHERE from_id='$fromid' AND to_id='$toid' AND commodity='$commodity'";
		writeLog("User ->" ." Save Data | approve admin change same (keep system generated) ->". $_SESSION['user'] . "| " . $fromid . " - " . $toid . " - ". $commodity);
	}
	else if($value=="no"){
		// this case will not fall as we have check for this in js
		$query = "UPDATE " . $tablename . " SET approve_admin='', new_id_admin='' WHERE from_id='$fromid' AND to_id='$toid' AND commodity='$commodity'";
	}
	else if($value==""){
		$query = "";
		//$query = "UPDATE " . $tablename . " SET approve_admin='', new_id_admin='' WHERE from_id='$fromid' AND to_id='$toid' AND commodity='$commodity'";
	}
	else{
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
			$result_name = mysqli_query($con, "SELECT name FROM " . $warehouse_table . " WHERE id='$value'");
			if ($result_name && mysqli_num_rows($result_name) > 0) {
				$row_name = mysqli_fetch_assoc($result_name);
				$name = $row_name['name'];
			}
		}
		if ($name === "") {
			$query_name = "SELECT name FROM warehouse WHERE id='$value'";
			$result_name = mysqli_query($con,$query_name);
			if ($result_name && mysqli_num_rows($result_name) > 0) {
				$row_name = mysqli_fetch_assoc($result_name);
				$name = $row_name['name'];
			}
		}
		$reason = $_POST[$key."_idreason"];
		$distance = $_POST[$key."_iddistance"];
		$query = "UPDATE " . $tablename . " SET new_id_admin='$value', new_name_admin='$name', approve_admin='no', district_change_approve='no', new_distance_admin='$distance', reason_admin='$reason' WHERE from_id='$fromid' AND to_id='$toid' AND commodity='$commodity'";
		writeLog("User ->" ." Save Data | approve district change id ->". $_SESSION['user'] . "| " . $fromid . " - " . $toid . "| " . $value);
	}
	mysqli_query($con,$query);
}
mysqli_close($con);

echo "<script>window.location.href = '../OptimisedData.php';</script>";

?>
<?php require('Fullui.php');  ?>