// Formatters
var displayTypeFormat = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        status = col.text();
    status = status == 1 ? i18n.t('displays_info.external') : //ex
    (status == '0' ? i18n.t('displays_info.internal') : '')
    col.text(status)
}

var vendorFormat = function(colNumber, row){
    // Translating vendors column
    // Vendor codes are EDID manufacturer IDs (hex values)
    // Reliable sources for vendor code verification:
    // - Linux Hardware EDID Repository: https://github.com/linuxhw/EDID
    // - Hardinfo2 EDID vendor codes: https://github.com/lpereira/hardinfo2 (deps/sysobj_early/edid.c)
    // - VESA DisplayID Standard (official EDID vendor ID registry)
    // - edid-decode tool source: https://git.linuxtv.org/edid-decode.git
    var col = $('td:eq('+colNumber+')', row),
        vendor = col.text();
    col.text(display_vendors[vendor] || vendor);

}

var naSerialFormat = function(colNumber, row){
    // Blank n/a display serial numbers
    var col = $('td:eq('+colNumber+')', row),
        naserial = col.text();
    naserial = naserial == 'n/a' ? '' :
    (naserial === ' ' ? '' : naserial)
    col.text(naserial)
}

var manufacturedFormat = function(colNumber, row){
    // Format manufactured from unix to human friendly and the title to relative
    var col = $('td:eq('+colNumber+')', row),
        date = col.text();
    if(moment(date, 'YYYY-W', true).isValid() && date.toLowerCase().indexOf("model") === -1)
    {
        var formatted='<time title="'+ moment(date, 'YYYY-W').fromNow() + '" </time>' + moment(date, 'YYYY-W').format("MMMM Do, YYYY");
        col.html(formatted);
    } else if (date) {
        col.text(date)
    }
}

// Filters
var displayTypeFilter = function(colNumber, d){
    // Look for 'external' keyword
    if(d.search.value.match(/^external$/))
    {
        // Add column specific search
        d.columns[colNumber].search.value = '= 1';
        // Clear global search
        d.search.value = '';
    }

    // Look for 'internal' keyword
    if(d.search.value.match(/^internal/))
    {
        // Add column specific search
        d.columns[colNumber].search.value = '= 0';
        // Clear global search
        d.search.value = '';
    }
}

// Widget search_component "online = 0|1" (spaces — rewrite before multi-term OR)
var displaysOnlineFilter = function(colNumber, d){
    if(d.search.value.match(/^online = 0$/))
    {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
    if(d.search.value.match(/^online = 1$/))
    {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    }
}

var vendorFilter = function(colNumber, d){
    // Get search value and convert to lowercase for case-insensitive matching
    var searchValue = d.search.value.trim();
    if(!searchValue) return;
    
    // IMPORTANT: Only intercept if search is clearly a single vendor identifier
    // Don't interfere with multi-word searches or searches that might match other columns
    
    // Check if search value looks like a vendor code (hex) - 2-4 hex characters
    // ONLY process if the search is ONLY a hex code (no other characters)
    var isHexCode = /^[0-9a-f]{2,4}$/i.test(searchValue);
    
    if(isHexCode) {
        // If search value looks like a vendor code (hex), search directly
        // Backend uses exact match (=) for column searches without wildcards
        d.columns[colNumber].search.value = searchValue;
        d.search.value = '';
        return;
    }
    
    // For vendor names, ONLY process if:
    // 1. Search is a single word (no spaces, no special chars that suggest it's a model)
    // 2. Search is short (likely a vendor name, not a model number)
    // 3. Search exactly matches a known vendor name (not partial)
    
    // Skip if contains spaces, numbers mixed with letters (like "U2422HE"), or special chars
    if(/\s/.test(searchValue) || /\d/.test(searchValue) || /[^a-z0-9]/i.test(searchValue)) {
        // Contains spaces, numbers, or special chars - likely not a vendor name search
        return;
    }
    
    // Only process short searches (vendor names are typically short)
    if(searchValue.length > 15) return; // Too long to be a vendor name
    
    // Create reverse lookup: vendor name to code(s)
    var vendorNameToCodes = {};
    for(var code in display_vendors) {
        var name = display_vendors[code].toLowerCase();
        // Remove asterisk from unverified vendors for matching
        name = name.replace(/\*$/, '');
        if(!vendorNameToCodes[name]) {
            vendorNameToCodes[name] = [];
        }
        vendorNameToCodes[name].push(code);
    }
    
    // Check if search value EXACTLY matches a vendor name (case-insensitive)
    var searchLower = searchValue.toLowerCase();
    var matchingCodes = [];
    
    // Only do exact match - don't do partial matching to avoid interfering with normal searches
    if(vendorNameToCodes[searchLower]) {
        matchingCodes = vendorNameToCodes[searchLower];
    }
    
    // If we found matching vendor codes, search for them
    if(matchingCodes.length > 0) {
        // Remove duplicates
        matchingCodes = matchingCodes.filter(function(value, index, self) {
            return self.indexOf(value) === index;
        });
        
        // If only one code, use exact match
        if(matchingCodes.length === 1) {
            d.columns[colNumber].search.value = matchingCodes[0];
            d.search.value = '';
        } else {
            // Multiple codes - use the first one
            // TODO: Backend would need to support OR logic for multiple vendor codes
            d.columns[colNumber].search.value = matchingCodes[0];
            d.search.value = '';
        }
    }
    // If no match, don't interfere - let normal search work across all columns
}

var uiResolutionFilter = function(colNumber, d){
    var searchValue = d.search.value.trim();
    // Only apply if search value looks like a resolution (contains 'x' and numbers)
    if(searchValue && /^\d+x\d+/.test(searchValue)) {
        // Tablequery: % triggers LIKE (matches "2560 x 1440" or "2560x1440")
        var match = searchValue.match(/(\d+)\s*x\s*(\d+)/i);
        d.columns[colNumber].search.value = match ? (match[1] + '%' + match[2]) : searchValue;
        d.search.value = '';
    }
}

var nativeResolutionFilter = function(colNumber, d){
    var searchValue = d.search.value.trim();
    if(!searchValue) return; // Don't interfere with empty searches
    
    // ONLY process if search has native_ prefix - don't intercept normal searches
    // This ensures normal searches work across all columns
    if(/^native_/.test(searchValue)) {
        // Extract resolution; accept native_2560x1440, native_2560_1440, native_2560 x 1440
        var resolution = searchValue.replace(/^native_/, '').trim();
        var match = resolution.match(/(\d+)\s*[x_]\s*(\d+)/i);
        // % → LIKE so spaced and compact DB values both match
        d.columns[colNumber].search.value = match ? (match[1] + '%' + match[2]) : resolution.replace(/\s+/g, 'x');
        // Clear global search to prevent matching other columns
        d.search.value = '';
        // Explicitly clear search on other resolution columns to prevent cross-matching
        $.each(d.columns, function(index, column) {
            if(index !== colNumber && column.name) {
                // Clear search on current_resolution and ui_resolution columns if they exist
                if(column.name === 'displays.current_resolution' || column.name === 'displays.ui_resolution') {
                    column.search.value = '';
                }
            }
        });
        return; // Exit early to prevent further processing
    }
    
    // REMOVED: Direct resolution pattern matching (e.g., "2560x1440")
    // This was interfering with normal searches. Only process native_ prefixed searches.
    // Normal searches should search all columns by default.
}

// Lookup table for display vendors
// Vendor codes are EDID manufacturer IDs (hex values)
// Reliable sources for vendor code verification:
// - Linux Hardware EDID Repository: https://github.com/linuxhw/EDID
// - Hardinfo2 EDID vendor codes: https://github.com/lpereira/hardinfo2 (deps/sysobj_early/edid.c)
// - VESA DisplayID Standard (official EDID vendor ID registry)
// - edid-decode tool source: https://git.linuxtv.org/edid-decode.git
// 
// Unverified vendor codes are marked with an asterisk (*) and should be verified
// before removing the asterisk. Unverified codes are based on common patterns
// but may not be 100% accurate.
var display_vendors = {
    "472": "Acer",
    "6161706c": "AirPlay",
    "5e3": "AOC",
    "610": "Apple",
    "24d3": "ASK Proxima",
    "469": "Asus",
    "6b3": "Asus",
    "68c": "Atlona",
    "9d1": "BenQ",
    "2301": "Blackmagic Design",
    "2247": "Bush",
    "c87": "Christie",
    "e11": "Compaq",
    "d82": "CompuLab",
    "ca9": "Crestron",
    "20e3": "CRUA",
    "10ac": "Dell",
    "1263": "Digital Dream Co. Europe",
    "15c3": "Eizo",
    "4ca3": "Epson",
    "170e": "Extron",
    "1ab3": "Fujitsu",
    "7fff": "Haier",
    "2264": "HannsG",
    "22f0": "HP",
    "220e": "HP",
    "511": "HP",
    "22f6": "Huawei",
    "2034": "Huion",
    "1203": "IC Intracom",
    "26cd": "iiyama",
    "6474": "InnoView",
    "4249": "Insignia",
    "859": "Insignia",
    "25d8": "KanexPro",
    "2db2": "Kramer Electronics",
    "4193": "Kwumsy",
    "1358": "KYY",
    "3023": "LaCie",
    "30ae": "Lenovo",
    "1e6d": "LG",
    "9e6d": "LG",
    "55a3": "LG",
    "328d": "Logitech",
    "3698": "Matrox",
    "34a4": "Medion",
    "34ac": "Mitsubishi",
    "3669": "MSI",
    "38a3": "NEC",
    "3dce": "ONN",
    "3e8d": "Optoma",
    "34a9": "Panasonic",
    "6318": "Panasonic",
    "410c": "Philips",
    "41d2": "Planar",
    "4c2d": "Samsung",
    "4e14": "Sceptre",
    "4d10": "Sharp",
    "4c49": "SMART Technologies",
    "4dd9": "Sony",
    "5262": "Toshiba",
    "5a63": "ViewSonic",
    "a8c": "Vivo",
    "10cc": "Vivo",
    "593a": "Vizio",
    "5c23": "Wacom",
    "5c85": "Westinghouse",
    // Additional vendor codes - unverified (marked with *)
    "20a3": "Acer*",
    "3674": "Acer*",
    "58b3": "Acer*",
    "4a8b": "Acer*",
    "2685": "Acer*",
    "25cf": "Acer*",
    "5873": "Acer*",
    "48f4": "Acer*",
    "1c54": "Acer*",
    "1ee4": "Acer*",
    "4954": "Acer*",
    "54e4": "Acer*",
    "d33": "Acer*",
    "4e8b": "Acer*",
    "4f2e": "Acer*",
    "2a59": "Acer*",
    "4f4": "Acer*",
    "5e78": "Acer*",
    "2163": "Acer*",
    "370c": "Acer*",
    "30e9": "Eizo*",
    "4d79": "Eizo*",
    "5e74": "Eizo*"
}

// Widget now generates links with native_ prefix, so no modification needed

// Override data function to handle native_ hash format
// This ensures native resolution searches only match the native column
$(document).on('appReady', function(e, lang) {
    // Only run on displays_info listing pages (not on client detail tabs)
    if(window.location.pathname.indexOf('/show/listing/displays_info/') === -1 || 
       window.location.pathname.indexOf('/clients/detail/') !== -1) {
        return;
    }
    
    // Wait for DataTable to be initialized, then hook into the data function
    setTimeout(function() {
        try {
            // Check if DataTable exists and is actually a DataTable instance
            var $table = $('.table');
            if($table.length === 0) {
                return;
            }
            
            // Check if it's actually a DataTable (not just a regular HTML table)
            var oTable = null;
            try {
                oTable = $table.DataTable();
            } catch(e) {
                // Not a DataTable, skip
                return;
            }
            
            if(!oTable) {
                return;
            }
            
            // Get settings safely - check if it exists first
            var settings = null;
            try {
                if(oTable.settings && typeof oTable.settings === 'function') {
                    var settingsArray = oTable.settings();
                    if(settingsArray && settingsArray.length > 0) {
                        settings = settingsArray[0];
                    }
                }
            } catch(e) {
                // Settings not accessible yet, skip
                return;
            }
            
            if(!settings || !settings.ajax || typeof settings.ajax !== 'object') {
                return;
            }
            
            var ajaxSettings = settings.ajax;
            // Check if data function exists and is a function before accessing
            if(!ajaxSettings || typeof ajaxSettings.data !== 'function') {
                return;
            }
            var originalDataFunction = ajaxSettings.data;
            
            // Override data function to handle native_ hash format
            // Store reference to original function to preserve DataTables context
            var originalDataFunctionBound = originalDataFunction;
            
            ajaxSettings.data = function(d) {
                // First, call the original function to preserve all existing behavior
                // Use settings as context (not ajaxSettings) to match DataTables expectations
                var result = d;
                try {
                    if(originalDataFunctionBound && typeof originalDataFunctionBound === 'function') {
                        // Call with settings as context (DataTables expects this)
                        result = originalDataFunctionBound.call(settings, d);
                        // If original function doesn't return anything, use d
                        if(result === undefined || result === null) {
                            result = d;
                        }
                    }
                } catch(e) {
                    // If original function fails, use d as-is and continue
                    result = d;
                }
                
                // Now handle native_ prefix searches
                // Only process if we have valid data structure
                if(result && typeof result === 'object' && result.columns && Array.isArray(result.columns)) {
                    if(result.search && result.search.value) {
                        var searchValue = String(result.search.value).trim();
                        
                        if(/^native_/.test(searchValue)) {
                            var resolution = searchValue.replace(/^native_/, '').trim();
                            var match = resolution.match(/(\d+)\s*x\s*(\d+)/i);
                            
                            if(match) {
                                resolution = match[1] + '%' + match[2];
                            } else {
                                resolution = resolution.replace(/\s+/g, 'x');
                            }
                            
                            // Find native column and set search
                            for(var idx = 0; idx < result.columns.length; idx++) {
                                var column = result.columns[idx];
                                if(!column || !column.name) continue;
                                
                                if(column.name === 'displays.native' || 
                                   (column.name.indexOf('native') !== -1 && column.name.indexOf('displays') !== -1)) {
                                    if(!column.search) column.search = {};
                                    column.search.value = resolution;
                                    break;
                                }
                            }
                            
                            // Clear global search
                            if(result.search) {
                                result.search.value = '';
                            }
                        }
                    }
                }
                
                return result;
            };
        } catch(err) {
            // Silently fail - don't break the page if we can't hook in
            console.error('Error setting up displays_info data override:', err);
        }
        
        // Function to process hash and trigger search
        var processHash = function() {
            if(!window.location.hash || !window.location.hash.substring(1)) {
                return;
            }
            
            var hash = decodeURIComponent(window.location.hash.substring(1));
            
            // If hash is a resolution pattern without native_ prefix, add it
            if(/^\d+[\sx]\d+/.test(hash) && !/^native_/.test(hash)) {
                hash = 'native_' + hash;
                window.location.hash = hash;
            }
            
            // Wait for DataTable to be ready, then set search and trigger
            var trySearch = function(attempts) {
                attempts = attempts || 0;
                if(attempts > 10) return;
                
                try {
                    var oTable = $('.table').DataTable();
                    if(!oTable) {
                        setTimeout(function() { trySearch(attempts + 1); }, 100);
                        return;
                    }
                    
                    var searchInput = $('.dataTables_filter input');
                    if(searchInput.length > 0) {
                        searchInput.val(hash);
                        oTable.search(hash).draw();
                    }
                } catch(e) {
                    setTimeout(function() { trySearch(attempts + 1); }, 100);
                }
            };
            
            trySearch();
        };
        
        // Handle hash-based searches from widget clicks on initial load
        setTimeout(processHash, 300);
        
        // Also listen for hash changes (when clicking widget links)
        $(window).on('hashchange', processHash);
    }, 300);
});
