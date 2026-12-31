<?php
declare(strict_types=1);

/**
 * Pranavima Insurance Broking
 * Dedicated Admin Page — Advisor Leads & Registrations
 * Displays all submissions from the hero contact form (#leadForm)
 * and the Register modal (#registerForm), stored in `advisor_contacts`.
 */

require_once 'auth.php';
require_once '../config/db.php';

$csrf_token = (string) ($_SESSION['csrf_token'] ?? '');
$source_labels = [
    'advisor_contact' => 'Contact Form',
    'register_modal' => 'Register Modal',
];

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

// Handle POST delete (CSRF-protected)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $postedToken = (string) ($_POST['csrf_token'] ?? '');
    $deleteId = (int) ($_POST['id'] ?? 0);

    if (!hash_equals($csrf_token, $postedToken) || $deleteId <= 0 || !$pdo) {
        header('Location: advisor-leads.php?status=error');
        exit();
    }

    try {
        $delStmt = $pdo->prepare('DELETE FROM advisor_contacts WHERE id = :id');
        $delStmt->execute(['id' => $deleteId]);
        header('Location: advisor-leads.php?status=deleted');
        exit();
    } catch (PDOException $e) {
        error_log('[Pranavima Advisor Leads] Delete failed: ' . $e->getMessage());
        header('Location: advisor-leads.php?status=error');
        exit();
    }
}

$search = trim((string) ($_GET['search'] ?? ''));
$selected_city = trim((string) ($_GET['city'] ?? ''));
$selected_source = trim((string) ($_GET['source'] ?? ''));
if (!array_key_exists($selected_source, $source_labels)) {
    $selected_source = '';
}

$advisor_leads = [];
$cities = [];
$total_posts = 0;
$total_customer_leads = 0;
$total_advisor_leads = 0;
$contact_form_count = 0;
$register_modal_count = 0;
$unique_cities = 0;

if ($pdo) {
    try {
        // Sidebar badge counts
        $total_posts = (int) $pdo->query('SELECT COUNT(*) FROM blogs')->fetchColumn();
        $total_customer_leads = (int) $pdo->query('SELECT COUNT(*) FROM leads')->fetchColumn();

        // Advisor leads stats
        $statsRow = $pdo->query(
            "SELECT
                COUNT(*) AS total_count,
                SUM(CASE WHEN source = 'advisor_contact' THEN 1 ELSE 0 END) AS contact_count,
                SUM(CASE WHEN source = 'register_modal' THEN 1 ELSE 0 END) AS register_count,
                COUNT(DISTINCT city) AS city_count
             FROM advisor_contacts"
        )->fetch();

        if ($statsRow) {
            $total_advisor_leads = (int) ($statsRow['total_count'] ?? 0);
            $contact_form_count = (int) ($statsRow['contact_count'] ?? 0);
            $register_modal_count = (int) ($statsRow['register_count'] ?? 0);
            $unique_cities = (int) ($statsRow['city_count'] ?? 0);
        }

        // City filter list
        $cityStmt = $pdo->query('SELECT DISTINCT city FROM advisor_contacts ORDER BY city ASC');
        while ($row = $cityStmt->fetch()) {
            $cities[] = (string) $row['city'];
        }

        // Filtered query
        $sql = 'SELECT id, full_name, mobile_number, city, source, created_at FROM advisor_contacts';
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(full_name LIKE :search OR mobile_number LIKE :search OR city LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if ($selected_city !== '') {
            $where[] = 'city = :city';
            $params['city'] = $selected_city;
        }
        if ($selected_source !== '') {
            $where[] = 'source = :source';
            $params['source'] = $selected_source;
        }

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY created_at DESC, id DESC LIMIT 500';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $advisor_leads = $stmt->fetchAll();

        // Optional CSV export
        if (($_GET['export'] ?? '') === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="pranavima-advisor-leads.csv"');
            $out = fopen('php://output', 'w');
            if ($out !== false) {
                fputcsv($out, ['ID', 'Full Name', 'Mobile Number', 'City', 'Source', 'Submitted At']);
                foreach ($advisor_leads as $row) {
                    $sk = (string) ($row['source'] ?? 'advisor_contact');
                    fputcsv($out, [
                        (string) $row['id'],
                        neutralizeCsvCell((string) $row['full_name']),
                        neutralizeCsvCell((string) $row['mobile_number']),
                        neutralizeCsvCell((string) $row['city']),
                        $source_labels[$sk] ?? $sk,
                        (string) $row['created_at'],
                    ]);
                }
                fclose($out);
            }
            exit();
        }
    } catch (PDOException $e) {
        error_log('[Pranavima Advisor Leads] Query failed: ' . $e->getMessage());
    }
}

$alert = '';
$alert_type = 'success';
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'deleted') {
        $alert = 'Advisor lead removed successfully.';
    } elseif ($_GET['status'] === 'error') {
        $alert = 'An error occurred while processing the request.';
        $alert_type = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advisor Leads | Pranavima Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #0f4ce6;
            --primary-light: rgba(15, 76, 230, 0.08);
            --primary-dark: #061a52;
            --bg-light: #f5f8ff;
            --bg-sidebar: #030a21;
            --white: #ffffff;
            --dark: #10245c;
            --border: #e2e8f0;
            --border-sidebar: rgba(255, 255, 255, 0.08);
            --text-dark: #1a202c;
            --text-muted: #718096;
            --text-sidebar: #929bb0;
            --success: #48bb78;
            --danger: #f56565;
            --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }

        body {
            background-color: var(--bg-light);
            color: var(--dark);
            min-height: 100vh;
            display: grid;
            grid-template-columns: 280px 1fr;
            overflow: hidden;
        }

        @media (max-width: 992px) {
            body { grid-template-columns: 1fr; }
            .sidebar { display: none !important; }
        }

        .sidebar {
            background: var(--bg-sidebar);
            color: var(--white);
            padding: 36px 24px;
            display: flex;
            flex-direction: column;
            border-right: 1px solid var(--border-sidebar);
            height: 100vh;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            margin-bottom: 40px;
        }

        .sidebar-logo-img {
            height: 70px;
            width: auto;
            display: block;
            filter: brightness(0) invert(1);
            margin: 0 auto;
        }

        .sidebar-user {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-sidebar);
            border-radius: 16px;
            padding: 14px 18px;
            margin-bottom: 36px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--primary);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 15px;
            text-transform: uppercase;
        }

        .sidebar-user-details h5 { font-size: 13.5px; font-weight: 600; color: var(--white); }
        .sidebar-user-details span { font-size: 11px; color: var(--text-sidebar); display: flex; align-items: center; gap: 6px; }
        .sidebar-user-details span::before { content: ''; width: 6px; height: 6px; background: var(--success); border-radius: 50%; display: inline-block; }

        .sidebar-nav { display: flex; flex-direction: column; gap: 8px; flex-grow: 1; }

        .sidebar-nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 18px;
            color: var(--text-sidebar);
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            border-radius: 12px;
            transition: var(--transition);
        }

        .sidebar-nav-link div { display: flex; align-items: center; gap: 12px; }
        .sidebar-nav-link i { font-size: 16px; }
        .sidebar-nav-link:hover { color: var(--white); background: rgba(255, 255, 255, 0.03); }
        .sidebar-nav-link.active { background: var(--primary); color: var(--white); box-shadow: 0 8px 20px rgba(15, 76, 230, 0.25); }
        .sidebar-nav-link .badge-count { background: rgba(255, 255, 255, 0.1); color: var(--white); font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 10px; }
        .sidebar-nav-link.active .badge-count { background: rgba(255, 255, 255, 0.2); }

        .sidebar-footer { border-top: 1px solid var(--border-sidebar); padding-top: 24px; display: flex; flex-direction: column; gap: 12px; }
        .sidebar-footer-link { display: flex; align-items: center; gap: 10px; font-size: 13px; font-weight: 500; color: var(--text-sidebar); text-decoration: none; padding: 6px 12px; border-radius: 8px; transition: var(--transition); }
        .sidebar-footer-link:hover { color: var(--white); background: rgba(255, 255, 255, 0.03); }
        .sidebar-footer-link.logout-link { color: #feb2b2; }
        .sidebar-footer-link.logout-link:hover { background: rgba(245, 101, 101, 0.1); color: #fff; }

        .content-area { padding: 40px 50px 80px; overflow-y: auto; max-height: 100vh; width: 100%; }
        @media (max-width: 768px) { .content-area { padding: 24px; } }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 36px;
            border-bottom: 1px solid var(--border);
            padding-bottom: 20px;
        }

        .content-header-title h1 { font-size: 24px; font-weight: 800; color: var(--primary-dark); font-family: 'Outfit', sans-serif; }
        .content-header-title p { font-size: 13px; color: var(--text-muted); margin-top: 2px; }

        .btn-action {
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
        }

        .btn-primary { background: var(--primary); color: var(--white); box-shadow: 0 4px 15px rgba(15, 76, 230, 0.15); }
        .btn-primary:hover { background: #1c5bff; transform: translateY(-2px); }
        .btn-secondary { background: var(--white); border: 1px solid var(--border); color: var(--primary-dark); }
        .btn-secondary:hover { background: #fafbfe; border-color: var(--primary-dark); }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 24px; margin-bottom: 40px; }
        .stat-card { background: var(--white); border: 1px solid var(--border); border-radius: 16px; padding: 24px; display: flex; align-items: center; justify-content: space-between; box-shadow: var(--card-shadow); }
        .stat-info h4 { font-size: 12.5px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
        .stat-info p { font-size: 26px; font-weight: 800; color: var(--primary-dark); }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px; }

        .alert-box { padding: 16px 24px; border-radius: 12px; font-size: 14px; font-weight: 500; margin-bottom: 30px; display: flex; align-items: center; gap: 12px; }
        .alert-box.success { background: #e6fffa; border: 1px solid #b2f5ea; color: #234e52; }
        .alert-box.error { background: #fff5f5; border: 1px solid #fed7d7; color: #742a2a; }

        .panel-card { background: var(--white); border: 1px solid var(--border); border-radius: 20px; padding: 36px; box-shadow: var(--card-shadow); }
        .panel-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 28px; }
        .panel-header h2 { font-size: 18px; font-weight: 800; color: var(--primary-dark); }

        .filter-bar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .search-input-box { position: relative; min-width: 230px; }
        .search-input-box input { width: 100%; padding: 10px 14px 10px 38px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; outline: none; }
        .search-input-box input:focus, .filter-select:focus { border-color: var(--primary); }
        .search-input-box i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 13px; }
        .filter-select { padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; background: var(--white); color: var(--text-dark); outline: none; }

        .table-responsive { overflow-x: auto; width: 100%; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { padding: 16px 20px; background: #fafbfe; font-size: 11.5px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); border-bottom: 1px solid var(--border); white-space: nowrap; }
        td { padding: 18px 20px; border-bottom: 1px solid var(--border); font-size: 13.5px; vertical-align: middle; white-space: nowrap; }
        tr:last-child td { border-bottom: none; }

        .badge { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 30px; font-size: 10px; font-weight: 700; text-transform: uppercase; }
        .badge.city { background: rgba(15, 76, 230, 0.06); color: var(--primary); }
        .badge.source-register { background: #e6fffa; color: #234e52; }
        .badge.source-contact { background: #edf2f7; color: #334155; }

        .btn-table { width: 34px; height: 34px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--text-muted); border: 1px solid var(--border); background: var(--white); cursor: pointer; transition: var(--transition); font-size: 13px; }
        .btn-table.call:hover { color: var(--primary); border-color: var(--primary); background: var(--primary-light); }
        .btn-table.delete:hover { color: var(--danger); border-color: var(--danger); background: #fff5f5; }

        .no-data { text-align: center; padding: 44px; color: var(--text-muted); }
    </style>
</head>
<body>

    <!-- Left Navigation Sidebar -->
    <aside class="sidebar">
        <a href="../../index.html" class="sidebar-logo" target="_blank">
            <img src="../../assets/images/branding/pranavima-logo.png" alt="Pranavima Logo" class="sidebar-logo-img">
        </a>

        <div class="sidebar-user">
            <div class="sidebar-user-avatar">
                <?php echo h(substr((string) ($_SESSION['admin_username'] ?? 'A'), 0, 1)); ?>
            </div>
            <div class="sidebar-user-details">
                <h5><?php echo h((string) ($_SESSION['admin_username'] ?? 'admin')); ?></h5>
                <span>Administrator</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="dashboard.php?tab=blogs" class="sidebar-nav-link">
                <div>
                    <i class="fa-regular fa-newspaper"></i>
                    <span>Blogs Feed</span>
                </div>
                <span class="badge-count"><?php echo $total_posts; ?></span>
            </a>

            <a href="advisor-leads.php" class="sidebar-nav-link active">
                <div>
                    <i class="fa-solid fa-user-plus"></i>
                    <span>Advisor Leads</span>
                </div>
                <span class="badge-count"><?php echo $total_advisor_leads; ?></span>
            </a>

            <a href="dashboard.php?tab=leads" class="sidebar-nav-link">
                <div>
                    <i class="fa-solid fa-headset"></i>
                    <span>Customer Leads</span>
                </div>
                <span class="badge-count"><?php echo $total_customer_leads; ?></span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="../../index.html" class="sidebar-footer-link" target="_blank">
                <i class="fa-regular fa-eye"></i>
                <span>View Public Site</span>
            </a>
            <a href="logout.php" class="sidebar-footer-link logout-link">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                <span>Log Out</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="content-area">
        <header class="content-header">
            <div class="content-header-title">
                <h1>Advisor Leads</h1>
                <p>Manage advisor sign-ups submitted via the Contact Form and Register Modal.</p>
            </div>
            <a href="advisor-leads.php?<?php echo h(http_build_query(['search' => $search, 'city' => $selected_city, 'source' => $selected_source, 'export' => 'csv'])); ?>" class="btn-action btn-primary">
                <i class="fa-solid fa-download"></i> Export CSV
            </a>
        </header>

        <?php if ($alert !== ''): ?>
            <div class="alert-box <?php echo h($alert_type); ?>">
                <i class="fa-solid <?php echo ($alert_type === 'success') ? 'fa-check-circle' : 'fa-circle-exclamation'; ?>"></i>
                <span><?php echo h($alert); ?></span>
            </div>
        <?php endif; ?>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Total Advisor Leads</h4>
                    <p><?php echo $total_advisor_leads; ?></p>
                </div>
                <div class="stat-icon" style="background:rgba(15,76,230,0.06); color:var(--primary);"><i class="fa-solid fa-users"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Contact Form</h4>
                    <p><?php echo $contact_form_count; ?></p>
                </div>
                <div class="stat-icon" style="background:rgba(113,128,150,0.08); color:#334155;"><i class="fa-regular fa-address-card"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Register Modal</h4>
                    <p><?php echo $register_modal_count; ?></p>
                </div>
                <div class="stat-icon" style="background:rgba(72,187,120,0.08); color:var(--success);"><i class="fa-solid fa-user-plus"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Cities</h4>
                    <p><?php echo $unique_cities; ?></p>
                </div>
                <div class="stat-icon" style="background:rgba(236,151,6,0.08); color:#ec9706;"><i class="fa-solid fa-location-dot"></i></div>
            </div>
        </section>

        <section class="panel-card">
            <div class="panel-header">
                <h2>Submitted Advisor Details</h2>
                <form method="GET" action="advisor-leads.php" class="filter-bar">
                    <div class="search-input-box">
                        <input type="text" name="search" placeholder="Search name, mobile or city..." value="<?php echo h($search); ?>">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>
                    <select name="city" class="filter-select" aria-label="Filter by city">
                        <option value="">All Cities</option>
                        <?php foreach ($cities as $c): ?>
                            <option value="<?php echo h($c); ?>" <?php echo ($selected_city === $c) ? 'selected' : ''; ?>><?php echo h($c); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="source" class="filter-select" aria-label="Filter by source">
                        <option value="">All Sources</option>
                        <?php foreach ($source_labels as $sKey => $sLabel): ?>
                            <option value="<?php echo h($sKey); ?>" <?php echo ($selected_source === $sKey) ? 'selected' : ''; ?>><?php echo h($sLabel); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn-action btn-secondary">Filter</button>
                    <?php if ($search !== '' || $selected_city !== '' || $selected_source !== ''): ?>
                        <a href="advisor-leads.php" class="btn-action btn-secondary">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Mobile Number</th>
                            <th>City</th>
                            <th>Source</th>
                            <th>Submitted At</th>
                            <th style="width: 100px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($advisor_leads)): ?>
                            <tr>
                                <td colspan="7" class="no-data">
                                    <?php echo ($search !== '' || $selected_city !== '' || $selected_source !== '')
                                        ? 'No advisor leads match your selected filters.'
                                        : 'No advisor leads received yet.'; ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($advisor_leads as $row): ?>
                                <?php
                                    $sk = (string) ($row['source'] ?? 'advisor_contact');
                                    $sl = $source_labels[$sk] ?? $sk;
                                    $badgeClass = ($sk === 'register_modal') ? 'source-register' : 'source-contact';
                                ?>
                                <tr>
                                    <td><strong>#<?php echo (int) $row['id']; ?></strong></td>
                                    <td>
                                        <div style="font-weight:600; color:var(--primary-dark); display:flex; align-items:center; gap:8px;">
                                            <i class="fa-regular fa-user-circle" style="font-size:18px; color:var(--primary);"></i>
                                            <?php echo h((string) $row['full_name']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="tel:<?php echo h((string) $row['mobile_number']); ?>" style="color:var(--primary); text-decoration:none; font-weight:600;">
                                            +91 <?php echo h((string) $row['mobile_number']); ?>
                                        </a>
                                    </td>
                                    <td><span class="badge city"><?php echo h((string) $row['city']); ?></span></td>
                                    <td><span class="badge <?php echo $badgeClass; ?>"><?php echo h($sl); ?></span></td>
                                    <td><?php echo date('M d, Y g:i A', strtotime((string) $row['created_at'])); ?></td>
                                    <td>
                                        <div style="display:flex; gap:8px;">
                                            <a href="tel:<?php echo h((string) $row['mobile_number']); ?>" class="btn-table call" title="Call Advisor">
                                                <i class="fa-solid fa-phone"></i>
                                            </a>
                                            <form method="POST" action="advisor-leads.php" style="display:inline;margin:0;" onsubmit="return confirm('Delete this advisor lead?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
                                                <button type="submit" class="btn-table delete" title="Delete Lead">
                                                    <i class="fa-regular fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

</body>
</html>
