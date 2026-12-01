<?php
session_start();
$language = $_SESSION["language"];
if(strval($language) == "") $language = "de";
require_once("functions.php");
require_once 'classes/excel.php';
$filter = $_GET["filter"];
$temp = json_encode(findvaluesByStoffname($filter));
echo $temp;
?>