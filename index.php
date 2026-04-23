<?php
/**
 * Contact Book — PHP Web App
 * Features: Add/edit/delete contacts, search, categories, JSON persistence
 */

$DB_FILE = __DIR__ . '/contacts.json';

function loadContacts() {
    global $DB_FILE;
    if (file_exists($DB_FILE)) {
        $data = json_decode(file_get_contents($DB_FILE), true);
        return is_array($data) ? $data : [];
    }
    return [];
}

function saveContacts($contacts) {
    global $DB_FILE;
    file_put_contents($DB_FILE, json_encode($contacts, JSON_PRETTY_PRINT));
}

// ── API Handling ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    $contacts = loadContacts();

    if ($_GET['action'] === 'add') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $category = trim($_POST['category'] ?? 'personal');
        $notes = trim($_POST['notes'] ?? '');

        if ($name === '' || $phone === '') {
            echo json_encode(['error' => 'Name and phone are required']);
            exit;
        }

        $contacts[] = [
            'id' => time() . rand(100, 999),
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'category' => $category,
            'notes' => $notes,
            'created_at' => date('Y-m-d H:i:s'),
            'favorite' => false,
        ];
        saveContacts($contacts);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($_GET['action'] === 'delete') {
        $id = $_POST['id'] ?? '';
        $contacts = array_values(array_filter($contacts, fn($c) => $c['id'] !== $id));
        saveContacts($contacts);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($_GET['action'] === 'toggle_fav') {
        $id = $_POST['id'] ?? '';
        foreach ($contacts as &$c) {
            if ($c['id'] === $id) $c['favorite'] = !$c['favorite'];
        }
        saveContacts($contacts);
        echo json_encode(['ok' => true]);
        exit;
    }
    exit;
}

// ── Render Page ──
$contacts = loadContacts();
$search = strtolower(trim($_GET['q'] ?? ''));
$catFilter = $_GET['cat'] ?? '';

if ($search || $catFilter) {
    $contacts = array_filter($contacts, function($c) use ($search, $catFilter) {
        if ($search && stripos($c['name'] . $c['phone'] . $c['email'], $search) === false) return false;
        if ($catFilter && $c['category'] !== $catFilter) return false;
        return true;
    });
}

usort($contacts, fn($a, $b) => ($b['favorite'] ?? false) <=> ($a['favorite'] ?? false));
$total = count(loadContacts());
$favCount = count(array_filter(loadContacts(), fn($c) => $c['favorite'] ?? false));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Contact Book</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Segoe UI',sans-serif;background:#090912;color:#ddd;min-height:100vh}
.container{max-width:700px;margin:0 auto;padding:2rem 1rem}
h1{text-align:center;font-size:1.8rem;background:linear-gradient(135deg,#f472b6,#fb923c);-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:.3rem}
.sub{text-align:center;color:#555;font-size:.85rem;margin-bottom:1.5rem}
.stats{display:flex;gap:.5rem;justify-content:center;margin-bottom:1.5rem}
.stat{background:#111;border:1px solid #222;border-radius:8px;padding:.4rem .8rem;font-size:.8rem}
.stat b{color:#f472b6}
form{background:#111;border:1px solid #1a1a2e;border-radius:12px;padding:1.2rem;margin-bottom:1.5rem}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:.5rem}
input,select,textarea{background:#0a0a14;border:1px solid #222;color:#ddd;padding:.5rem;border-radius:6px;outline:none;font-size:.85rem;width:100%}
input:focus,textarea:focus{border-color:#f472b6}
textarea{grid-column:1/3;height:50px;resize:none}
.btn{background:linear-gradient(135deg,#f472b6,#fb923c);color:#fff;border:none;padding:.5rem 1rem;border-radius:8px;cursor:pointer;font-weight:600;grid-column:1/3}
.btn:hover{opacity:.85}
.search{margin-bottom:1rem}
.search input{width:100%;padding:.6rem}
.list{list-style:none}
.contact{background:#111;border:1px solid #1a1a2e;border-radius:10px;padding:.8rem 1rem;margin-bottom:.4rem;display:flex;align-items:center;gap:.8rem;transition:border .2s}
.contact:hover{border-color:#f472b6}
.avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,#f472b6,#fb923c);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1rem;color:#fff;flex-shrink:0}
.cinfo{flex:1;overflow:hidden}
.cname{font-weight:600;display:flex;align-items:center;gap:.3rem}
.cphone{font-size:.8rem;color:#888}
.cemail{font-size:.75rem;color:#555}
.badge{font-size:.6rem;padding:1px 5px;border-radius:3px;background:#1a1a1a;color:#888}
.fav{background:none;border:none;cursor:pointer;font-size:1.2rem}
.del{background:none;border:none;color:#444;cursor:pointer;font-size:1rem}
.del:hover{color:#ef4444}
.empty{text-align:center;padding:3rem;color:#333}
</style>
</head>
<body>
<div class="container">
<h1>📇 Contact Book</h1>
<p class="sub">Manage your contacts — powered by PHP</p>
<div class="stats">
<span class="stat"><b><?= $total ?></b> contacts</span>
<span class="stat"><b><?= $favCount ?></b> favorites</span>
</div>
<form method="POST" action="?action=add">
<div class="form-grid">
<input name="name" placeholder="Name *" required>
<input name="phone" placeholder="Phone *" required>
<input name="email" placeholder="Email" type="email">
<select name="category"><option value="personal">Personal</option><option value="work">Work</option><option value="family">Family</option><option value="other">Other</option></select>
<textarea name="notes" placeholder="Notes (optional)"></textarea>
<button type="submit" class="btn">Add Contact</button>
</div>
</form>
<div class="search">
<form method="GET"><input name="q" placeholder="Search contacts..." value="<?= htmlspecialchars($search) ?>"></form>
</div>
<ul class="list">
<?php if (empty($contacts)): ?>
<div class="empty">No contacts found. Add one above!</div>
<?php else: foreach ($contacts as $c):
    $initials = strtoupper(substr($c['name'], 0, 1));
?>
<li class="contact">
<div class="avatar"><?= $initials ?></div>
<div class="cinfo">
<div class="cname"><?= htmlspecialchars($c['name']) ?> <span class="badge"><?= $c['category'] ?></span></div>
<div class="cphone">📱 <?= htmlspecialchars($c['phone']) ?></div>
<?php if ($c['email']): ?><div class="cemail">✉ <?= htmlspecialchars($c['email']) ?></div><?php endif; ?>
</div>
<form method="POST" action="?action=toggle_fav" style="display:inline"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="fav"><?= ($c['favorite'] ?? false) ? '⭐' : '☆' ?></button></form>
<form method="POST" action="?action=delete" style="display:inline"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="del">✕</button></form>
</li>
<?php endforeach; endif; ?>
</ul>
</div>
</body>
</html>
