<?php
declare(strict_types=1);

/**
 * Pranavima Advisor Contact Submissions — Admin Dashboard
 * URL: http://localhost/pranavima/backend/admin/
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store, no-cache, must-revalidate');

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/admin.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function neutralizeCsvCell(string $value): string
{
    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $value;
    }
    return $value;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['csrf_token'];

// Handle Logout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'logout') {
    if (hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php');
        exit;
    }
}

// Handle Login
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    if (!hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
        $loginError = 'Invalid session token. Please refresh and try again.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (hash_equals(ADMIN_USERNAME, $username) && password_verify($password, ADMIN_PASSWORD_HASH)) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user'] = $username;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: index.php');
            exit;
        }
        $loginError = 'Invalid username or password.';
    }
}

$isLoggedIn = !empty($_SESSION['admin_logged_in']);

// Query submissions when authenticated
$contacts = [];
$cities = [];
$totalCount = 0;
$todayCount = 0;
$registerCount = 0;
$uniqueCityCount = 0;
$dbError = '';

$search = trim((string) ($_GET['q'] ?? ''));
$selectedCity = trim((string) ($_GET['city'] ?? ''));
$selectedSource = trim((string) ($_GET['source'] ?? ''));
$sourceLabels = [
    'advisor_contact' => 'Contact Form',
    'register_modal' => 'Register Modal',
];
if (!array_key_exists($selectedSource, $sourceLabels)) {
    $selectedSource = '';
}

if ($isLoggedIn) {
    $conn = null;
    try {
        $conn = getDatabaseConnection();

        // Summary metrics
        $statsResult = $conn->query(
            "SELECT
                COUNT(*) AS total_count,
                SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) AS today_count,
                SUM(CASE WHEN source = 'register_modal' THEN 1 ELSE 0 END) AS register_count,
                COUNT(DISTINCT city) AS city_count
             FROM advisor_contacts"
        );
        if ($statsResult && ($stats = $statsResult->fetch_assoc())) {
            $totalCount = (int) ($stats['total_count'] ?? 0);
            $todayCount = (int) ($stats['today_count'] ?? 0);
            $registerCount = (int) ($stats['register_count'] ?? 0);
            $uniqueCityCount = (int) ($stats['city_count'] ?? 0);
        }

        // City filter dropdown values
        $citiesResult = $conn->query('SELECT DISTINCT city FROM advisor_contacts ORDER BY city ASC');
        if ($citiesResult) {
            while ($row = $citiesResult->fetch_assoc()) {
                $cities[] = (string) $row['city'];
            }
        }

        // Build filtered query with prepared statement
        $where = [];
        $types = '';
        $params = [];

        if ($search !== '') {
            $where[] = '(full_name LIKE ? OR mobile_number LIKE ? OR city LIKE ?)';
            $like = '%' . $search . '%';
            $types .= 'sss';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($selectedCity !== '') {
            $where[] = 'city = ?';
            $types .= 's';
            $params[] = $selectedCity;
        }

        if ($selectedSource !== '') {
            $where[] = 'source = ?';
            $types .= 's';
            $params[] = $selectedSource;
        }

        $sql = 'SELECT id, full_name, mobile_number, city, source, created_at FROM advisor_contacts';
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY created_at DESC, id DESC LIMIT 500';

        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $contacts[] = $row;
        }
        $stmt->close();

        // Optional CSV export
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="pranavima-advisor-contacts.csv"');
            $out = fopen('php://output', 'w');
            if ($out !== false) {
                fputcsv($out, ['ID', 'Full Name', 'Mobile Number', 'City', 'Source', 'Submitted At']);
                foreach ($contacts as $c) {
                    $srcKey = (string) ($c['source'] ?? 'advisor_contact');
                    fputcsv($out, [
                        (string) $c['id'],
                        neutralizeCsvCell((string) $c['full_name']),
                        neutralizeCsvCell((string) $c['mobile_number']),
                        neutralizeCsvCell((string) $c['city']),
                        $sourceLabels[$srcKey] ?? $srcKey,
                        (string) $c['created_at'],
                    ]);
                }
                fclose($out);
            }
            exit;
        }
    } catch (Throwable $e) {
        error_log('[Pranavima Admin] Database error: ' . $e->getMessage());
        $dbError = 'Unable to load submissions from the database. Verify MySQL is running and the schema is imported.';
    } finally {
        if ($conn instanceof mysqli) {
            $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Advisor Contacts Admin — Pranavima</title>
  <style>
    :root {
      --bg: #f4f7fb;
      --surface: #ffffff;
      --text: #0f172a;
      --muted: #64748b;
      --border: #e2e8f0;
      --primary: #0b63f6;
      --primary-dark: #084ec2;
      --danger: #dc2626;
      --danger-bg: #fef2f2;
      --radius: 12px;
      --shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
      background: var(--bg);
      color: var(--text);
      line-height: 1.5;
    }
    .topbar {
      background: #0f172a;
      color: #fff;
      padding: 16px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .brand-badge {
      width: 36px;
      height: 36px;
      border-radius: 10px;
      background: linear-gradient(135deg, #0b63f6, #38bdf8);
      display: grid;
      place-items: center;
      font-weight: 800;
      font-size: 17px;
    }
    .brand h1 {
      margin: 0;
      font-size: 17px;
      font-weight: 700;
    }
    .brand span {
      display: block;
      font-size: 12px;
      color: #94a3b8;
    }
    .topbar-actions {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .container {
      max-width: 1120px;
      margin: 28px auto;
      padding: 0 20px;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 9px 15px;
      border-radius: 8px;
      border: 1px solid transparent;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      transition: background 0.15s ease, border-color 0.15s ease;
    }
    .btn-primary {
      background: var(--primary);
      color: #fff;
    }
    .btn-primary:hover { background: var(--primary-dark); }
    .btn-ghost {
      background: rgba(255,255,255,0.1);
      color: #fff;
      border-color: rgba(255,255,255,0.2);
    }
    .btn-ghost:hover { background: rgba(255,255,255,0.18); }
    .btn-outline {
      background: #fff;
      color: var(--text);
      border-color: var(--border);
    }
    .btn-outline:hover { background: #f8fafc; }
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 16px;
      margin-bottom: 22px;
    }
    .stat-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 18px 20px;
      box-shadow: var(--shadow);
    }
    .stat-label {
      font-size: 13px;
      color: var(--muted);
      font-weight: 500;
    }
    .stat-value {
      font-size: 28px;
      font-weight: 800;
      margin-top: 4px;
      color: var(--text);
    }
    .panel {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      overflow: hidden;
    }
    .toolbar {
      padding: 16px 20px;
      border-bottom: 1px solid var(--border);
      display: flex;
      gap: 12px;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
    }
    .filter-form {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      align-items: center;
    }
    input[type="text"], input[type="password"], select {
      padding: 9px 12px;
      border: 1px solid var(--border);
      border-radius: 8px;
      font-size: 14px;
      color: var(--text);
      background: #fff;
    }
    input[type="text"]:focus, input[type="password"]:focus, select:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(11, 99, 246, 0.14);
    }
    .table-wrap { overflow-x: auto; }
    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 14px;
    }
    th, td {
      padding: 13px 18px;
      text-align: left;
      border-bottom: 1px solid var(--border);
      white-space: nowrap;
    }
    th {
      background: #f8fafc;
      color: #475569;
      font-weight: 600;
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }
    tbody tr:hover { background: #f8fafc; }
    tbody tr:last-child td { border-bottom: none; }
    .city-pill {
      display: inline-block;
      padding: 3px 10px;
      border-radius: 999px;
      background: #eff6ff;
      color: #1d4ed8;
      font-size: 12px;
      font-weight: 600;
    }
    .source-pill {
      display: inline-block;
      padding: 3px 10px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 600;
    }
    .source-contact {
      background: #f1f5f9;
      color: #334155;
    }
    .source-register {
      background: #ecfdf5;
      color: #047857;
    }
    .empty-state {
      padding: 48px 24px;
      text-align: center;
      color: var(--muted);
    }
    .alert-error {
      background: var(--danger-bg);
      color: var(--danger);
      border: 1px solid #fecaca;
      padding: 12px 16px;
      border-radius: 8px;
      margin-bottom: 18px;
      font-size: 14px;
    }
    .login-wrap {
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 20px;
    }
    .login-card {
      width: 100%;
      max-width: 400px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 32px 28px;
      box-shadow: var(--shadow);
    }
    .login-card h2 {
      margin: 14px 0 4px;
      font-size: 22px;
    }
    .login-card p {
      margin: 0 0 22px;
      color: var(--muted);
      font-size: 14px;
    }
    .field {
      margin-bottom: 16px;
    }
    .field label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 6px;
    }
    .field input { width: 100%; }
  </style>
</head>
<body>
<?php if (!$isLoggedIn): ?>
  <div class="login-wrap">
    <div class="login-card">
      <div class="brand-badge">P</div>
      <h2>Pranavima Admin</h2>
      <p>Sign in to view advisor contact submissions.</p>

      <?php if ($loginError !== ''): ?>
        <div class="alert-error" role="alert"><?= h($loginError) ?></div>
      <?php endif; ?>

      <form method="post" action="index.php" autocomplete="off">
        <input type="hidden" name="action" value="login" />
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>" />
        <div class="field">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" required autofocus />
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required />
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Sign In</button>
      </form>
    </div>
  </div>
<?php else: ?>
  <header class="topbar">
    <div class="brand">
      <div class="brand-badge">P</div>
      <div>
        <h1>Pranavima Admin</h1>
        <span>Advisor Contact Form Submissions</span>
      </div>
    </div>
    <div class="topbar-actions">
      <a class="btn btn-ghost" href="../../index.html">View Website</a>
      <form method="post" action="index.php" style="margin:0;">
        <input type="hidden" name="action" value="logout" />
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>" />
        <button type="submit" class="btn btn-ghost">Logout</button>
      </form>
    </div>
  </header>

  <main class="container">
    <?php if ($dbError !== ''): ?>
      <div class="alert-error" role="alert"><?= h($dbError) ?></div>
    <?php endif; ?>

    <section class="stats-grid" aria-label="Submission metrics">
      <div class="stat-card">
        <div class="stat-label">Total Submissions</div>
        <div class="stat-value"><?= $totalCount ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Submitted Today</div>
        <div class="stat-value"><?= $todayCount ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Registrations (Modal)</div>
        <div class="stat-value"><?= $registerCount ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Cities Represented</div>
        <div class="stat-value"><?= $uniqueCityCount ?></div>
      </div>
    </section>

    <section class="panel">
      <div class="toolbar">
        <form class="filter-form" method="get" action="index.php">
          <input
            type="text"
            name="q"
            value="<?= h($search) ?>"
            placeholder="Search name, mobile or city..."
            aria-label="Search submissions"
          />
          <select name="city" aria-label="Filter by city">
            <option value="">All Cities</option>
            <?php foreach ($cities as $c): ?>
              <option value="<?= h($c) ?>" <?= $selectedCity === $c ? 'selected' : '' ?>><?= h($c) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="source" aria-label="Filter by source">
            <option value="">All Sources</option>
            <?php foreach ($sourceLabels as $key => $label): ?>
              <option value="<?= h($key) ?>" <?= $selectedSource === $key ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary">Filter</button>
          <?php if ($search !== '' || $selectedCity !== '' || $selectedSource !== ''): ?>
            <a class="btn btn-outline" href="index.php">Reset</a>
          <?php endif; ?>
        </form>

        <a
          class="btn btn-outline"
          href="index.php?<?= h(http_build_query(['q' => $search, 'city' => $selectedCity, 'source' => $selectedSource, 'export' => 'csv'])) ?>"
        >Export CSV</a>
      </div>

      <?php if (empty($contacts)): ?>
        <div class="empty-state">
          <?= ($search !== '' || $selectedCity !== '' || $selectedSource !== '')
              ? 'No advisor contact submissions match your current filters.'
              : 'No advisor contact submissions yet.' ?>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Mobile Number</th>
                <th>City</th>
                <th>Source</th>
                <th>Submitted At</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($contacts as $row): ?>
                <?php
                  $srcKey = (string) ($row['source'] ?? 'advisor_contact');
                  $srcLabel = $sourceLabels[$srcKey] ?? $srcKey;
                  $srcClass = $srcKey === 'register_modal' ? 'source-register' : 'source-contact';
                ?>
                <tr>
                  <td>#<?= (int) $row['id'] ?></td>
                  <td><strong><?= h((string) $row['full_name']) ?></strong></td>
                  <td>+91 <?= h((string) $row['mobile_number']) ?></td>
                  <td><span class="city-pill"><?= h((string) $row['city']) ?></span></td>
                  <td><span class="source-pill <?= $srcClass ?>"><?= h($srcLabel) ?></span></td>
                  <td><?= h((string) $row['created_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </main>
<?php endif; ?>
</body>
</html>
