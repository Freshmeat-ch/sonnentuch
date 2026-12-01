<?php
header('Content-Type: image/png');
$tempimage = str_replace("stoffe/","stoffe/small/",$_GET["seo"]);

 	$source =  $_SERVER['DOCUMENT_ROOT']."/".$_GET["seo"];
	
	$destination =  $_SERVER['DOCUMENT_ROOT']."/".str_replace("/stoffe/","/temp/",str_replace(".png","_vorschau.png",$_GET["seo"]));
	//die($destination);
		
	if(!is_file($destination)){
		$tie = imagecreatefrompng($source);
		list($width,$height) = getimagesize($source);
		$tmp=imagecreatetruecolor($width/30,$height/30);
		imagecopyresampled($tmp,$tie,0,0,0,0,$width/30,$height/30,$width,$height);
		imagepng($tmp,$destination);
		imagedestroy($tmp);
		imagedestroy($tie);
	}
	readfile($destination);
	
	


?>