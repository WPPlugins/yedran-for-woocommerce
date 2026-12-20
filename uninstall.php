<?php

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-yedran-wc-connection.php';

Yedran_WC_Connection::notify_disconnect();
Yedran_WC_Connection::forget();
