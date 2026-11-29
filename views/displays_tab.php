
<div id="displays-tab"></div>

<h2><i class="fa fa-desktop"></i> <span data-i18n="displays_info.displays"></span></h2>
<div style="clear: both"></div>

<!-- Sub-tabs for Online and Offline Displays -->
<div id="displays-tab-content">
    <style>
        /* Prevent text selection cursor on tabs */
        .nav-tabs > li > a {
            cursor: pointer;
            user-select: none;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
        }
    </style>
    <ul class="nav nav-tabs">
        <li class="active">
            <a data-toggle="tab" data-target="#displays-online-subtab" title="View currently connected displays"><span data-i18n="displays_info.online"></span></a>
        </li>
        <li>
            <a data-toggle="tab" data-target="#displays-offline-subtab" title="View previously connected displays"><span data-i18n="displays_info.offline"></span></a>
        </li>
    </ul>
    <div class="tab-content" style="margin-top: 15px;">
        <div id="displays-online-subtab" class="tab-pane fade in active">
            <div id="displays-msg-online" data-i18n="listing.loading" class="col-lg-12 text-center"></div>
        </div>
        <div id="displays-offline-subtab" class="tab-pane fade">
            <div id="displays-msg-offline" data-i18n="listing.loading" class="col-lg-12 text-center"></div>
        </div>
    </div>
</div>

<script src="<?=url('module/displays_info/js/format_displays')?>"></script>

<script nonce="<?php echo htmlspecialchars(isset($_SESSION['g_nonce']) ? $_SESSION['g_nonce'] : ''); ?>">
$(document).on('appReady', function(){
    // Handle sub-tab clicks
    $('#displays-tab-content .nav-tabs a').on('click', function (e) {
        e.preventDefault();
        $(this).tab('show');
        // Ensure the hash is set to the displays tab
        history.pushState(null, null, '#tab_displays-tab');
    });

	$.getJSON(appUrl + '/module/displays_info/get_data/' + serialNumber, function(data){
        // Check if we have data
        if( data == "" || ! data || data.length == 0 || data.length == "0"){
            $('#displays-msg-online').text(i18n.t('displays_info.no_displays'));
            $('#displays-msg-offline').text(i18n.t('displays_info.no_displays'));
        } else {
            // Hide loading messages
            $('#displays-msg-online').text('');
            $('#displays-msg-offline').text('');

            // Separate displays into online and offline
            var onlineDisplays = [];
            var offlineDisplays = [];

            $.each(data, function(i,d){
                if(d.online == 1){
                    onlineDisplays.push(d);
                } else {
                    offlineDisplays.push(d);
                }
            });

            // Set count of online displays only
            $('#displays-cnt').text(onlineDisplays.length);

            // Function to generate display HTML
            function generateDisplayHTML(d){
                var skipThese = ['id', 'serial_number', 'model'];
                var rows = '';
                
                for (var prop in d){
                    // Skip skipThese
                    if(skipThese.indexOf(prop) == -1){
                        if ((d[prop] == null || d[prop] == "" || d[prop] == "n/a") && d[prop] !== 0){
                           // Do nothing for the nulls to blank them
                        } 
                        else if(prop == 'type' && d[prop] == 1){
                           rows = rows + '<tr><th>'+i18n.t('displays_info.'+prop)+'</th><td>'+i18n.t('displays_info.external')+'</td></tr>';
                        }
                        else if(prop == 'type' && d[prop] == 0){
                           rows = rows + '<tr><th>'+i18n.t('displays_info.'+prop)+'</th><td>'+i18n.t('displays_info.internal')+'</td></tr>';
                        }
                        else if((prop == 'main_display' || prop == 'online' || prop == 'interlaced' || prop == 'television' || prop == 'display_asleep' || prop == 'ambient_brightness' || prop == 'retina' || prop == 'edr_enabled' || prop == 'dp_hdcp_capability' || prop == 'virtual_device') && d[prop] == 1){
                           rows = rows + '<tr><th>'+i18n.t('displays_info.'+prop)+'</th><td><span class="label label-success">'+i18n.t('yes')+'</span></td></tr>';
                        }
                        else if((prop == 'main_display' || prop == 'online' || prop == 'interlaced' || prop == 'television' || prop == 'display_asleep' || prop == 'ambient_brightness' || prop == 'retina' || prop == 'edr_enabled' || prop == 'dp_hdcp_capability' || prop == 'virtual_device') && d[prop] == 0){
                           rows = rows + '<tr><th>'+i18n.t('displays_info.'+prop)+'</th><td><span class="label label-danger">'+i18n.t('no')+'</span></td></tr>';
                        }
                        else if(prop == 'mirror' && d[prop] == 1){
                           rows = rows + '<tr><th>'+i18n.t('displays_info.'+prop)+'</th><td><span class="label label-danger">'+i18n.t('yes')+'</span></td></tr>';
                        }
                        else if(prop == 'mirror' && d[prop] == 0){
                           rows = rows + '<tr><th>'+i18n.t('displays_info.'+prop)+'</th><td><span class="label label-success">'+i18n.t('no')+'</span></td></tr>';
                        }
                        else if((prop == 'rotation_supported' || prop == 'automatic_graphics_switching' || prop == 'edr_supported') && d[prop] == 1){
                           rows = rows + '<tr><th>'+i18n.t('displays_info.'+prop)+'</th><td><span class="label label-success">'+i18n.t('displays_info.supported')+'</span></td></tr>';
                        }
                        else if((prop == 'rotation_supported' || prop == 'automatic_graphics_switching' || prop == 'edr_supported') && d[prop] == 0){
                           rows = rows + '<tr><th>'+i18n.t('displays_info.'+prop)+'</th><td><span class="label label-danger">'+i18n.t('displays_info.not_supported')+'</span></td></tr>';
                        }
                        else if(prop == 'vendor'){
                           rows = rows + '<tr><th>'+i18n.t('displays_info.vendor')+'</th><td>'+(display_vendors[d[prop]] || d[prop])+'</td></tr>';
                        }
                        else if(prop == 'manufactured' && moment(d[prop], 'YYYY-W', true).isValid() && d[prop].toLowerCase().indexOf("model") === -1){
                           rows = rows + '<tr><th>'+i18n.t('displays_info.manufactured')+'</th><td>'+'<time title="'+ moment(d[prop], 'YYYY-W').fromNow() + '" </time>' + moment(d[prop], 'YYYY-W').format("MMMM Do, YYYY")+'</td></tr>';
                        }
                        else if(prop == 'timestamp'){
                           rows = rows + '<tr><th>'+i18n.t('displays_info.'+prop)+'</th><td><span title="'+moment.unix(d[prop]).fromNow()+'">'+moment.unix(d[prop]).format("MMMM Do, YYYY - h:MM:SSa")+'</td></tr>';
                        }
                        else {
                           rows = rows + '<tr><th>'+i18n.t('displays_info.'+prop)+'</th><td>'+d[prop]+'</td></tr>';
                        }
                    }
                }

                // Determine icon and generate HTML
                var iconClass = 'fa-desktop';
                if (d.model.indexOf("iMac") !=-1 || d.model.indexOf("Cinema Display") !=-1){
                    iconClass = 'fa-desktop';
                } else if (d.type == 0){
                    iconClass = 'fa-laptop';
                } else {
                    iconClass = 'fa-television';
                }

                return '<h4><i class="fa '+iconClass+'"></i> '+d.model+'</h4>' +
                       '<div style="max-width:475px;" class="table-responsive">' +
                       '<table class="table table-striped table-condensed max-width: 230px">' +
                       '<tbody>' + rows + '</tbody>' +
                       '</table></div>';
            }

            // Populate online displays
            if(onlineDisplays.length > 0){
                // Sort online displays: Main Display first, then by timestamp descending
                onlineDisplays.sort((a, b) => {
                    // Main Display (main_display=1) comes first
                    if (a.main_display !== b.main_display) {
                        return b.main_display - a.main_display;
                    }
                    // Then sort by timestamp descending (most recent first)
                    var aTimestamp = a.timestamp || 0;
                    var bTimestamp = b.timestamp || 0;
                    return bTimestamp - aTimestamp;
                });
                
                var onlineHtml = [];
                $.each(onlineDisplays, function(i, d){
                    onlineHtml.push(generateDisplayHTML(d));
                });
                $('#displays-online-subtab').append(onlineHtml.join(''));
            } else {
                $('#displays-msg-online').text(i18n.t('displays_info.no_online'));
            }

            // Populate offline displays
            if(offlineDisplays.length > 0){
                // Sort offline displays by timestamp descending (most recent first)
                offlineDisplays.sort((a, b) => {
                    var aTimestamp = a.timestamp || 0;
                    var bTimestamp = b.timestamp || 0;
                    return bTimestamp - aTimestamp;
                });
                
                var offlineHtml = [];
                $.each(offlineDisplays, function(i, d){
                    offlineHtml.push(generateDisplayHTML(d));
                });
                $('#displays-offline-subtab').append(offlineHtml.join(''));
            } else {
                $('#displays-msg-offline').text(i18n.t('displays_info.no_offline'));
            }
        }
	});
});
</script>
