<?php
session_start();
// Security patch: the language becomes part of included file names, so only de and fr (as in index.php).
$language = "de";
if(isset($_GET["language"]) && $_GET["language"] == "fr"){
	$language = "fr";
}
$_SESSION["language"] = $language;
require_once("functions.php");
if(!isset($_SESSION["red"])){$_SESSION["red"] = 125;}
if(!isset($_SESSION["green"])){$_SESSION["green"] = 125;}
if(!isset($_SESSION["blue"])){$_SESSION["blue"] = 125;}
if(!isset($_SESSION["black"])){$_SESSION["black"] = 125;}
if(!isset($_SESSION["alpha"])){$_SESSION["alpha"] = "0.5";}
if(!isset($_SESSION["color"])){$_SESSION["color"] = "CCCCCC";}
if(!isset($_SESSION["structure"])){$_SESSION["structure"] = '000_blank.png';}
if(!isset($_SESSION["stoff"])){$_SESSION["stoff"] = 'stoffe/G_5001.png';}
$stoffname = str_replace("_"," ",str_replace(".png","",basename($_SESSION["stoff"])));
//$previewstoff = str_replace("stoffe/","stoffe/small/",$_SESSION["stoff"]);
$previewstoff = $_SESSION["stoff"];
$values = findvaluesByStoffname($stoffname);
if(isset($values["kat"])){
	$_SESSION["kategorie"] = intval($values["kat"]);
}
if(isset($values["subkat"])){
	$_SESSION["subkategorie"] = intval($values["subkat"]);
}
if(!isset($_SESSION["muster"])){$_SESSION["muster"] = 0;}
if(!isset($_SESSION["farben"])){$_SESSION["farben"] = 0;}
if(!isset($_SESSION["kategorie"])){$_SESSION["kategorie"] = 4;}
if(!isset($_SESSION["subkategorie"])){$_SESSION["subkategorie"] = 0;}
ob_start();

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="viewport" content="width=1000px"/>
        <title>SONNENTUCH AG: <?=$stoffname?></title>
        <link rel="stylesheet" type="text/css" href="css/zoom.css" />
        <script language="javascript">
		var red = <?=intval($_SESSION["red"])?> ;
		var green = <?=intval($_SESSION["green"])?> ;
		var blue = <?=intval($_SESSION["blue"])?> ;
        var black = <?=intval($_SESSION["black"])?> ;
		var alpha = '<?=($_SESSION["alpha"])?>' ;
		var color = '<?=($_SESSION["color"])?>' ;
		
		var structure 		= '<?=($_SESSION["structure"])?>';
		var qkategorie 		= <?=intval($_SESSION["kategorie"])?>;
		var qsubkategorie 	= <?=intval($_SESSION["subkategorie"])?>;
		var qmuster			= <?=intval($_SESSION["muster"])?>;
		var qfarben 		= <?=intval($_SESSION["farben"])?>;
		var stoff 			= '<?=$_SESSION["stoff"]?>';		
		</script>
        <script type="text/javascript" src="js/json.js"></script>
        <script language="javascript" type="text/javascript" src="js/jquery-1.8.0.js"></script>
        <script language="javascript" type="text/javascript" src="js/jquery.tools.min.js"></script>
		<script language="javascript" type="text/javascript" src="js/jquery.ui.core.js"></script>
        <script language="javascript" type="text/javascript" src="js/jquery.ui.widget.js"></script>
        <script language="javascript" type="text/javascript" src="js/jquery.ui.mouse.js"></script>
        <script language="javascript" type="text/javascript" src="js/jquery.ui.slider.js"></script>
        <script language="javascript" type="text/javascript" src="js/core.js"></script>            
		<script language="javascript">
		jQuery(document).ready(function($) {
			var sc = $(".scrollable").scrollable();
			$("#wandfarbe").css("background-image","url(pagemedia/textures/"+structure+")");
			$("#wandfarbe").css("background-color","#"+color);
			if ($.browser.msie  && parseInt($.browser.version, 10) === 8) {
				$("#wandschwarz").css("background-image","url(pagemedia/black/"+alpha+".png)");
			} else {
				$("#wandschwarz").css("background","rgba(0,0,0,"+alpha+")");
			}
			$(".wandstruktur a[title="+structure+"]").attr('class','active');
			if(qsubkategorie == 0){
				setSelection('kategorie',qkategorie);
			}else{
				setSelection('subkategorie',qsubkategorie);
			}			

		});
		//onload="javascript:print()"
		</script>
        
        <style type="text/css">
		.printerlabel{
			text-decoration:none;
			text-align:center;
			width:100px;
			height:30px;
			line-height:30px;
			font-size:18px;
			color:#FFF;
			background-color:#000;
			display:block;
			position:absolute;
			left:15px;
			top:15px;
			z-index:1000;
		}
		.printerlabel:hover{
			background-color:#333;
		}
		

		@media print{
			@page {
				size:landscape;
			}			
			.printerlabel{
				display:none;
			}
			
		}
		
		body, div, p{
			color-adjust: exact;
			 -webkit-print-color-adjust: exact;
		}
		
		</style>        
</head>
<body>
<a class="printerlabel" href="javascript:print()">{{Drucken}}</a>
<div id="zoom">
<div id="right_container">
            <div id="wandfarbe">
                <div id="wandschwarz">
                <div id="wand">
                	<div id="store"><img src="<?php echo addStr($_SESSION["stoff"],"_final") ?>" /></div>
                </div>
                </div>
            </div>
            <div id="wandtext">
                <div id="wandtext_titel">
				 <?php if(isset($values["name"])){print($values["name"]);}?>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<?php if(isset($values["katname"])){print($values["katname"]);}?> <?php if(isset($values["subkatname"])){print($values["subkatname"]);}?>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<?php if(isset($values["uv"])){print($values["uv"]);}?>
                </div>
				<div id="description"><?php if(isset($values["beschreibung"])){print($values["beschreibung"]);}?></div>              
              
                </div>
								<div class="preview_container">
									<img src="<?=$previewstoff?>"/>
									<img src="<?=$previewstoff?>"/>
								</div>								
            </div>
            
        </div>
</div>

</body>
</html>
<?php
$pagecontent = ob_get_contents();
$translater = new Translater($language);
$pagecontent = $translater->translate($pagecontent);
ob_end_clean();
echo $pagecontent;
?>
