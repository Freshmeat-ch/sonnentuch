<?php
class Translater{
	
	private $language 			= "de";
	private $root 				= "";
	public function __construct($language){
		$this->language = $language;
		$this->root = $_SERVER['DOCUMENT_ROOT']."/_stoffgenerator/classes";
	}
	public function setLanguage($language){
		$this->language = strtolower($language);	
	}
	
/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
	public function translate($code)
	{
		$ret = "";
		$tempcode = str_replace("}}","}}".PHP_EOL,$code);
		$pattern ="/\{\{.*\}\}/";
		preg_match_all($pattern,$tempcode,$matches,PREG_SET_ORDER);
		foreach ($matches as $match)
		{
			$regexval = "";
			$nmatch = $match[0];
			$nmatch = str_replace("{{","",$nmatch);
			$nmatch = str_replace("}}","",$nmatch);
			$nmatch = html_entity_decode($nmatch,ENT_NOQUOTES,"UTF-8");
			//echo "<hr>".$match[0]."<hr>";
			//echo $nmatch."<hr>";
			
			if(trim(strval($nmatch) ) != ""){
				$code = str_replace(trim($match[0]),$this->tr(trim($nmatch)),$code);
			}
			$code = str_replace($match[0],"",$code);
		}
		return $code;
	}
	private function tr($str) {
		
		if($str !=""){
			//echo $this->root."/translation_".$this->language.".inc.php<hr>";
			include($this->root."/translation_".$this->language.".inc.php");
			$translated = "";
			$translated = $uebersetzungen[$str];
			if(strval($translated."") == ""){
				$translated = $str."*";
				// Security patch: no addTranslation() here, it wrote page content into this PHP include.
			}
			return $translated;
		}
	}
	
	private function addTranslation($str){
		$dateihandle  = fopen($this->root."/translation_".$this->language.".inc.php","r");
		$temp = str_replace('/*DONTREMOVE*/','$uebersetzungen["'.$str.'"] = "'.$str.'";'.PHP_EOL.'/*DONTREMOVE*/',fread($dateihandle,2000000));
		fclose($dateihandle);	
		$dateihandle  = fopen($this->root."/translation_".$this->language.".inc.php","w");
		fwrite($dateihandle,$temp);
		fclose($dateihandle);		
		return $temp;
	}
	
	public function sortTranslation($str){
		include($this->root."/translation_".$this->language.".inc.php");
		ksort($uebersetzungen);
		$temp = "<?php
\$uebersetzungen = array();
";
		foreach($uebersetzungen as $k=>$v){
			$temp.= "\$uebersetzungen[\"".$k."\"] = \"".$v."\";
";
		}
		$temp.= "/*DONTREMOVE*/
?>";		
		$dateihandle  = fopen($this->root."/translation_".$this->language.".inc.php","w");
		fwrite($dateihandle,$temp);
		fclose($dateihandle);		
		
	}
/*MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
}