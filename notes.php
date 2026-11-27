<?php
// notes.php - notes of a subject
require "config.php";
$uid = need_user();
$a = $in["action"] ?? "";

if ($a == "list") {   // pinned notes first
    $s = $pdo->prepare("SELECT n.* FROM notes n JOIN classes c ON n.class_id = c.id
                        WHERE n.class_id = ? AND c.user_id = ? ORDER BY n.pinned DESC, n.id DESC");
    $s->execute([intval($in["class_id"] ?? 0), $uid]);
    out(["ok" => true, "notes" => $s->fetchAll()]);
}

if ($a == "pinned") {   // for the Home screen
    $s = $pdo->prepare("SELECT n.*, c.subject FROM notes n JOIN classes c ON n.class_id = c.id
                        WHERE c.user_id = ? AND c.archived = 0 AND n.pinned = 1 ORDER BY n.id DESC");
    $s->execute([$uid]);
    out(["ok" => true, "notes" => $s->fetchAll()]);
}

if ($a == "save") {   // id = 0 -> new note
    $id = intval($in["id"] ?? 0);
    $cid = intval($in["class_id"] ?? 0);
    $own = $pdo->prepare("SELECT id FROM classes WHERE id = ? AND user_id = ?");
    $own->execute([$cid, $uid]);
    if (!$own->fetch()) fail("Subject not found");
    $text = trim($in["text"] ?? "");
    if ($text == "") fail("Write a note first");
    $lead = intval($in["lead_sec"] ?? 0);
    if ($lead > 0 && $lead < 30) $lead = 30;     // the minimum reminder time is 30 seconds
    $f = [$text, intval($in["pinned"] ?? 0), intval($in["remind_at"] ?? 0), $lead];
    if ($id > 0) {
        $pdo->prepare("UPDATE notes n JOIN classes c ON n.class_id = c.id
                       SET n.text=?, n.pinned=?, n.remind_at=?, n.lead_sec=? WHERE n.id=? AND c.user_id=?")
            ->execute(array_merge($f, [$id, $uid]));
        out(["ok" => true, "id" => $id]);
    }
    $pdo->prepare("INSERT INTO notes (text, pinned, remind_at, lead_sec, class_id) VALUES (?,?,?,?,?)")
        ->execute(array_merge($f, [$cid]));
    out(["ok" => true, "id" => (int)$pdo->lastInsertId()]);
}

if ($a == "pin") {
    $pdo->prepare("UPDATE notes n JOIN classes c ON n.class_id = c.id SET n.pinned = ? WHERE n.id = ? AND c.user_id = ?")
        ->execute([intval($in["pinned"] ?? 0), intval($in["id"] ?? 0), $uid]);
    out(["ok" => true]);
}

if ($a == "delete") {
    $pdo->prepare("DELETE n FROM notes n JOIN classes c ON n.class_id = c.id WHERE n.id = ? AND c.user_id = ?")
        ->execute([intval($in["id"] ?? 0), $uid]);
    out(["ok" => true]);
}

fail("Unknown action");
