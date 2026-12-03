<?php
// RowerGo – proste API (PHP + MySQL). Wywołanie: api.php?action=bikes
ob_start();
ini_set('display_errors','0');
session_start();
header('Content-Type: application/json; charset=utf-8');

// --- USTAWIENIA BAZY (domyślne dla XAMPP) ---
$DB_HOST = 'localhost';
$DB_NAME = 'rowergo';
$DB_USER = 'root';
$DB_PASS = '';          // w XAMPP domyślnie puste

try {
  $db = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
} catch (Exception $e) { if (ob_get_length()) ob_clean(); http_response_code(500); exit(json_encode(['error' => 'Brak połączenia z bazą: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE)); }

function out($d, $c = 200) { if (ob_get_length()) ob_clean(); http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
set_exception_handler(function ($e) { out(['error' => 'Błąd serwera: ' . $e->getMessage()], 500); });
function body() { return json_decode(file_get_contents('php://input'), true) ?: []; }
function uid() { if (empty($_SESSION['uid'])) out(['error' => 'Zaloguj się'], 401); return (int)$_SESSION['uid']; }

$a = $_GET['action'] ?? '';
$in = body();

switch ($a) {

  case 'ping': out(['ok' => true, 'users' => (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn(), 'bikes' => (int)$db->query("SELECT COUNT(*) FROM bikes")->fetchColumn()]);

  case 'bikes':   out($db->query("SELECT * FROM bikes ORDER BY sort_order")->fetchAll());
  case 'clothes': out($db->query("SELECT * FROM clothes ORDER BY sort_order")->fetchAll());

  case 'register':
    $name = trim($in['name'] ?? ''); $email = strtolower(trim($in['email'] ?? '')); $pw = $in['password'] ?? '';
    if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 6) out(['error' => 'Niepoprawne dane'], 400);
    $q = $db->prepare("SELECT id FROM users WHERE email=?"); $q->execute([$email]);
    if ($q->fetch()) out(['error' => 'Konto już istnieje'], 409);
    $db->prepare("INSERT INTO users (name,email,password_hash) VALUES (?,?,?)")
       ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
    $_SESSION['uid'] = (int)$db->lastInsertId();
    out(['id' => $_SESSION['uid'], 'name' => $name]);

  case 'login':
    $q = $db->prepare("SELECT * FROM users WHERE email=?"); $q->execute([strtolower(trim($in['email'] ?? ''))]);
    $u = $q->fetch();
    if (!$u || !password_verify($in['password'] ?? '', $u['password_hash'])) out(['error' => 'Nieprawidłowy e-mail lub hasło'], 401);
    $_SESSION['uid'] = (int)$u['id'];
    out(['id' => $u['id'], 'name' => $u['name'], 'phone' => $u['phone']]);

  case 'logout': session_destroy(); out(['ok' => true]);

  case 'me':
    if (empty($_SESSION['uid'])) out(null);
    $q = $db->prepare("SELECT id,name,email,phone,role FROM users WHERE id=?"); $q->execute([$_SESSION['uid']]);
    out($q->fetch());

  case 'reserve':
    $u = uid();
    $bike = (int)($in['bike_id'] ?? 0); $f = $in['from'] ?? ''; $t = $in['to'] ?? '';
    $name = trim($in['name'] ?? ''); $phone = trim($in['phone'] ?? '');
    $days = (int)round((strtotime($t) - strtotime($f)) / 86400);
    if ($days < 1 || $f < date('Y-m-d') || strlen($name) < 3 || strlen($phone) < 9) out(['error' => 'Niepoprawne dane'], 400);
    $db->beginTransaction();
    $q = $db->prepare("SELECT price_day, available FROM bikes WHERE id=? FOR UPDATE"); $q->execute([$bike]);
    $b = $q->fetch();
    if (!$b || !$b['available']) { $db->rollBack(); out(['error' => 'Rower niedostępny'], 409); }
    $q = $db->prepare("SELECT 1 FROM reservations WHERE bike_id=? AND status='aktywna' AND ? < date_to AND ? > date_from");
    $q->execute([$bike, $f, $t]);
    if ($q->fetch()) { $db->rollBack(); out(['error' => 'Termin zajęty'], 409); }
    $db->prepare("INSERT INTO reservations (user_id,bike_id,date_from,date_to,days,total,cust_name,cust_phone) VALUES (?,?,?,?,?,?,?,?)")
       ->execute([$u, $bike, $f, $t, $days, $days * $b['price_day'], $name, $phone]);
    $db->prepare("UPDATE users SET phone=? WHERE id=?")->execute([$phone, $u]);
    $id = $db->lastInsertId(); $db->commit();
    out(['id' => $id, 'total' => $days * $b['price_day']]);

  case 'busy': // zajęte terminy roweru: api.php?action=busy&bike_id=3
    $q = $db->prepare("SELECT date_from,date_to FROM reservations WHERE bike_id=? AND status='aktywna' AND date_to>=CURDATE()");
    $q->execute([(int)($_GET['bike_id'] ?? 0)]); out($q->fetchAll());

  case 'my_reservations':
    $q = $db->prepare("SELECT r.*, b.name AS bike FROM reservations r JOIN bikes b ON b.id=r.bike_id WHERE r.user_id=? ORDER BY r.created_at DESC");
    $q->execute([uid()]); out($q->fetchAll());

  case 'cancel':
    $q = $db->prepare("UPDATE reservations SET status='anulowana' WHERE id=? AND user_id=? AND status='aktywna'");
    $q->execute([(int)($in['id'] ?? 0), uid()]); out(['ok' => $q->rowCount() > 0]);

  case 'order': // {"items":[{"clothing_id":1,"size":"M","qty":1}]}
    $u = uid(); $items = $in['items'] ?? [];
    if (!$items) out(['error' => 'Pusty koszyk'], 400);
    $db->beginTransaction(); $total = 0; $rows = [];
    foreach ($items as $it) {
      $q = $db->prepare("SELECT price FROM clothes WHERE id=?"); $q->execute([(int)$it['clothing_id']]);
      $c = $q->fetch(); if (!$c) { $db->rollBack(); out(['error' => 'Brak produktu'], 400); }
      $qty = max(1, (int)($it['qty'] ?? 1)); $total += $c['price'] * $qty;
      $rows[] = [(int)$it['clothing_id'], substr($it['size'] ?? '', 0, 20), $qty, $c['price']];
    }
    $db->prepare("INSERT INTO orders (user_id,total) VALUES (?,?)")->execute([$u, $total]);
    $oid = $db->lastInsertId();
    $ins = $db->prepare("INSERT INTO order_items (order_id,clothing_id,size,qty,unit_price) VALUES (?,?,?,?,?)");
    foreach ($rows as $r) $ins->execute(array_merge([$oid], $r));
    $db->commit(); out(['id' => $oid, 'total' => $total]);

  case 'my_orders':
    $q = $db->prepare("SELECT o.id,o.total,o.status,o.created_at,c.name AS item,i.size,i.qty FROM orders o
      JOIN order_items i ON i.order_id=o.id JOIN clothes c ON c.id=i.clothing_id WHERE o.user_id=? ORDER BY o.created_at DESC");
    $q->execute([uid()]); out($q->fetchAll());

  default: out(['error' => 'Nieznana akcja'], 404);
}
