<?php
session_start();
$language = "de";
if(isset($_GET['language'])){
    if($_GET["language"] == "fr"){
        $language = "fr";
    }
}
$_SESSION["language"] = $language;
require_once("functions.php");
require_once("mobiledetect.php");
$oem = false;
if(isset($_GET['oem'])){
    if($_GET["oem"] == "true"){
        $oem = true;
        }
}
$detect = new Mobile_Detect();

if ($detect->isAndroidtablet() || $detect->isIpad()) {
	$mobile = true;
	//echo "true";
}else{
	$mobile = false;
		//echo "false";
}
if(!isset($_SESSION["red"])){$_SESSION["red"] = 125;}
if(!isset($_SESSION["green"])){$_SESSION["green"] = 125;}
if(!isset($_SESSION["blue"])){$_SESSION["blue"] = 125;}
if(!isset($_SESSION["black"])){$_SESSION["black"] = 255;}
if(!isset($_SESSION["alpha"])){$_SESSION["alpha"] = 0;}
if(!isset($_SESSION["structure"])){$_SESSION["structure"] = '000_blank.png';}
if(!isset($_SESSION["stoff"])){$_SESSION["stoff"] = 'stoffe/G_5001.png';}
if(!isset($_SESSION["muster"])){$_SESSION["muster"] = 0;}
if(!isset($_SESSION["farben"])){$_SESSION["farben"] = 0;}
if(!isset($_SESSION["kategorie"])){$_SESSION["kategorie"] = 4;}
if(!isset($_SESSION["subkategorie"])){$_SESSION["subkategorie"] = 0;}
$stoffname = str_replace("_"," ",str_replace(".png","",basename($_SESSION["stoff"])));
$values = findvaluesByStoffname($stoffname);
// print_r($values);
//$previewstoff = str_replace("stoffe/","stoffe/small/",$_SESSION["stoff"]);
$previewstoff = $_SESSION["stoff"];
ob_start();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    	<meta name="viewport" content="width=1190px"/>
        <meta name="apple-mobile-web-app-capable" content="yes"/>   
        <title>SONNENTUCH AG</title>
        <link rel="stylesheet" type="text/css" href="css/style.css" />
        <?php
		if($mobile){
			echo ' <link rel="stylesheet" type="text/css" href="css/mobile.css" />';
		}
		?>
        <script language="javascript">      
		var red 			= <?=intval($_SESSION["red"])?> ;
		var green 			= <?=intval($_SESSION["green"])?> ;
		var blue 			= <?=intval($_SESSION["blue"])?> ;
        var black 			= <?=intval($_SESSION["black"])?> ;
		var alpha 			= '<?=($_SESSION["alpha"])?>' ;
		var structure 		= '<?=($_SESSION["structure"])?>';
		var qkategorie 		= <?=intval($_SESSION["kategorie"])?>;
		var qsubkategorie 	= <?=intval($_SESSION["subkategorie"])?>;
		var qmuster			= <?=intval($_SESSION["muster"])?>;
		var qfarben 		= <?=intval($_SESSION["farben"])?>;
		var stoff 			= '<?=$_SESSION["stoff"]?>';
		var pstoff 			= '<?=$previewstoff?>';
		</script>
        <script type="text/javascript" src="js/json.js"></script>
        <script language="javascript" type="text/javascript" src="js/jquery-1.8.0.js"></script>
        <script language="javascript" type="text/javascript" src="js/jquery.tools.1.2.7.min.js"></script>
		<script language="javascript" type="text/javascript" src="js/jquery.ui.core.js"></script>
        <script language="javascript" type="text/javascript" src="js/jquery.ui.widget.js"></script>
        <script language="javascript" type="text/javascript" src="js/jquery.ui.mouse.js"></script>
        <script language="javascript" type="text/javascript" src="js/jquery.ui.slider.js"></script>
        <script language="javascript" type="text/javascript" src="js/core.js"></script>            
		<script language="javascript">
		jQuery(document).ready(function($) {
			var sc = $(".scrollable").scrollable();
			$("#slider a.left").attr("class","prev nobrowse left");
			
			$('#zoom').unbind('click'); 
			$('#zoom').click(function () {
				window.open('zoom.php?language=<?=$language?>');
			});			
			
			$("#wandfarbe").css("background-image","url(pagemedia/textures/"+structure+")");
			if ($.browser.msie  && parseInt($.browser.version, 10) === 8) {
				$("#wandschwarz").css("background-image","url(pagemedia/black/"+alpha+".png)");
			} else {
				$("#wandschwarz").css("background","rgba(0,0,0,"+alpha+")");
			}			
			
			$('.wandstruktur a[title="'+structure+'"]').attr('class','active');
			$("#kategorie").load('ug_filter.php?action=kategorie&kat='+qkategorie+'', null, initKategorie);
			$("#muster").load('ug_filter.php?action=muster', null, initMuster);
			$("#farben").load('ug_filter.php?action=farben', null, initFarben);
			$(".items").load('ug_filter.php?action=data&kat='+qkategorie+'&subkat='+qsubkategorie+'&muster='+qmuster+'&farben='+qfarben+'', null, null);
			if(qsubkategorie == 0){
				setSelection('kategorie',qkategorie);
			}else{
				setSelection('subkategorie',qsubkategorie);
			}
			initAutoFind();

		});		
	
        </script>
    </head>
    
    <body>
    	<div id="maincontainer">
    	<div id="left_container">
        	<div id="block_description">
        	<h1>{{STOFFGENERATOR}}</h1>
            <p>
            {{Ihr Wunsch-Dessin auf Markise und Fassade}}<?php if ($language !="fr"){ ?>?<?php } ?>
            {{Wählen Sie unten Kriterien und Hausfarbe. Haben Sie aus den Sonnentuch-Kollektionen ausgewählt}}<?php if ($language !="fr"){ ?>?<?php }else{ ?>.<?php } ?>
            {{Geben Sie unten die Dessin-Nummer ein}}. 
            {{Zur definitiven Auswahl unbedingt Kollektionen beiziehen}}.
            </p>
            </div>
            <div id="block_filter">
                    <h3><a title="kategorie0" href="javascript:;" onclick="setSelection('kategorie',0);">{{Kategorie alle}}</a></h3> 
                    <div id="kategorie">...loading...</div>
                    <h3><a title="muster0" href="javascript:;" onclick="setSelection('muster',0);">{{Muster alle}}</a></h3> 
                    <div id="muster">...loading...</div>
                     <h3><a title="farben0" href="javascript:;" onclick="setSelection('farben',0);">{{Farben alle}}</a></h3>
                    <div id="farben">...loading...</div>
            </div>
            <div id="block_second">
             <div id="block_suche">
             <h3>{{Dessin-Nummer}}</h3>
             <input class="dessinfeld" name="dessin" id="dessin" placeholder="{{Nummer eingeben}}" value=""/>
             </div>
             <?php if($oem == false){ ?>
             <div id="block_link">
             <h3><a href="/produkte-und-informationen/stoffe-und-dessins/" target="_parent">{{Zum Menu «Stoffe und Zubehör»}}</a></h3>
             </div>
             <?php } ?> 
             <div id="block_struktur"> 
             			<h3>{{Fassadenstruktur}}</h3>
                        <div class="wandstruktur">
                        <a href="javascript:;" title="000_blank.png" onclick="setWandStruktur('000_blank.png')">{{keine}}</a>
                        <a href="javascript:;" title="001_putz.png" onclick="setWandStruktur('001_putz.png')">{{Putz}}</a>
                        <a href="javascript:;" title="003_beton.png" onclick="setWandStruktur('003_beton.png')">{{Beton}}</a>
                        <a href="javascript:;" title="004_klinker.png" onclick="setWandStruktur('004_klinker.png')">{{Klinker}}</a>
                        <a href="javascript:;" title="005_schindeln.png" onclick="setWandStruktur('005_schindeln.png')">{{Schindeln}}</a>
                        <a href="javascript:;" title="006_taefer.png" onclick="setWandStruktur('006_taefer.png')">{{Holz}}</a>
                        </div>
             </div>             
             <div id="block_wand">
                        <h3>{{Fassadenfarbe}}</h3>
                          <?php include "colortable.html"; ?>   
                        <h3 style="margin-top:2px;">{{Eigene Farbe}}</h3>            
                      <div class="wandfarbe">
                        <div id="red"></div>
                        <div id="green"></div>
                        <div id="blue"></div>
                        <div id="black"></div>
                        </div>

             </div>

             </div>
    </div>
        <div id="right_container">
            <div id="wandfarbe">
                <div id="wandschwarz">
                <div id="wand">
                	<div id="store"><img src="<?php echo addStr($source,"_final") ?>" /></div>
                	<a href="javascript:;" id="zoom">{{ZOOM/PRINT}}</a>
                </div>
                </div>
            </div>
            <div id="wandtext">
                <div id="wandtext_titel">
                <?php $values["name"];?>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<?php $values["katname"];?>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<?php $values["uv"];?>
                </div>
				<div id="description"><?php if(isset($values["beschreibung"])){$values["beschreibung"];}?></div>
                
                </div>
                <div id="preview" style="background-image:url(<?=$previewstoff?>);">
            </div>
            
        </div>
    	
        <div id="footer_container">
        	<div id="slider" style="display:block;">
                <a class="prev browse left"></a>
                <div class="scrollable">
                    <div class="items">
                   	 <div>
					 	<?php  //echo imagelist("stoffe") ?>
                     </div>
                    </div>
                </div>
                <a class="next browse right"></a>

            </div>
        </div>
    <div id="loader">
    <img src="pagemedia/loader.gif" />
    </div>
  
  <div id="debug" style="display:none"></div>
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
