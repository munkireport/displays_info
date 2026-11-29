<?php

/**
 * Displays module class
 *
 * @package munkireport
 * @author Noel B.A.
 **/
class Displays_info_controller extends Module_controller
{

    /*** Protect methods with auth! ****/
    public function __construct()
    {
        // Store module path
        $this->module_path = dirname(__FILE__);
    }

    /**
     * Default method
     *
     * @author AvB
     **/
    public function index()
    {
        echo "You've loaded the displays_info module!";
    }
    
     /**
     * Get displays for serial_number
     *
     * @param string $serial serial number
     **/
    public function get_data($serial = '')
    {
        // Remove non-serial number characters
        $serial = preg_replace("/[^A-Za-z0-9_\-]/", '', $serial);

        $obj = new View();

        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
            return;
        }
        
        $queryobj = new Displays_info_model();
        
        $sql = "SELECT vendor, type, display_type, display_serial, manufactured, native, ui_resolution, current_resolution, color_depth, connection_type, online, main_display, display_asleep, retina, mirror, mirror_status, interlaced, rotation_supported, television, ambient_brightness, automatic_graphics_switching, virtual_device, edr_supported, edr_enabled, edr_limit,  dp_dpcd_version, dp_current_bandwidth, dp_current_lanes, dp_current_spread, dp_hdcp_capability, dp_max_bandwidth, dp_max_lanes, dp_max_spread, dynamic_range, dp_adapter_firmware_version, displays.timestamp, model, model_number, model_identifier, os_version, region_info, hardware_model 
                FROM displays 
                LEFT JOIN reportdata USING (serial_number)
                ".get_machine_group_filter()."
                AND serial_number = '$serial'";
        
        $displays_tab = $queryobj->query($sql);
        $obj->view('json', array('msg' => $displays_tab)); 
    }
    
    /**
     * Get count of displays
     *
     * @param int $type type 1 is external, type 0 is internal
     **/
    public function get_count($type = 1)
    {
        $obj = new View();

        if (! $this->authorized()) {
            $obj->view('json', array('msg' => array('error' => 'Not authenticated')));
            return;
        }
        
        $dim = new Displays_info_model();
        $obj->view('json', array('msg' => $dim->get_count($type)));
    }

    /**
     * Get display types for widget
     *
     * @return void
     **/
    public function get_type()
    {
        if (! $this->authorized()) {
            jsonView(['error' => 'Not authenticated']);
            return;
        }

        $queryobj = new Displays_info_model();
        $sql = "SELECT COUNT(CASE WHEN type = 0 THEN 1 END) AS count, '0' AS label
                FROM displays
                LEFT JOIN reportdata USING (serial_number)
                ".get_machine_group_filter()."
                AND (virtual_device = 0 OR virtual_device IS NULL)
                AND online = 1
                UNION ALL
                SELECT COUNT(CASE WHEN type = 1 THEN 1 END) AS count, '1' AS label
                FROM displays
                LEFT JOIN reportdata USING (serial_number)
                ".get_machine_group_filter()."
                AND (virtual_device = 0 OR virtual_device IS NULL)
                AND online = 1
                ORDER BY count DESC";

        $out = [];
        foreach ($queryobj->query($sql) as $obj) {
            $out[] = $obj;
        }

        jsonView($out);
    }

    /**
     * Get native resolutions for widget
     *
     * @return void
     **/
    public function get_native_resolution()
    {
        if (! $this->authorized()) {
            jsonView(['error' => 'Not authenticated']);
            return;
        }

        $queryobj = new Displays_info_model();
        $sql = "SELECT COUNT(*) AS count, native
                FROM displays
                LEFT JOIN reportdata USING (serial_number)
                ".get_machine_group_filter()."
                AND (virtual_device = 0 OR virtual_device IS NULL)
                AND online = 1
                AND native <> '' AND native IS NOT NULL
                GROUP BY native
                ORDER BY count DESC";

        $out = [];
        foreach ($queryobj->query($sql) as $obj) {
            if ("$obj->count" !== "0") {
                $obj->native = $obj->native ? $obj->native : 'Unknown';
                $out[] = $obj;
            }
        }

        jsonView($out);
    }

    /**
     * Get UI resolutions for widget
     *
     * @return void
     **/
    public function get_ui_resolution()
    {
        if (! $this->authorized()) {
            jsonView(['error' => 'Not authenticated']);
            return;
        }

        $queryobj = new Displays_info_model();
        $sql = "SELECT COUNT(*) AS count, ui_resolution
                FROM displays
                LEFT JOIN reportdata USING (serial_number)
                ".get_machine_group_filter()."
                AND (virtual_device = 0 OR virtual_device IS NULL)
                AND online = 1
                AND ui_resolution <> '' AND ui_resolution IS NOT NULL
                GROUP BY ui_resolution
                ORDER BY count DESC";

        $out = [];
        foreach ($queryobj->query($sql) as $obj) {
            if ("$obj->count" !== "0") {
                $obj->ui_resolution = $obj->ui_resolution ? $obj->ui_resolution : 'Unknown';
                $out[] = $obj;
            }
        }

        jsonView($out);
    }

    /**
     * Get vendors for widget
     *
     * @return void
     **/
    public function get_vendor()
    {
        if (! $this->authorized()) {
            jsonView(['error' => 'Not authenticated']);
            return;
        }

        // Vendor code to name lookup table (matches JavaScript display_vendors)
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
        $vendor_lookup = array(
            "472" => "Acer",
            "6161706c" => "AirPlay",
            "5e3" => "AOC",
            "610" => "Apple",
            "24d3" => "ASK Proxima",
            "469" => "Asus",
            "6b3" => "Asus",
            "68c" => "Atlona",
            "9d1" => "BenQ",
            "2301" => "Blackmagic Design",
            "2247" => "Bush",
            "c87" => "Christie",
            "e11" => "Compaq",
            "d82" => "CompuLab",
            "ca9" => "Crestron",
            "20e3" => "CRUA",
            "10ac" => "Dell",
            "1263" => "Digital Dream Co. Europe",
            "15c3" => "Eizo",
            "4ca3" => "Epson",
            "170e" => "Extron",
            "1ab3" => "Fujitsu",
            "7fff" => "Haier",
            "2264" => "HannsG",
            "22f0" => "HP",
            "220e" => "HP",
            "511" => "HP",
            "22f6" => "Huawei",
            "2034" => "Huion",
            "1203" => "IC Intracom",
            "26cd" => "iiyama",
            "6474" => "InnoView",
            "4249" => "Insignia",
            "859" => "Insignia",
            "25d8" => "KanexPro",
            "2db2" => "Kramer Electronics",
            "4193" => "Kwumsy",
            "1358" => "KYY",
            "3023" => "LaCie",
            "30ae" => "Lenovo",
            "1e6d" => "LG",
            "9e6d" => "LG",
            "55a3" => "LG",
            "328d" => "Logitech",
            "3698" => "Matrox",
            "34a4" => "Medion",
            "34ac" => "Mitsubishi",
            "3669" => "MSI",
            "38a3" => "NEC",
            "3dce" => "ONN",
            "3e8d" => "Optoma",
            "34a9" => "Panasonic",
            "6318" => "Panasonic",
            "410c" => "Philips",
            "41d2" => "Planar",
            "4c2d" => "Samsung",
            "4e14" => "Sceptre",
            "4d10" => "Sharp",
            "4c49" => "SMART Technologies",
            "4dd9" => "Sony",
            "5262" => "Toshiba",
            "5a63" => "ViewSonic",
            "a8c" => "Vivo",
            "10cc" => "Vivo",
            "593a" => "Vizio",
            "5c23" => "Wacom",
            "5c85" => "Westinghouse",
            // Additional vendor codes - unverified (marked with *)
            "20a3" => "Acer*",
            "3674" => "Acer*",
            "58b3" => "Acer*",
            "4a8b" => "Acer*",
            "2685" => "Acer*",
            "25cf" => "Acer*",
            "5873" => "Acer*",
            "48f4" => "Acer*",
            "1c54" => "Acer*",
            "1ee4" => "Acer*",
            "4954" => "Acer*",
            "54e4" => "Acer*",
            "d33" => "Acer*",
            "4e8b" => "Acer*",
            "4f2e" => "Acer*",
            "2a59" => "Acer*",
            "4f4" => "Acer*",
            "5e78" => "Acer*",
            "2163" => "Acer*",
            "370c" => "Acer*",
            "30e9" => "Eizo*",
            "4d79" => "Eizo*",
            "5e74" => "Eizo*"
        );

        $queryobj = new Displays_info_model();
        $sql = "SELECT COUNT(*) AS count, vendor
                FROM displays
                LEFT JOIN reportdata USING (serial_number)
                ".get_machine_group_filter()."
                AND (virtual_device = 0 OR virtual_device IS NULL)
                AND online = 1
                AND vendor <> '' AND vendor IS NOT NULL
                GROUP BY vendor
                ORDER BY count DESC";

        $out = [];
        foreach ($queryobj->query($sql) as $obj) {
            if ("$obj->count" !== "0") {
                // Translate vendor code to name, or use original if not found
                $vendor_code = $obj->vendor;
                $obj->vendor = isset($vendor_lookup[$vendor_code]) ? $vendor_lookup[$vendor_code] : $vendor_code;
                $out[] = $obj;
            }
        }

        jsonView($out);
    }

    /**
     * Get models for widget
     *
     * @return void
     **/
    public function get_model()
    {
        if (! $this->authorized()) {
            jsonView(['error' => 'Not authenticated']);
            return;
        }

        $queryobj = new Displays_info_model();
        $sql = "SELECT COUNT(*) AS count, model
                FROM displays
                LEFT JOIN reportdata USING (serial_number)
                ".get_machine_group_filter()."
                AND (virtual_device = 0 OR virtual_device IS NULL)
                AND online = 1
                AND model <> '' AND model IS NOT NULL
                GROUP BY model
                ORDER BY count DESC";

        $out = [];
        foreach ($queryobj->query($sql) as $obj) {
            if ("$obj->count" !== "0") {
                $obj->model = $obj->model ? $obj->model : 'Unknown';
                $out[] = $obj;
            }
        }

        jsonView($out);
    }

    /**
     * Get online/offline status for widget
     *
     * @return void
     **/
    public function get_online_status()
    {
        if (! $this->authorized()) {
            jsonView(['error' => 'Not authenticated']);
            return;
        }

        $queryobj = new Displays_info_model();
        $sql = "SELECT COUNT(CASE WHEN online = 1 THEN 1 END) AS count, '1' AS label
                FROM displays
                LEFT JOIN reportdata USING (serial_number)
                ".get_machine_group_filter()."
                AND (virtual_device = 0 OR virtual_device IS NULL)
                UNION ALL
                SELECT COUNT(CASE WHEN online = 0 THEN 1 END) AS count, '0' AS label
                FROM displays
                LEFT JOIN reportdata USING (serial_number)
                ".get_machine_group_filter()."
                AND (virtual_device = 0 OR virtual_device IS NULL)";

        $out = [];
        foreach ($queryobj->query($sql) as $obj) {
            $out[] = $obj;
        }

        jsonView($out);
    }
} // END class displays_info
