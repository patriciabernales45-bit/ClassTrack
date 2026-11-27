<?php
// classes.php - list / save / delete classes, and the History
require "config.php";
$uid = need_user();
$a = $in["action"] ?? "";
$DAY_NAMES = [1 => "Sun", 2 => "Mon", 3 => "Tue", 4 => "Wed", 5 => "Thu", 6 => "Fri", 7 => "Sat"];

function fmt_time($m) { $h = intdiv($m, 60); $h12 = ($h % 12 == 0) ? 12 : $h % 12; return $h12 . ":" . sprintf("%02d", $m % 60) . ($h >= 12 ? " PM" : " AM"); }

if ($a == "list") {
    // 1) anything past its "Valid Until" date moves to History (archived = 1)
    $pdo->prepare("UPDATE classes SET archived = 1 WHERE user_id = ? AND archived = 0 AND until_date < CURDATE()")->execute([$uid]);
    // 2) send the active classes (archived = 0) or the History (archived = 1)
    $s = $pdo->prepare("SELECT * FROM classes WHERE user_id = ? AND archived = ? ORDER BY start_min");
    $s->execute([$uid, intval($in["archived"] ?? 0)]);
    out(["ok" => true, "classes" => $s->fetchAll()]);
}

if ($a == "save") {   // id = 0 -> new class, id > 0 -> update
    $id = intval($in["id"] ?? 0);
    $subject = trim($in["subject"] ?? "");
    $days = array_values(array_filter(array_map("intval", explode(",", $in["days"] ?? ""))));
    $start = intval($in["start_min"] ?? 0);
    $end = intval($in["end_min"] ?? 0);
    $from = ($in["from_date"] ?? "") ?: date("Y-m-d");
    $until = $in["until_date"] ?? "";
    $lead = intval($in["lead_sec"] ?? 600);

    if ($subject == "") fail("Please enter a subject");
    if (count($days) == 0) fail("Pick at least one day");
    if ($end <= $start) fail("The end time must be later than the start time");
    if ($until == "") fail("Valid Until date is required");
    if ($until < $from) fail("Valid Until can't be before the first day");
    if ($lead < 30) $lead = 30;      // the minimum reminder time is 30 seconds

    // ---- OVERLAP CHECK: two classes cannot use the same day at the same time ----
    $s = $pdo->prepare("SELECT subject, days, start_min, end_min FROM classes
                        WHERE user_id = ? AND archived = 0 AND id <> ?
                        AND start_min < ? AND end_min > ?
                        AND from_date <= ? AND until_date >= ?");
    $s->execute([$uid, $id, $end, $start, $until, $from]);
    foreach ($s->fetchAll() as $o) {
        $shared = array_intersect($days, array_map("intval", explode(",", $o["days"])));
        if (count($shared) > 0) {
            $names = implode(", ", array_map(fn($d) => $DAY_NAMES[$d] ?? "?", $shared));
            fail("Schedule conflict: \"" . $o["subject"] . "\" already uses " . $names . " " .
                 fmt_time($o["start_min"]) . " - " . fmt_time($o["end_min"]) . ". Please choose a different time.");
        }
    }

    $f = [$subject, implode(",", $days), $start, $end, trim($in["room"] ?? ""), trim($in["instructor"] ?? ""),
          trim($in["section"] ?? ""), trim($in["year"] ?? ""), trim($in["sem"] ?? ""), trim($in["code"] ?? ""),
          $from, $until, $lead, intval($in["remind"] ?? 1)];
    if ($id > 0) {
        $sql = "UPDATE classes SET subject=?, days=?, start_min=?, end_min=?, room=?, instructor=?, section=?,
                `year`=?, sem=?, code=?, from_date=?, until_date=?, lead_sec=?, remind=?, archived=0
                WHERE id=? AND user_id=?";
        $pdo->prepare($sql)->execute(array_merge($f, [$id, $uid]));
        out(["ok" => true, "id" => $id]);
    }
    $sql = "INSERT INTO classes (subject, days, start_min, end_min, room, instructor, section, `year`, sem, code,
            from_date, until_date, lead_sec, remind, user_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
    $pdo->prepare($sql)->execute(array_merge($f, [$uid]));
    out(["ok" => true, "id" => (int)$pdo->lastInsertId()]);
}

if ($a == "delete") {
    $pdo->prepare("DELETE FROM classes WHERE id = ? AND user_id = ?")->execute([intval($in["id"] ?? 0), $uid]);
    out(["ok" => true]);
}

if ($a == "history_delete") {   // delete several History rows at once
    foreach (array_map("intval", $in["ids"] ?? []) as $i) {
        $pdo->prepare("DELETE FROM classes WHERE id = ? AND user_id = ? AND archived = 1")->execute([$i, $uid]);
    }
    out(["ok" => true]);
}

fail("Unknown action");
