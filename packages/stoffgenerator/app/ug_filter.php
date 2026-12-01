<?php
session_start();
$language = $_SESSION["language"];
if(strval($language) == "") $language = "de";
require_once 'functions.php';
require_once 'classes/excel.php';

//ug_filter.php?action=data&kat=4&muster=10&farben=17
if(isset($_GET["kat"])){
	$q_kat		= intval($_GET["kat"]);
}
else {
	$q_kat = 0;
}
if(isset($_GET["subkat"])){
	$q_subkat	= intval($_GET["subkat"]);
}
else {
	$q_subkat = 0;
}
if(isset($q_kat)){
	if($q_kat == 4){
		$q_subkat = 0;
	}
}
if(isset($q_subkat)){
	if($q_subkat != 0){
		$q_kat = 5;
	}
}
if(isset($_GET["muster"])){
	$q_muster 	= intval($_GET["muster"]);
}
else {
	$q_muster = 0;
}
if(isset($_GET["farben"])){
	$q_farben 	= intval($_GET["farben"]);	
}
else {
	$q_farben = 0;
}

if(isset($_GET["filter"])){
	$filter 	= strval(rawurldecode($_GET["filter"]));
}
else{
	$filter = '';
}

/*echo $q_kat."<hr>";
echo $q_muster."<hr>";
echo $q_farben."<hr>";*/
//$q_kat		= 4;
//$q_muster 	= 6;
//$q_farben 	= 17;
// ExcelFile($filename, $encoding);
$data = new Spreadsheet_Excel_Reader();
$data->setOutputEncoding('CP1251');
//$data->setOutputEncoding('latin1');
if(!defined('NAME')){
	define('NAME',1);
}
if(!defined('KAT1')){
	define('KAT1',4);
}
if(!defined('KAT2')){
	define('KAT2',5);
}
if(!defined('BANDFARBE')){
	define('BANDFARBE',2);
}
if(!defined('UV')){
	define('UV',3);
}
if(!defined('MUSTER_START')){
	define('MUSTER_START',5);
}
if(!defined('MUSTER_END')){
	define('MUSTER_END',7);
}
if(!defined('SUBKAT_START')){
	define('SUBKAT_START',8);
}
if(!defined('SUBKAT_END')){
	define('SUBKAT_END',13);
}
if(!defined('FARBEN_START')){
	define('FARBEN_START',14);
}
if(!defined('FARBEN_END')){
	define('FARBEN_END',20);
}
if(!defined('GRUPPENZAHL')){
	define('GRUPPENZAHL',4);
}
/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
$data->read('data/stoffe.xls');

error_reporting(E_ALL ^ E_NOTICE);
/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
$felder = array();
for ($j = 1; $j <= $data->sheets[0]['numCols']; $j++) {
	//echo "\"".$data->sheets[0]['cells'][1][$j]."\",";
	$felder[$j] = $data->sheets[0]['cells'][1][$j];
}
/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
$muster= array();
for ($j = MUSTER_START; $j <= MUSTER_END; $j++) {
	$muster[$j] = $data->sheets[0]['cells'][1][$j];
}

$subkat= array();
for ($j = SUBKAT_START; $j <= SUBKAT_END; $j++) {
	$subkat[$j] = $data->sheets[0]['cells'][1][$j];
}

$farben= array();
for ($j = FARBEN_START; $j <= FARBEN_END; $j++) {
	$farben[$j] = $data->sheets[0]['cells'][1][$j];
}
/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
//print_r($farben);
$werte = array();
$counter = 0;
for ($i = 2; $i <= $data->sheets[0]['numRows']; $i++) {
	$doreturn1 = false;
	$doreturn2 = false;
	$doreturn3 = false;
	$doreturn4 = false;
	if($q_kat == 0){
		$doreturn1 = true;
	}
	else if(isset($data->sheets[0]['cells'][$i][$q_kat])){
		if(utf8_encode($data->sheets[0]['cells'][$i][$q_kat]) == utf8_encode("x")){
			//echo "KAT: ". utf8_encode($data->sheets[0]['cells'][$i][NAME])." <hr>";
			$doreturn1 = true;
		}else{
			$doreturn1 = false;
		}
	}
	else{
		$doreturn1 = false;
	}
	if($q_subkat == 0){
		$doreturn2 = true;
	}
	else if(isset($data->sheets[0]['cells'][$i][$q_subkat])){
		if(utf8_encode($data->sheets[0]['cells'][$i][$q_subkat]) == utf8_encode("x")){
			//echo "KAT: ". utf8_encode($data->sheets[0]['cells'][$i][NAME])." <hr>";
			$doreturn2 = true;
			//$doreturn1 = true;
		}else{
			//$doreturn1 = false;
			$doreturn2 = false;
		}	
	}	
	else{
		//$doreturn1 = false;
		$doreturn2 = false;
	}	

	if($q_muster == 0){
		$doreturn3 = true;
	}
	else if(isset($data->sheets[0]['cells'][$i][$q_muster])){
		if(utf8_encode($data->sheets[0]['cells'][$i][$q_muster]) == utf8_encode("x")){
			//echo "MUS: ". utf8_encode($data->sheets[0]['cells'][$i][NAME])." <hr>";
			$doreturn3 = true;
			//$doreturn1 = true;
		}else{
			$doreturn3 = false;
		}
	}
	else{
		$doreturn3 = false;
	}		

	if($q_farben == 0){
		$doreturn4 = true;
	}	
	else if(isset($data->sheets[0]['cells'][$i][$q_farben])){
		if(utf8_encode($data->sheets[0]['cells'][$i][$q_farben]) == utf8_encode("x")){
			//echo "FAR: ". utf8_encode($data->sheets[0]['cells'][$i][NAME])." <hr>";
			$doreturn4 = true;
			//$doreturn1 = true;
		}else{
			$doreturn4 = false;
		}
	}
	else{
		$doreturn4 = false;
	}
	
	if($filter != ''){		
		if(stristr(strtolower(utf8_encode($data->sheets[0]['cells'][$i][NAME])),strtolower(utf8_encode($filter))) !== false){
			$counter++;
			$item = array();
			$item["name"] = $data->sheets[0]['cells'][$i][NAME];
			$item["uv"] = $data->sheets[0]['cells'][$i][UV];
			$item["bandfarbe"] = $data->sheets[0]['cells'][$i][BANDFARBE];
			/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
			if(isset($data->sheets[0]['cells'][$i][KAT2])){
				if(utf8_encode($data->sheets[0]['cells'][$i][KAT2]) == utf8_encode("x")){
					$kat = KAT1;
				}
			}
			else{
				$kat = KAT2;
			}
			$item["kat"] = $kat;
			/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
			for($f = SUBKAT_START;$f <= SUBKAT_END;$f++){
				if(isset($data->sheets[0]['cells'][$i][$f])){
					if(utf8_encode($data->sheets[0]['cells'][$i][$f]) == utf8_encode("x")){
						$strsubkat = $f;
					}					
				}	
				if(isset($strsubkat)){
					$item["subkat"] = $strsubkat;			
				}				
				else {
					$item["subkat"] = 0;
				}
			}			
			/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
			$werte[$i] = $item;		
			
			
			/*
		/define('KAT1',4);
		define('KAT2',5);
		define('BANDFARBE',2);
		define('UV',3);
		define('MUSTER_START',6);
		define('MUSTER_END',8);
		define('SUBKAT_START',9);
		define('SUBKAT_END',14);
			*/	
		}
		
	}else{
	
	
		if($doreturn1 == true && $doreturn2 == true && $doreturn3 == true && $doreturn4 == true){
			$counter++;
			$item = array();
			$item["name"] = $data->sheets[0]['cells'][$i][NAME];
			$item["uv"] = $data->sheets[0]['cells'][$i][UV];
			$item["bandfarbe"] = $data->sheets[0]['cells'][$i][BANDFARBE];
			/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
			if(isset($data->sheets[0]['cells'][$i][KAT2])){
				if(utf8_encode($data->sheets[0]['cells'][$i][KAT2]) == utf8_encode("x")){
					$kat = KAT2;
				}else{
					$kat = KAT1;
				}
			}else{
				$kat = KAT1;
			}
			
			$item["kat"] = $kat;
			/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
			for($f = SUBKAT_START;$f <= SUBKAT_END;$f++){
				if(isset($data->sheets[0]['cells'][$i][$f])){
					if(utf8_encode($data->sheets[0]['cells'][$i][$f]) == utf8_encode("x")){
						$strsubkat = $f;
					}
				}				
			}
			if(isset($strsubkat)){
				$item["subkat"] = $strsubkat;
			}			
			else {
				$item["subkat"] = 0;
			}
			/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/			
			$werte[$i] = $item;
		}
	}	
	//for ($j = 1; $j <= $data->sheets[0]['numCols']; $j++) {
		//echo "\"".$data->sheets[0]['cells'][$i][$j]."\",";
	//}
	//echo "\n";

}
//echo $counter;
if($_GET["action"] == "kategorie"){
	$ret = '';
	$ret.= '<a title="kategorie4" href="javascript:;" onclick="setSelection(\'kategorie\',4);">{{Kat. 1 Sonnacryl}}</a>';
	//$ret.= '<a title="kategorie5" href="javascript:;" onclick="setSelection(\'kategorie\',5);">{{Kat. 2 Sonnplus}}</a>';
	//if( $q_kat == KAT2){
		//$ret.= '<div id="subkategorie">';
		//$ret.= '<a style="padding-left:10px;" title="subkategorie0" href="javascript:;" onclick="setSelection(\'subkategorie\',0);">alle</a>';
	foreach($subkat as $key=>$value){
		$ret.= '<a title="kategorie'.$key.'" href="javascript:;" onclick="setSelection(\'kategorie\','.$key.');">{{Kat. '.ucfirst(utf8_encode($value)).'}}</a>';
	}
		//$ret.= '</div>';
	//}
}
if($_GET["action"] == "muster"){
	$ret = '';
	//$ret.= '<a title="muster0" href="javascript:;" onclick="setSelection(\'muster\',0);">Muster alle</a>';
	foreach($muster as $key=>$value){
		$ret.= '<a title="muster'.$key.'" href="javascript:;" onclick="setSelection(\'muster\','.$key.');">{{'.ucfirst(utf8_encode($value)).'}}</a>';
	}
}
if($_GET["action"] == "farben"){
	$ret = '';
	//$ret.= '<a title="farben0" href="javascript:;" onclick="setSelection(\'farben\',0);">alle</a>';
	foreach($farben as $key=>$value){
		$ret.= '<a title="farben'.$key.'" href="javascript:;" onclick="setSelection(\'farben\','.$key.');">{{'.ucfirst(utf8_encode($value)).'}}</a>';
	}
}
if($_GET["action"] == "data"){
	
	$ret = '<div>';
	$stoffcounter = 1;
	//foreach($werte as $key=>$value){
		//$ret.= '<a title="farben'.$key.'" href="javascript:;" onclick="setSelection(\'farben\','.$key.');">'.utf8_encode($value).'</a>';
	//}
	//$ret = json_encode($werte);
	//echo $_SERVER['QUERY_STRING'];
	foreach($werte as $value){		
		//print_r($value);
		if($stoffcounter%GRUPPENZAHL == 0){
			$ret.= '</div><div>';
		}
		$n = converttoImage($value["name"]);
		$onclick = "rendermarkise(this,'stoffe/".$n."',".intval($value["kat"]).",".intval($value["subkat"]).");";
		$ret.='<a href="javascript:;" title="'.utf8_encode($value["name"]).'" rel="'.utf8_encode($value["uv"]).'" alt="'.utf8_encode($value["bandfarbe"]).'" onmouseover="previewmarkise(this,\'stoffe/'. ($n).'\');'.$onclick.'"  class="stoffbox">
                	<div class="stoffmuster" style="background-image:url(stoffe/small/'.($n).');background-repeat:repeat;">
	                    <div class="stoffabdeckung"></div>
                    </div>
                    '.$value["name"].'
                </a>';
		$stoffcounter++;
	}
	$ret.= '</div>';
}
ob_start();
echo $ret."";
$pagecontent = ob_get_contents();
$translater = new Translater($language);
$pagecontent = $translater->translate($pagecontent);
ob_end_clean();
echo $pagecontent;
//print_r($data->formatRecords);

function converttoImage($str){
	$str = str_replace("  "," ",$str);
	$str = str_replace(" ","_",$str);
	$str = str_replace("	","_",$str);
	$str.=".png";
	return trim($str);
}
?>
