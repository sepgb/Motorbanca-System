<?php
require_once '../config/live.php';
need('admin');
mb_schema();
header('Content-Type: application/json');
function out($a)
{
    echo json_encode($a);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['error' => 'Invalid request']);
$id = (int)($_POST['mid'] ?? 0);
$rest = trim(preg_replace('#^\s*M\s*/\s*B\s*[-.:]?\s*#i', '', trim($_POST['name'] ?? '')));
$owner = trim($_POST['owner'] ?? '');
$addr = trim($_POST['address'] ?? '');
$con = trim($_POST['contact'] ?? '');
$cap = (int)($_POST['capacity'] ?? 0);
$cid = (int)($_POST['cluster'] ?? 0);
if ($rest === '') out(['field' => 'name', 'error' => 'Enter a name']);
if (strlen($rest) > 45) out(['field' => 'name', 'error' => 'Use 45 characters or fewer']);
if ($owner === '') out(['field' => 'owner', 'error' => 'Enter the owner']);
if (strlen($owner) > 100) out(['field' => 'owner', 'error' => 'Use 100 characters or fewer']);
if (strlen($addr) < 2 || strlen($addr) > 160) out(['field' => 'address', 'error' => 'Enter an address up to 160 characters']);
if (!preg_match('/^[0-9+\-\s()]{7,25}$/', $con)) out(['field' => 'contact', 'error' => 'Enter a valid contact number']);
if ($cap < 1 || $cap > 500) out(['field' => 'capacity', 'error' => 'Capacity must be 1 to 500']);

$s = db()->prepare("SELECT m.status, m.cluster_id, " . PAX_SQL . " pax FROM motorbancas m WHERE m.id=?");
$s->execute([$id]);
$cur = $s->fetch();
if (!$cur) out(['error' => 'Motorbanca not found']);
if ($cap < (int)$cur['pax']) out(['field' => 'capacity', 'error' => 'This boat already has ' . (int)$cur['pax'] . ' passengers on its trip']);

if ($cur['status'] === 'Not Queued') {
    $ok = db()->prepare("SELECT 1 FROM clusters WHERE id=?");
    $ok->execute([$cid]);
    if (!$ok->fetch()) out(['field' => 'cluster', 'error' => 'Choose a cluster']);
} else $cid = (int)$cur['cluster_id'];

try {
    db()->prepare("UPDATE motorbancas SET motorbanca_name=?, owner_name=?, address=?, contact=?, capacity=?, cluster_id=? WHERE id=?")
        ->execute(['M/B ' . $rest, $owner, $addr, $con, $cap, $cid, $id]);
} catch (PDOException $x) {
    if ($x->getCode() == 23000) out(['field' => 'name', 'error' => 'That name is already registered']);
    out(['error' => 'Could not save. Try again']);
}
out(['ok' => true]);