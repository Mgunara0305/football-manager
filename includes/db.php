<?php
// db.php — Database connection
// Edit these credentials to match your local setup

define('DB_HOST', 'localhost:4306'); 
define('DB_USER', 'root');        // your MySQL username
define('DB_PASS', '');            // your MySQL password
define('DB_NAME', 'football_manager');

function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('<div style="font-family:sans-serif;padding:2rem;color:#c0392b;">
                <h2>Database Connection Failed</h2>
                <p>' . $conn->connect_error . '</p>
                <p>Check your credentials in <code>includes/db.php</code></p>
            </div>');
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}
?>
