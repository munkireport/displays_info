<?php

return array(
    'client_tabs' => array(
        'displays-tab' => array('view' => 'displays_tab', 'i18n' => 'displays_info.displays', 'badge' => 'displays-cnt'),
    ),
    'listings' => array(
        'displays' => array('view' => 'displays_listing', 'i18n' => 'displays_info.displays'),
    ),
    'widgets' => array(
        'external_displays_count' => array('view' => 'external_displays_count_widget'),
        'displays_type' => array('view' => 'displays_type_widget'),
        'displays_native_resolution' => array('view' => 'displays_native_resolution_widget'),
        'displays_ui_resolution' => array('view' => 'displays_ui_resolution_widget'),
        'displays_vendor' => array('view' => 'displays_vendor_widget'),
        'displays_model' => array('view' => 'displays_model_widget'),
        'displays_online_status' => array('view' => 'displays_online_status_widget'),
    ),
    'reports' => array(
        'displays' => array('view' => 'displays_report', 'i18n' => 'displays_info.reporttitle'),
    ),
);
