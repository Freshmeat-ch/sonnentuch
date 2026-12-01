<?php
if(!isset($_SESSION)){
	session_start();
}
require_once 'classes/excel.php';
require_once 'ug_beschreibungen_'.$language.'.php';
require_once("classes/translate.php");
define("DEBUG",true);
define("FINALWIDTH",1040);
define("FINALHEIGHT",186);

define('NAME',1);
define('KAT1',4);
#define('KAT2',5);
define('BANDFARBE',2);
define('UV',3);
define('MUSTER_START',5);
define('MUSTER_END',7);
define('SUBKAT_START',8);
define('SUBKAT_END',10);
define('FARBEN_START',11);
define('FARBEN_END',17);
define('GRUPPENZAHL',4);

if(isset($_SESSION["stoff"])){
	if(strval($_SESSION["stoff"]) != ""){
		$source = $_SESSION["stoff"];
	}
}
// Patch: nothing sets $_SESSION["source"], so rendermarkise.php rendered the previous fabric; the old site hid it
// with a full image cache. Only fabric images are taken.
if(isset($_GET["source"]) && preg_match('/^stoffe\/[A-Za-z0-9_]+\.png$/', strval($_GET["source"]))){
	$source = $_GET["source"];
}
if(!isset($source) || $source == ""){
	$source = "stoffe/G_5001.png";
}

//imagecopyresampled ( resource dst_image, resource src_image, int dst_x, int dst_y, int src_x, int src_y, int dst_w, int dst_h, int src_w, int src_h )


function imageTile($source,$destination){
	if(is_file($destination)){
		return;
	}
	if(!is_file($source)){
		return;
	}
	$tie = imagecreatefrompng($source);
	list($width,$height) = getimagesize($source);
	//$tie = imagecreatefromjpeg($source);
	$dst_x  = 0;
	$dst_y	= 0;
	$src_x 	= 0;
	$src_y	= 0;
	//$dst_w = 78;//157;
	//$dst_h = 20;//40;
	$dst_w = 52;//157;
	$dst_h = 13;//40;
	$src_w = $width;
	$src_h = $height;
	
	//$flaeche_w = 1570;
	//$flaeche_h = 280;
	$flaeche_w = FINALWIDTH;
	$flaeche_h = FINALHEIGHT;
	$tmp=imagecreatetruecolor($dst_w,$dst_h);
	
	imagecopyresampled($tmp,$tie,$dst_x,$dst_y,$src_x,$src_y,$dst_w,$dst_h, $src_w,$src_h);
	$ima = imagecreatetruecolor($flaeche_w , $flaeche_h);
	imagesettile($ima, $tmp);
	imagefilledrectangle($ima, 0, 0, $flaeche_w , $flaeche_h, IMG_COLOR_TILED);
	imagepng($ima,$destination);

	imagedestroy($ima);
	imagedestroy($tmp);
	imagedestroy($tie);
}
/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
function imageSkew($source,$destination,$skewfactor){
	if(is_file($destination)){
		return;
	}
	if(!is_file($source)){
		return;
	}
	$im = new Imagick($source);
	$im->setImageFormat('png');
	$im->setImageVirtualPixelMethod(Imagick::VIRTUALPIXELMETHOD_TRANSPARENT);
	/* Activate matte */
	$im->setImageMatte(true);
	//$skewfactor = 400;
	$h = $im->getImageHeight();
	$w = $im->getImageWidth();
	$controlPoints = array( 
							0, 0, 
							$skewfactor, 0,
	
							0, $h,
							0, $h,
	
							$w , 0,
							$w , 0,
	
							$w , $h,
							$w + $skewfactor, $h);
	/* Perform the distortion */                       
	$im->distortImage(Imagick::DISTORTION_PERSPECTIVE, $controlPoints, true);
	$im->writeImage($destination);
	$im->clear();
	$im->destroy();	
}
function addStreiffen($im1,$im2,$destination){
	if(is_file($destination)){
		return;
	}
	if(!is_file($im1)){
		return;
	}
	if(!is_file($im2)){
		return;
	}
	list($owidth1,$oheight1) = getimagesize($im1);
	list($owidth2,$oheight2) = getimagesize($im2);

	$width = FINALWIDTH;
	$height1 = ($width / $owidth1) * $oheight1;
	$height2 = ($width / $owidth2) * $oheight2;
	
	$img0 = new Imagick("pagemedia/alu.png");

	$img1 = new Imagick($im1);
	$img1->resizeImage($width,$height1, imagick::FILTER_LANCZOS, 1, false);
	
	$img2 = new Imagick($im2);
	$img2->resizeImage($width,$height2, imagick::FILTER_LANCZOS, 1, false);
	
	$img3 = new Imagick();
	$img3->newImage($width, $height1+60, "none");
	$img3->setImageFormat('png');


	$img3->compositeImage( $img1, imagick::COMPOSITE_COPY, 0, 0 );
	$img3->compositeImage( $img2, imagick::COMPOSITE_COPY, 0, $height1 );
	$img3->compositeImage( $img0, imagick::COMPOSITE_DEFAULT, 0, $height1-5 );
	$img3->writeImage($destination);

	$img0->clear();
	$img0->destroy();	
	$img1->clear();
	$img1->destroy();
	$img2->clear();
	$img2->destroy();
	$img3->clear();
	$img3->destroy();		

}

function imagelist($startfolder){
	$gruppenanzahl = 4;
	$f = array();
	$ret = "";
	$d = dir($startfolder) or die("Wrong path: $image_file_path");
	while (false !== ($entry = $d->read())) {
		if($entry != '.' && $entry != '..' && !is_dir($startfolder."/".$entry)) 
		{
		$f[] = $startfolder."/".$entry;
		}
	}
	$d->close();
	sort($f);	
	/*XXXXXXXXXXXXXXX*/	
	$stoffcounter = 1;	
	foreach($f as $entry){
		if($stoffcounter%$gruppenanzahl == 0){
			$ret.= '</div><div>';
		}
		$filename = dirname(__FILE__)."/images_small/".basename($entry);
		if(is_file($filename)){
			$src = 'images_small/'.basename($entry);
		}else{
			$src = 'stoffe/small/'.basename($entry);
		}
		$ret.='<a href="javascript:;" onclick="rendermarkise(\'stoffe/'. basename($entry).'\');"  class="stoffbox">
                	<div class="stoffmuster" style="background-image:url('.$src.');background-size: 100%;">
	                    <div class="stoffabdeckung"></div>
                    </div>
                    All Weather<br />
                    AW338 000
                </a>';
	$stoffcounter++;
	//$ret.= '<a href="?source=stoffe/'. basename($entry).'"><img src="stoffe/'.basename($entry).'" width="175"></a> '.PHP_EOL;
	}
	unset($f);
	return $ret;

}
function addStr($str,$add){

$str = str_replace(".png",$add.".png",$str);
$str = str_replace("stoffe/","temp/",$str);
return $str;
}
/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
function findvaluesByStoffname($filter){	
	global $language;
	global $beschreibbungen;
	$data = new Spreadsheet_Excel_Reader();
	$data->setOutputEncoding('CP1251');
	$data->read('data/stoffe.xls');	
	for ($i = 2; $i <= $data->sheets[0]['numRows']; $i++) {		
		if(stristr(strtolower(utf8_encode($data->sheets[0]['cells'][$i][NAME])),strtolower(utf8_encode($filter))) !== false){
			$item = array();
			$item["name"] = $data->sheets[0]['cells'][$i][NAME];
			if($language == 'fr'){
				$item["uv"] = 'Protection solaire '.utf8_encode($data->sheets[0]['cells'][$i][UV]);
			}
			else {
				$item["uv"] = 'UV-Schutz '.utf8_encode($data->sheets[0]['cells'][$i][UV]);
			}			
			$item["bandfarbe"] = utf8_encode($data->sheets[0]['cells'][$i][BANDFARBE]);
			/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/

			$item["kat"] = KAT1;			
			$item["katname"] = $data->sheets[0]['cells'][1][KAT1];
			$item["subkatname"] = "";
			$item["beschreibung"] = $beschreibbungen["kat_".KAT1];
			$item["beschreibung"] = str_replace("##",($item["bandfarbe"]),$beschreibbungen["kat_".KAT1.""]);
			/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
			for($f = SUBKAT_START;$f <= SUBKAT_END;$f++){
				if(isset($data->sheets[0]['cells'][$i][$f])){
					if(utf8_encode($data->sheets[0]['cells'][$i][$f]) == utf8_encode("x")){
						$strsubkat = $f;
						$item["kat"] = $strsubkat;
						$item["katname"] = $data->sheets[0]['cells'][1][$strsubkat];
						$item["subkatname"] = "";
					}
				}				
			}
			if(isset($strsubkat)){
				if(intval($strsubkat) > 0){
					$item["beschreibung"] = str_replace("##",(trim($item["bandfarbe"])),$beschreibbungen["subkat_".intval($strsubkat).""]);
				}
			}			
			
			/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
			unset($data);
			return $item;
		}
	}
	
}

function itranslate($str){
	global $language;
	$translater = new Translater($language);
	return $translater->translate("{{".$str."}}");
}
/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/

imageTile($source,addStr($source,"_tile"));
imageSkew(addStr($source,"_tile"),addStr($source,"_skew"),266);
addStreiffen(addStr($source,"_skew"),addStr($source,"_tile"),addStr($source,"_final"));
?>