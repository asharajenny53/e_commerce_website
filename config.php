<?php
/**
 * Paw Perfect - configuration
 * ------------------------------------------------------------
 * WampServer 3.1.9 defaults: user "root", empty password.
 * MySQL 5.7 runs on port 3306, MariaDB 10.3 on port 3307.
 * The app tries each port in DB_PORTS until one connects.
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORTS', '3306,3307');      // tried in this order
define('DB_NAME', 'pawperfect');
define('DB_USER', 'root');
define('DB_PASS', '');

define('SITE_NAME', 'Paw Perfect');
define('CURRENCY', '₹');

// Folder name inside C:\wamp64\www  (http://localhost/pawperfect/)
define('BASE_URL', '/pawperfect');

// Uploads
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('MAX_UPLOAD_BYTES', 3 * 1024 * 1024); // 3 MB

// Set to false once the site is live
define('DEBUG', true);

date_default_timezone_set('Asia/Kolkata');
