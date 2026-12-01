<?php
require('../util/Connection.php');
require('../util/SessionFunction.php');
require('../structures/Login.php');

if(!SessionCheck()){
	return;
}

$query = "SELECT * FROM optimised_table ORDER BY last_updated DESC LIMIT 1";
$result = mysqli_query($con,$query);
$response = array();
$id = "";
$rolled_out = "0";
while($row = mysqli_fetch_array($result))
{
	$id= $row["id"];
	$rolled_out = isset($row["rolled_out"]) ? $row["rolled_out"] : "0";
}

$tablename = "optimiseddata_".$id;

$district = $_SESSION['district_district'];
$reviewed = "";
$approved = "";
$from_id = "";
$to_id = "";
$data = array();
$warehouse = array();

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

$use_snapshot_wh = ($wh_check && mysqli_num_rows($wh_check) > 0);
$wh_source_table = $use_snapshot_wh ? $warehouse_table : "warehouse";

$query_warehouse = "SELECT * from " . $wh_source_table . " WHERE district='$district' AND active='1'";
$result_warehouse = mysqli_query($con, $query_warehouse);
if (!$result_warehouse) {
	$result_warehouse = mysqli_query($con, "SELECT * from " . $wh_source_table . " WHERE district='$district'");
}
while($result_warehouse && $row_warehouse = mysqli_fetch_array($result_warehouse)){
	$warehouse[] = $row_warehouse;
}

if($rolled_out != "1"){
	$resultarray = [];
	$resultarray["data"] = array();
	$resultarray["warehouse"] = $warehouse;
	echo json_encode($resultarray);
	exit;
}


if(isset($_POST['fromid'])){
	$from_id = $_POST['fromid'];
}

if(isset($_POST['toid'])){
	$to_id = $_POST['toid'];
}

if(isset($_POST['approved'])){
	$approved = $_POST['approved'];
}

if(isset($_POST['reviewed'])){
	$reviewed = $_POST['reviewed'];
}



$query = "SELECT * FROM " . $tablename . " WHERE to_district='$district'";
if($reviewed=="reviewed"){
	$query = "SELECT * FROM ".$tablename." WHERE approve_district='yes' AND to_district='$district'";
}
else if($reviewed=="notreviewed"){
	$query = "SELECT * FROM ".$tablename." WHERE (approve_district = '' OR approve_district IS NULL) AND to_district='$district'";
}

if($approved=="approved"){
	$query = "SELECT * FROM ".$tablename." WHERE approve_admin='yes' AND to_district='$district'";
}
else if($approved=="notapproved"){
	$query = "SELECT * FROM ".$tablename." WHERE (approve_admin='no' or approve_admin IS NULL) AND to_district='$district'";
}
if($from_id!=""){
	$query = "SELECT * FROM ".$tablename." WHERE to_district='$district' AND from_id='$from_id'";
	if($reviewed=="reviewed"){
		$query = "SELECT * FROM ".$tablename." WHERE approve_district='yes' AND to_district='$district' AND from_id='$from_id'";
	}
	else if($reviewed=="notreviewed"){
		$query = "SELECT * FROM ".$tablename." WHERE (approve_district = '' OR approve_district IS NULL) AND to_district='$district' AND from_id='$from_id'";
	}

	if($approved=="approved"){
		$query = "SELECT * FROM ".$tablename." WHERE approve_admin='yes' AND to_district='$district' AND from_id='$from_id'";
	}
	else if($approved=="notapproved"){
		$query = "SELECT * FROM ".$tablename." WHERE (approve_admin='no' or approve_admin IS NULL) AND to_district='$district' AND from_id='$from_id'";
	}
}
if($to_id!=""){
	$query = "SELECT * FROM ".$tablename." WHERE to_district='$district' AND to_id='$to_id'";
	if($reviewed=="reviewed"){
		$query = "SELECT * FROM ".$tablename." WHERE approve_district='yes' AND to_district='$district' AND to_id='$to_id'";
	}
	else if($reviewed=="notreviewed"){
		$query = "SELECT * FROM ".$tablename." WHERE (approve_district = '' OR approve_district IS NULL) AND to_district='$district' AND to_id='$to_id'";
	}

	if($approved=="approved"){
		$query = "SELECT * FROM ".$tablename." WHERE approve_admin='yes' AND to_district='$district' AND to_id='$to_id'";
	}
	else if($approved=="notapproved"){
		$query = "SELECT * FROM ".$tablename." WHERE (approve_admin='no' or approve_admin IS NULL) AND to_district='$district' AND to_id='$to_id'";
	}
}
if($to_id!="" and $from_id!=""){
	$query = "SELECT * FROM ".$tablename." WHERE to_district='$district' AND to_id='$to_id' AND from_id='$from_id'";
	if($reviewed=="reviewed"){
		$query = "SELECT * FROM ".$tablename." WHERE approve_district='yes' AND to_district='$district' AND to_id='$to_id' AND from_id='$from_id'";
	}
	else if($reviewed=="notreviewed"){
		$query = "SELECT * FROM ".$tablename." WHERE (approve_district = '' OR approve_district IS NULL) AND to_district='$district' AND to_id='$to_id' AND from_id='$from_id'";
	}

	if($approved=="approved"){
		$query = "SELECT * FROM ".$tablename." WHERE approve_admin='yes' AND to_district='$district' AND to_id='$to_id' AND from_id='$from_id'";
	}
	else if($approved=="notapproved"){
		$query = "SELECT * FROM ".$tablename." WHERE (approve_admin='no' or approve_admin IS NULL) AND to_district='$district' AND to_id='$to_id' AND from_id='$from_id' ";
	}
}

$result = mysqli_query($con,$query);
while($row = mysqli_fetch_array($result))
{
	$data[] = $row;
}

$resultarray = [];
if($data==null){
	$data = array();
}
$resultarray["data"] = $data;
$resultarray["warehouse"] = $warehouse;
echo json_encode($resultarray);

?>