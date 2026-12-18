<?php
// Copy this file to config/config.php and fill in your values.
// config/config.php is ignored by git so passwords never reach GitHub.

return [
    // RDS endpoint, e.g. campus-db.abc123xyz.us-east-1.rds.amazonaws.com
    // Use 'localhost' when running on XAMPP.
    'db_host'    => 'localhost',
    'db_name'    => 'campus_marketplace',
    'db_user'    => 'root',
    'db_pass'    => '',

    // Leave s3_bucket empty to store images in the local uploads/ folder (XAMPP).
    'aws_region' => 'us-east-1',
    's3_bucket'  => '',
];
