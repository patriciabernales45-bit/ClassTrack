<?php
// auth.php - register, login, get/update/delete the account (with validation)
require "config.php";
$a = $in["action"] ?? "";

// ---- the same rules the app checks; the server checks again so bad data can never be saved ----
function check_name($n)     { if (!preg_match('/^[A-Za-z0-9 ._-]{3,30}$/', $n)) fail("Username must be 3-30 characters (letters, numbers, spaces, . _ -)"); }
function check_email($e)    { if (!filter_var($e, FILTER_VALIDATE_EMAIL) || strlen($e) > 150) fail("Enter a valid email address (example: name@gmail.com)"); }
function check_password($p) {
    if (strlen($p) < 8) fail("Password must be at least 8 characters");
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/[0-9]/', $p)) fail("Password must have at least one letter and one number");
}

if ($a == "register") {
    $name  = trim($in["name"] ?? "");
    $email = strtolower(trim($in["email"] ?? ""));
    $pass  = $in["password"] ?? "";
    check_name($name); check_email($email); check_password($pass);
    $s = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $s->execute([$email]);
    if ($s->fetch()) fail("That email is already registered. Try logging in.");
    $token = bin2hex(random_bytes(16));
    $pdo->prepare("INSERT INTO users (name, email, password_hash, token) VALUES (?,?,?,?)")
        ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $token]);
    out(["ok" => true, "user_id" => (int)$pdo->lastInsertId(), "token" => $token, "name" => $name, "email" => $email]);
}

if ($a == "login") {
    $email = strtolower(trim($in["email"] ?? ""));
    check_email($email);
    $s = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $s->execute([$email]);
    $u = $s->fetch();
    if (!$u) fail("No account found with that email. Please register first.");
    if (!password_verify($in["password"] ?? "", $u["password_hash"])) fail("Wrong password. Please try again.");
    $token = bin2hex(random_bytes(16));   // a fresh key every time you log in
    $pdo->prepare("UPDATE users SET token = ? WHERE id = ?")->execute([$token, $u["id"]]);
    out(["ok" => true, "user_id" => (int)$u["id"], "token" => $token, "name" => $u["name"], "email" => $u["email"]]);
}

// everything below needs a logged-in user
$uid = need_user();

if ($a == "get_user") {
    $s = $pdo->prepare("SELECT id, name, email FROM users WHERE id = ?");
    $s->execute([$uid]);
    out(["ok" => true, "user" => $s->fetch()]);
}

if ($a == "update_user") {
    $name = trim($in["name"] ?? "");
    $email = strtolower(trim($in["email"] ?? ""));
    check_name($name); check_email($email);
    $s = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
    $s->execute([$email, $uid]);
    if ($s->fetch()) fail("That email is already used by another account");
    $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?")->execute([$name, $email, $uid]);
    if (!empty($in["password"])) {
        check_password($in["password"]);
        $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
            ->execute([password_hash($in["password"], PASSWORD_DEFAULT), $uid]);
    }
    out(["ok" => true]);
}

if ($a == "delete_user") {   // classes + notes are removed automatically (ON DELETE CASCADE)
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
    out(["ok" => true]);
}

fail("Unknown action");
