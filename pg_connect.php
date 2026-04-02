<?php
$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'ngs';
$user = getenv('DB_USER');
$password = getenv('DB_PASSWORD');

if (!$user || !$password) {
    die('Database credentials not configured. Set DB_USER and DB_PASSWORD environment variables.');
}

$link = pg_connect("host=$host dbname=$dbname user=$user password=$password");

if (!$link) {
    die('Database connection failed.');
}
?>
