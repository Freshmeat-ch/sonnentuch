<?php
session_start();
$language = $_SESSION["language"];
if(strval($language) == "") $language = "de";
// Security patch: session values end up unescaped in pages and in the translation step,
// so only the keys js/core.js sets are taken, and only in the form it sends them.
function ug_vars_valid($k,$v){
	$patterns = array(
		"stoff" => '/^stoffe\/[A-Za-z0-9_]+\.png$/',
		"structure" => '/^\d{3}_[a-z]+\.png$/',
		"color" => '/^[0-9A-Fa-f]{6}$/',
		"alpha" => '/^\d+(\.\d+)?$/',
	);
	if(isset($patterns[$k])){
		return is_scalar($v) && preg_match($patterns[$k], strval($v)) === 1;
	}
	return in_array($k, array("red","green","blue","black","kategorie","subkategorie","muster","farben"), true)
		&& is_scalar($v) && preg_match('/^\d+$/', strval($v)) === 1;
}
if(isset($_GET["multi"])){
	$paramaterset = json_decode($_GET["multi"]);
	foreach($paramaterset as $k=>$v){
		if(!ug_vars_valid($k,$v)) continue;
		echo $k." - ". $v." ";
		$_SESSION[$k] = $v;
	}
} else {
	echo "XXXXXXX";
	if(isset($_GET["key"], $_GET["value"]) && ug_vars_valid($_GET["key"], $_GET["value"])){
		$_SESSION[$_GET["key"]] = $_GET["value"];
	}
}
?>