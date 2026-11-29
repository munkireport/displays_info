<div class="col-lg-4 col-md-6">
    <div class="panel panel-default" id="displays-native-resolution-widget">
        <div 
            class="panel-heading" 
            data-i18n="[title]displays_info.tooltips.native_resolution"
            data-container="body">
            <h3 class="panel-title"><i class="fa fa-expand"></i>
                <span data-i18n="displays_info.nativeresolution"></span>
                <span class="counter badge"></span>
                <list-link data-url="/show/listing/displays_info/displays"></list-link>
            </h3>
        </div>
        <div class="list-group scroll-box"></div>
    </div><!-- /panel -->
</div><!-- /col -->

<script>
$(document).on('appUpdate', function(e, lang) {
    
    var widgetId = "displays-native-resolution-widget"
    var box = $('#displays-native-resolution-widget div.scroll-box');
    var apiUrl = "/module/displays_info/get_native_resolution"
    var listingLink = "/show/listing/displays_info/displays"
    var i18nEmptyResult = "displays_info.no_displays"
    var badgeType = "count"

	$.getJSON( appUrl + apiUrl, function( data ) {
		
		box.empty();

		if(data.length){
			$.each(data, function(i,d){
                var badge = '<span class="badge pull-right">'+d.count+'</span>';
                if( ! d.native){
					box.append('<span class="list-group-item">'+i18n.t('empty')+badge+'</span>')
				}
                else{
                    // native_WxH without spaces so multi-term OR (#1571) cannot split the hash.
                    // Listing parser accepts native_2560x1440 and native_2560_1440.
                    var hashValue = 'native_' + String(d.native).replace(/\s+/g, '');
                    box.append($('<a>')
                        .addClass("list-group-item")
                        .attr('href', appUrl + listingLink + '#' + encodeURIComponent(hashValue))
                        .text(d.native)
                        .append(badge));
                }
			});
		}
		else{
            if (i18nEmptyResult){
                box.append('<span class="list-group-item">'+i18n.t(i18nEmptyResult)+'</span>');
            }else{
                box.append('<span class="list-group-item">'+i18n.t('no_clients')+'</span>');
            }
        }
        
        var counter = $('#displays-native-resolution-widget .counter');
        if(counter.length > 0){
            counter.text(data.length);
        }
	});
});	
</script>

