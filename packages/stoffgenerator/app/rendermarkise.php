<?php
session_start();
$language = $_SESSION["language"];
if(strval($language) == "") $language = "de";
include_once("functions.php");
?>