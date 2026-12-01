	

		
		function rendermarkise(el,stoff,kat,subkat){
			
			showLoad();
			var uvwert = $(el).attr('rel');
			var bandfarbe = $(el).attr('alt');
			var title = $(el).attr('title'); 
			//alert(bandfarbe);
			$("#prodtitle").html('<strong>'+title+'</strong> '+uvwert);
			//$("#wandtext_re").html(uvwert);
			
			$.ajax({
			  url: 'rendermarkise.php?source='+escape(stoff),
			  success: function(data) {
				if(data !=''){
					alert(data);
				}
				var newstoff = stoff.replace('stoffe','temp');
					newstoff = newstoff.replace('.png','_final.png');
				setBandfarbeByName(title);
				$("#store").html('<img src="'+newstoff+'" />');	

	            setMultiParam({
		           	"kategorie":kat,
		           	"subkategorie":subkat,
		           	"stoff":stoff
           		});
			
				hideLoad();		
			  }
			});
		}
		
		function previewmarkise(el,stoff){
			
			var uvwert = $(el).attr('rel');
			var bandfarbe = $(el).attr('alt');
			var title = $(el).attr('title'); 
			//stoff = stoff.replace("stoffe/","stoffe/small/");
			//alert(stoff);
			$("#prodtitle").html('<strong>'+title+'</strong> '+uvwert);
			$("#preview").css('background-image','url('+stoff+')');
			setBandfarbeByName(title);

			
			
		}		
		
		function setParam(key,val){
			$.ajax({
			  url: 'ug_vars.php?key='+escape(key)+'&value='+escape(val),
			  success: function(data) {
					//DP SPMETHING
			  }
			});
		}
		function setMultiParam(arr){
			var parameters = JSON.stringify(arr);
			$.ajax({
			  url: 'ug_vars.php?multi='+parameters,
			  success: function(data) {
					//DP SPMETHING
					console.log(data);
			  }
			});
		}			
		function showLoad(){
			//$("#loader").fadeIn(500);
			//alert('showLoad');
		}
		function hideLoad(){
			//$("#loader").fadeOut(500);
			//alert('hideLoad');
		}
		/*SLIDER MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/
		
		function setBackground(wert){
				var rgb = hexToRgb(wert);
			$( "#red" ).slider( "value", rgb.r );
			$( "#green" ).slider( "value", rgb.g );
			$( "#blue" ).slider( "value", rgb.b );
           	$( "#black" ).slider( "value", 255 );
            setMultiParam(
           	{
	           	"red":rgb.r,
	           	"green":rgb.g,
	           	"blue":rgb.b,
	           	"black":255,
	           	"alpha":0
           	});
		}
		
		function hexFromRGB(r, g, b) {
			var hex = [
				r.toString( 16 ),
				g.toString( 16 ),
				b.toString( 16 )
			];
			$.each( hex, function( nr, val ) {
				if ( val.length === 1 ) {
					hex[ nr ] = "0" + val;
				}
			});
			return hex.join( "" ).toUpperCase();
		}
		
		function hexToRgb(hex) {
			var result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
			return result ? {
				r: parseInt(result[1], 16),
				g: parseInt(result[2], 16),
				b: parseInt(result[3], 16)
			} : null;
		}
		
		function refreshSavedColor(){
			var     red = $( "#red" ).slider( "value" ),
					green = $( "#green" ).slider( "value" ),
					blue = $( "#blue" ).slider( "value" ),
					hex = hexFromRGB( red, green, blue );
	
	
			$("#wandfarbe").css("background-color","#"+hex);		
            setMultiParam({
	           	"red":red,
	           	"green":green,
	           	"blue":blue,
	           	"color":hex
           	});
			
		}
		function refreshSwatch() {
			var     red = $( "#red" ).slider( "value" ),
					green = $( "#green" ).slider( "value" ),
					blue = $( "#blue" ).slider( "value" ),
					hex = hexFromRGB( red, green, blue );
			$("#wandfarbe").css("background-color","#"+hex);
		}
                
                
		function refreshBlackSavedColor(){
			b = 255-$( "#black" ).slider("value"),
			b = parseInt(((b*100)/255)/10)/10;
			$("#debug").html(b);
			if ($.browser.msie  && parseInt($.browser.version, 10) === 8) {
				$("#wandschwarz").css("background-image","url(pagemedia/black/"+b+".png)");
			} else {
				$("#wandschwarz").css("background","rgba(0,0,0,"+b+")");
			}
			//$("#wandschwarz").css("background","rgba(0,0,0,"+b+")");

            setMultiParam({
	           	"black":$( "#black" ).slider("value"),
	           	"alpha":b
           	});
		
			
		}
		function refreshBlackSwatch() {
			b = 255-$( "#black" ).slider("value"),
			b = parseInt(((b*100)/255)/10)/10;
			$("#debug").html("url(pagemedia/black/"+b+".png)");
			if ($.browser.msie  && parseInt($.browser.version, 10) === 8) {						
				 $("#wandschwarz").css("background-image","url(pagemedia/black/"+b+".png)");
			} else {
				 $("#wandschwarz").css("background","rgba(0,0,0,"+b+")");
			}
		}
                
		$(function() {
			$( "#red, #green, #blue" ).slider({
				orientation: "vertical",
				range: "min",
				max: 255,
				value: 125,
				slide: refreshSwatch,
				change: refreshSavedColor
			});
			$( "#black" ).slider({
				orientation: "vertical",
				range: "min",
				max: 255,
				value: 122,
				slide: refreshBlackSwatch,
				change: refreshBlackSavedColor
			});
			$( "#red" ).slider( "value", red );
			$( "#green" ).slider( "value", green );
			$( "#blue" ).slider( "value", blue );
           	$( "#black" ).slider( "value", black );
		});

		/*END SLIDER MWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMWMW*/	
		function setWandStruktur(src){
			$("#wandfarbe").css("background-image","url(pagemedia/textures/"+src+")");
			$(".wandstruktur a").attr('class','normal');
			$('.wandstruktur a[title="'+src+'"]').attr('class','active');
			setParam("structure",src);
			
		}
		
		function setSelection(key,val){
				$('#'+key+' a').attr('class','normal');
				$('#'+key+' a[title="'+key+val+'"]').attr('class','active');
				eval('q'+key+'='+val+'');
				setParam(key,val);
				if(key == 'kategorie'){
					qsubkategorie = 0;
					setParam('subkategorie',0);
				}
				$("#debug").html('ug_filter.php?action=data&kat='+qkategorie+'&subkat='+qsubkategorie+'&muster='+qmuster+'&farben='+qfarben+'');
				$(".items").load('ug_filter.php?action=data&kat='+qkategorie+'&subkat='+qsubkategorie+'&muster='+qmuster+'&farben='+qfarben+'', null, null);

				$("#kategorie").load('ug_filter.php?action=kategorie&kat='+qkategorie+'', null, initKategorie);
				$(".scrollable").data("scrollable").begin(0); 

		}
		function initKategorie(){
			$('#kategorie a[title="kategorie'+ qkategorie +'"]').attr('class','active');
			$('#subkategorie a[title="subkategorie'+ qsubkategorie+'"]').attr('class','active');		
		}					
		function initMuster(){
			$('#muster a[title="muster'+ qmuster+'"]').attr('class','active');
		}
		function initFarben(){
			$('#farben a[title="farben'+ qfarben+'"]').attr('class','active');		
		}
		
		function initAutoFind(){
			$("#dessin").unbind('keyup'); 	
			$('#dessin').keyup(function () {
				var sc = $(".scrollable").scrollable();
				$(".scrollable").data("scrollable").begin(0); 
				$(".items").load('ug_filter.php?action=data&filter='+ escape($(this).val()), null, initKategorie);
			});				
		}
		
		function setBandfarbeByName(stoff){
			$.getJSON('ug_dynawert.php?filter='+escape(stoff), function(data) {
				//alert(data['katname']);
				
				if(parseInt(data['kat']) == 4){
					str = data['katname'];
				}else{
					str = data['katname'] + ' ' + data['subkatname'];		
				}
				$("#wandtext_titel").html(stoff + '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'+str+'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'+data['uv']);				
				$("#description").html(data["beschreibung"]);
			});
		}
		