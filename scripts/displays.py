#!/usr/local/munkireport/munkireport-python3

"""
Extracts information about the external displays from System Profiler
"""

import sys
import os
import re
import subprocess
import plistlib
import platform
import datetime

sys.path.insert(0, '/usr/local/munkireport')

from munkilib import FoundationPlist



def parse_resolution_wh(value):
    '''Parse "W x H" (optional " @ Hz") from System Profiler strings.'''
    if not value:
        return None
    match = re.search(r'(\d+)\s*[x×]\s*(\d+)', str(value))
    if not match:
        return None
    return int(match.group(1)), int(match.group(2))


def apply_retina_from_scale(display):
    '''Modern macOS no longer puts "Retina" in SP strings; infer from HiDPI scale.

    Native pixels (_spdisplays_pixels) vs UI resolution (_spdisplays_resolution):
    both axes scale >= 1.5 means HiDPI / Retina-class output (avoids rotation false positives).
    '''
    if display.get('retina') == 1:
        return
    native = parse_resolution_wh(display.get('native'))
    ui = parse_resolution_wh(
        display.get('ui_resolution') or display.get('current_resolution')
    )
    if not native or not ui or ui[0] <= 0 or ui[1] <= 0:
        return
    if (native[0] / float(ui[0]) >= 1.5 and native[1] / float(ui[1]) >= 1.5):
        display['retina'] = 1

def get_displays_info():
    '''Uses system profiler to get display info for this machine.'''
    cmd = ['/usr/sbin/system_profiler', 'SPDisplaysDataType', '-xml']
    proc = subprocess.Popen(cmd, shell=False, bufsize=-1,
                            stdin=subprocess.PIPE,
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    (output, unused_error) = proc.communicate()
    try:

        plist = plistlib.loads(output)
        # system_profiler xml is an array
        sp_dict = plist[0]
        items = sp_dict['_items']
        return items
    except Exception:
        return {}

def flatten_displays_info(array, localization):
    '''Un-nest displays, return array with objects with relevant keys'''
    out = []
    for obj in array:
        display = {}
        for item in obj:
            if item == '_items':
                out = out + flatten_displays_info(obj['_items'], localization)
            elif item == 'spdisplays_ndrvs':
                out = out + flatten_displays_info(obj['spdisplays_ndrvs'], localization)
            elif item == '_spdisplays_displayport_device':
                out = out + flatten_displays_info(obj['_spdisplays_displayport_device'], localization)

            elif item == 'spdisplays_display-serial-number' or item == "_spdisplays_display-serial-number":
                display['display_serial'] = obj[item]
            elif item == '_spdisplays_display-vendor-id':
                # 756e6b6e is used to show display is virtual display
                if obj[item] == "756e6b6e":
                    display['virtual_device'] = 1
                    display['vendor'] = "Virtual Display"
                elif obj[item] == "6161706c":
                    # 6161706c is an AirPlay display
                    display['virtual_device'] = 1
                    display['vendor'] = obj[item].strip()
                else:
                    try:
                        display['virtual_device'] = to_bool(obj['_spdisplays_virtualdevice'])
                        display['vendor'] = obj[item].strip()
                    except KeyError as error:
                        display['vendor'] = obj[item].strip()

                # Get Internal/External
                try:
                    display['type'] = type_get(obj['spdisplays_builtin'])
                except KeyError as error:
                    try:
                        if obj.get('spdisplays_display-serial-number', None):
                            display['type'] = 1 #External
                        elif obj['_spdisplays_display-vendor-id'] == "610":
                            display['type'] = 0 #Internal
                        else:
                            display['type'] = 1 #External
                    except KeyError as error: # This catches the error for 10.6 where there is no vendor for built-in displays
                        display['type'] = 0 #Internal

            elif item == '_name' and obj[item] != "spdisplays_displayport_info" and obj[item] != "spdisplays_display_connector" and not obj[item].startswith('kHW_') and not obj[item].startswith('NVIDIA')  and not obj[item].startswith('AMD') and not obj[item].startswith('ATI') and not obj[item].startswith('Intel'):
                if obj[item] == "spdisplays_display":
                    display['model'] = "Virtual Display"
                else:
                    display['model'] = obj[item].strip()

                try:
                    display['display_asleep'] = to_bool(obj['spdisplays_asleep'])
                except KeyError as error:
                    display['display_asleep'] = 0

                # Set inital Retina
                display['retina'] = 0
                
            elif item == '_spdisplays_pixels':
                display['native'] = obj[item].strip()

            elif item == 'spdisplays_pixelresolution':
                # Legacy: older macOS put "Retina" in this localized string
                if "etina" in obj[item]:
                    display['retina'] = 1

            elif item == 'spdisplays_retina':
                # Only promote to Yes — do not clobber legacy "etina" matches
                if to_bool(obj[item]):
                    display['retina'] = 1

            elif item == 'spdisplays_resolution':
                try:
                    try:
                        display['current_resolution'] = localization[obj[item]].strip()
                    except KeyError as error:
                        display['current_resolution'] = obj[item].strip()
                except KeyError as error:
                    display['current_resolution'] = obj[item].strip()

            elif item == '_spdisplays_resolution':
                try:
                    try:
                        display['ui_resolution'] = localization[obj[item]].strip()
                    except KeyError as error:
                        display['ui_resolution'] = obj[item].strip()
                except KeyError as error:
                    display['ui_resolution'] = obj[item].strip()

            elif item == 'spdisplays_depth':
                try:
                    display['color_depth'] = localization[obj[item]].strip()
                except KeyError as error:
                    display['color_depth'] = obj[item].strip()
            elif item == 'spdisplays_display_type':
                try:
                    display['display_type'] = localization[obj[item]].strip()
                except KeyError as error:
                    display['display_type'] = obj[item].strip()
                # Legacy: older macOS put "Retina" in display type
                if "etina" in obj[item]:
                    display['retina'] = 1
            elif item == 'spdisplays_main':
                display['main_display'] = to_bool(obj[item])
            elif item == 'spdisplays_mirror':
                display['mirror'] = to_bool(obj[item])
            elif item == 'spdisplays_mirror_status':
                try:
                    display['mirror_status'] = localization[obj[item]].strip()
                except KeyError as error:
                    display['mirror_status'] = obj[item].strip()
            elif item == 'spdisplays_online':
                display['online'] = to_bool(obj[item])
            elif item == 'spdisplays_interlaced':
                display['interlaced'] = to_bool(obj[item])
            elif item == 'spdisplays_rotation':
                display['rotation_supported'] = to_bool(obj[item])
            elif item == 'spdisplays_television':
                display['television'] = to_bool(obj[item])
            elif item == 'spdisplays_ambient_brightness':
                display['ambient_brightness'] = to_bool(obj[item])
            elif item == 'spdisplays_automatic_graphics_switching':
                display['automatic_graphics_switching'] = to_bool(obj[item])
            elif item == '_spdisplays_EDR_Enabled':
                display['edr_enabled'] = to_bool(obj[item])
            elif item == '_spdisplays_EDR_Limit':
                display['edr_limit'] = float(obj[item])
            elif item == '_spdisplays_EDR_Supported':
                display['edr_supported'] = to_bool(obj[item])
            elif item == 'spdisplays_connection_type':
                try:
                    display['connection_type'] = localization[obj[item]].strip()
                except KeyError as error:
                    display['connection_type'] = obj[item].strip()                    
            elif item == 'spdisplays_displayport_DPCD_version':
                display['dp_dpcd_version'] = obj[item].strip()
            elif item == 'spdisplays_displayport_current_bandwidth':
                display['dp_current_bandwidth'] = obj[item].strip()
            elif item == 'spdisplays_displayport_current_lanes':
                display['dp_current_lanes'] = int(obj[item])
            elif item == 'spdisplays_displayport_current_spread':
                display['dp_current_spread'] = obj[item].strip()
            elif item == 'spdisplays_displayport_hdcp_capability':
                display['dp_hdcp_capability'] = to_bool(obj[item])
            elif item == 'spdisplays_displayport_max_bandwidth':
                display['dp_max_bandwidth'] = obj[item].strip()
            elif item == 'spdisplays_displayport_max_lanes':
                display['dp_max_lanes'] = int(obj[item])
            elif item == 'spdisplays_displayport_max_spread':
                display['dp_max_spread'] = obj[item].strip()
            elif item == 'spdisplays_dynamic_range':
                try:
                    display['dynamic_range'] = localization[obj[item]].strip()
                except KeyError as error:
                    display['dynamic_range'] = obj[item] .strip()
            elif item == 'spdisplays_displayport_adapter_firmware_version':
                display['dp_adapter_firmware_version'] = obj[item].strip()

            elif item == '_spdisplays_display-week':
                # Manufactured section
                # from https://en.wikipedia.org/wiki/Extended_Display_Identification_Data#EDID_1.4_data_format
                # If week is 0 or 255, year is the model year.
                if int(obj['_spdisplays_display-week']) == 255 or int(obj['_spdisplays_display-week']) == 0:
                    if str(obj['_spdisplays_display-year']) != "0":
                        display['manufactured'] = str(obj['_spdisplays_display-year']) + ' Model'
                else:
                    mfg_date = datetime.datetime.strptime(obj['_spdisplays_display-year'] + '-' + obj['_spdisplays_display-week'] + "-" + str(1) , "%Y-%W-%w")
                    display['manufactured'] = str(mfg_date.year) + "-" + str(mfg_date.month)

        # Check for Apple Studio Display
        if 'model' in display and display['model'] == "Studio Display" and 'vendor' in display and display['vendor'] == "610":
            try:
                display.update(get_Studio_Display_iBridge_data(display['display_serial']))
            except Exception:
                pass

        if display:
            # Fallback when SP no longer labels Retina in pixelresolution/display_type
            apply_retina_from_scale(display)
            out.append(display)

    return out

def get_Studio_Display_iBridge_data(display_serial_number):
    cmd = ['/usr/libexec/remotectl', 'dumpstate']
    proc = subprocess.Popen(cmd, shell=False, bufsize=-1,
                            stdin=subprocess.PIPE,
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    (output, unused_error) = proc.communicate()

    out = {}

    for ibridge in output.decode().split("UUID: "):

        # We need to get only the Studio Display's iBridge
        if "DeviceClass => AppleDisplay" in ibridge and display_serial_number in ibridge:

            for item in ibridge.split('\n'):
                if 'HWModel => ' in item:
                    out['hardware_model'] = item.replace('HWModel => ', "").strip()
                elif 'RegionInfo => ' in item:
                    out['region_info'] = item.replace('RegionInfo => ', "").strip()
                elif 'OSVersion => ' in item:
                    out['os_version'] = item.replace('OSVersion => ', "").strip()
                elif 'Product Type: ' in item:
                    out['model_identifier'] = item.replace('Product Type: ', "").strip()
                elif 'ModelNumber => ' in item:
                    out['model_number'] = item.replace('ModelNumber => ', "").strip()

    return out

def to_bool(s):
    if s == True or s == "spdisplays_yes" or s == "spdisplays_on" or s == 'spdisplays_supported' or s == 'spdisplays_supported' or s == 'spdisplays_displayport_hdcp_capable':
        return 1
    else:
        return 0

def type_get(s):
    if s == "spdisplays_yes":
        return 0
    else:
        return 1

def main():
    """Main"""

    # Get results
    result = dict()
    info = get_displays_info()

    # Read in English localizations from SystemProfiler
    if os.path.isfile('/System/Library/SystemProfiler/SPDisplaysReporter.spreporter/Contents/Resources/en.lproj/Localizable.strings'):
        localization = FoundationPlist.readPlist('/System/Library/SystemProfiler/SPDisplaysReporter.spreporter/Contents/Resources/en.lproj/Localizable.strings')
    elif os.path.isfile('/System/Library/SystemProfiler/SPDisplaysReporter.spreporter/Contents/Resources/English.lproj/Localizable.strings'):
        localization = FoundationPlist.readPlist('/System/Library/SystemProfiler/SPDisplaysReporter.spreporter/Contents/Resources/English.lproj/Localizable.strings')
    elif os.path.isfile('/System/Library/SystemProfiler/SPDisplaysReporter.spreporter/Contents/Resources/Localizable.loctable'):
        localization_dict = FoundationPlist.readPlist('/System/Library/SystemProfiler/SPDisplaysReporter.spreporter/Contents/Resources/Localizable.loctable')
        if "en" in localization_dict:
            localization = localization_dict["en"]
        elif "English" in localization_dict:
            localization = localization_dict["English"]
        else:
            localization = {}
    else:
        localization = {}

    result = flatten_displays_info(info, localization)

    # Write displays results to cache

    cachedir = '%s/cache' % os.path.dirname(os.path.realpath(__file__))
    output_plist = os.path.join(cachedir, 'displays.plist')
    with open(output_plist, 'wb') as fp:
        plistlib.dump(result, fp, fmt=plistlib.FMT_XML)
    #print plistlib.writePlistToString(result)
    

if __name__ == "__main__":
    main()
