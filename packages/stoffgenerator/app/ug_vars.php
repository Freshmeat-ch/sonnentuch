<?php
session_start();
$language = $_SESSION["language"];
if(strval($language) == "") $language = "de";
if(isset($_GET["multi"])){
	$paramaterset = json_decode($_GET["multi"]);
	foreach($paramaterset as $k=>$v){
		echo $k." - ". $v." ";
		$_SESSION[$k] = $v;
	}
} else {
	echo "XXXXXXX";
	$_SESSION[$_GET["key"]] = $_GET["value"];
}
?>