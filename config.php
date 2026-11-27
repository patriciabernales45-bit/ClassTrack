<?php
// ---------------------------------------------------------------
// config.php  -  connects to MySQL and gives the other files some helpers.
// Every other file starts with:  require "config.php";
// ---------------------------------------------------------------
header("Content-Type: application/json; charset=utf-8");

$DB_HOST = "localhost";
$DB_NAME = "classtrack";
$DB_USER = "root";   // XAMPP default
$DB_PASS = "";       // XAMPP default is empty. If you set a MySQL password, type it here.

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    echo json_encode(["ok" => false, "error" => "Database connection failed. Is MySQL running and is the schema imported?"]);
    exit;
}

// The app sends its data as JSON in the request body; $in is that data as a PHP array.
$in = json_decode(file_get_contents("php://input"), true) ?? [];

function out($data) { echo json_encode($data); exit; }                       // send an answer and stop
function fail($message) { out(["ok" => false, "error" => $message]); }       // send an error and stop

// Checks the user_id + token the app sends. Returns the user id, or stops with an error.
function need_user() {
    global $pdo, $in;
    $id = intval($in["user_id"] ?? 0);
    $token = $in["token"] ?? "";
    $s = $pdo->prepare("SELECT id FROM users WHERE id = ? AND token = ?");
    $s->execute([$id, $token]);
    if (!$s->fetch()) fail("Please log in again");
    return $id;
}
