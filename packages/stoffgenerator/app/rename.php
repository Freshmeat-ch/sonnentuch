<?php
//die();
$startfolder = "stoffe";

$d = dir($startfolder) or die("Wrong path: $image_file_path");
while (false !== ($entry = $d->read())) {
	if($entry != '.' && $entry != '..' && !is_dir($startfolder."/".$entry)) 
	{
	$f[] = $startfolder."/".$entry;
	rename($startfolder."/".$entry,str_replace(" ","_",$startfolder."/".$entry));
	}
}
echo "DONE";

?>