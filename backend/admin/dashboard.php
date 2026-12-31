<?php
/**
 * Pranavima Insurance Broking
 * Admin Dashboard - Blog Management & Leads Portal
 * Premium Left Sidebar SaaS Layout
 */

require_once 'auth.php';
require_once '../config/db.php';

$posts = [];
$leads = [];
$advisor_contacts = [];
$advisor_cities = [];
$total_posts = 0;
$published_count = 0;
$draft_count = 0;
$popular_count = 0;
$total_leads = 0;
$health_leads_count = 0;
$motor_leads_count = 0;
$other_leads_count = 0;
$total_contacts = 0;
$contact_form_count = 0;
$register_modal_count = 0;
$unique_contact_cities = 0;
$search = isset($_GET['search']) ? trim((string) $_GET['search']) : '';
$contact_source = isset($_GET['source']) ? trim((string) $_GET['source']) : '';
$contact_city = isset($_GET['city']) ? trim((string) $_GET['city']) : '';
$active_tab = isset($_GET['tab']) && in_array($_GET['tab'], ['blogs', 'leads'], true)
    ? $_GET['tab']
    : 'blogs';
if (isset($_GET['tab']) && $_GET['tab'] === 'contacts') {
    header('Location: advisor-leads.php');
    exit();
}
$csrf_token = (string) ($_SESSION['csrf_token'] ?? '');

$source_labels = [
    'advisor_contact' => 'Contact Form',
    'register_modal' => 'Register Modal',
];
if (!array_key_exists($contact_source, $source_labels)) {
    $contact_source = '';
}

function neutralizeCsvCell(string $value): string
{
    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $value;
    }
    return $value;
}

if ($pdo) {
    try {
        // 1. Fetch Blog Posts
        $query = "SELECT * FROM blogs";
        $params = [];
        if ($search !== '') {
            $query .= " WHERE title LIKE :search OR category_name LIKE :search";
            $params['search'] = "%$search%";
        }
        $query .= " ORDER BY published_date DESC, id DESC";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $posts = $stmt->fetchAll();

        // Blog Stats calculation
        $total_posts = count($posts);
        foreach ($posts as $p) {
            if ($p['status'] === 'published') {
                $published_count++;
            } else {
                $draft_count++;
            }
            if ((int) $p['is_popular'] === 1) {
                $popular_count++;
            }
        }

        // 2. Fetch Customer Leads & Messages (from contact-us.html)
        $lead_stmt = $pdo->prepare("SELECT * FROM leads ORDER BY created_at DESC, id DESC");
        $lead_stmt->execute();
        $leads = $lead_stmt->fetchAll();
        $total_leads = count($leads);

        foreach ($leads as $l) {
            if (stripos((string) $l['insurance_type'], 'Health') !== false) {
                $health_leads_count++;
            } elseif (stripos((string) $l['insurance_type'], 'Motor') !== false) {
                $motor_leads_count++;
            } else {
                $other_leads_count++;
            }
        }

        // 3. Fetch Advisor Contacts (from #leadForm & #registerForm)
        $stats_stmt = $pdo->query(
            "SELECT
                COUNT(*) AS total_count,
                SUM(CASE WHEN source = 'advisor_contact' THEN 1 ELSE 0 END) AS contact_count,
                SUM(CASE WHEN source = 'register_modal' THEN 1 ELSE 0 END) AS register_count,
                COUNT(DISTINCT city) AS city_count
             FROM advisor_contacts"
        );
        if ($stats_row = $stats_stmt->fetch()) {
            $total_contacts = (int) ($stats_row['total_count'] ?? 0);
            $contact_form_count = (int) ($stats_row['contact_count'] ?? 0);
            $register_modal_count = (int) ($stats_row['register_count'] ?? 0);
            $unique_contact_cities = (int) ($stats_row['city_count'] ?? 0);
        }

        $city_stmt = $pdo->query("SELECT DISTINCT city FROM advisor_contacts ORDER BY city ASC");
        while ($c_row = $city_stmt->fetch()) {
            $advisor_cities[] = (string) $c_row['city'];
        }

        $c_sql = "SELECT id, full_name, mobile_number, city, source, created_at FROM advisor_contacts";
        $c_where = [];
        $c_params = [];
        if ($contact_source !== '') {
            $c_where[] = "source = :source";
            $c_params['source'] = $contact_source;
        }
        if ($contact_city !== '') {
            $c_where[] = "city = :city";
            $c_params['city'] = $contact_city;
        }
        if (!empty($c_where)) {
            $c_sql .= " WHERE " . implode(' AND ', $c_where);
        }
        $c_sql .= " ORDER BY created_at DESC, id DESC LIMIT 500";

        $c_stmt = $pdo->prepare($c_sql);
        $c_stmt->execute($c_params);
        $advisor_contacts = $c_stmt->fetchAll();

        // Optional CSV export for Advisor Contacts
        if (isset($_GET['export']) && $_GET['export'] === 'advisor_csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="pranavima-advisor-contacts.csv"');
            $out = fopen('php://output', 'w');
            if ($out !== false) {
                fputcsv($out, ['ID', 'Full Name', 'Mobile Number', 'City', 'Source', 'Submitted At']);
                foreach ($advisor_contacts as $ac) {
                    $sk = (string) ($ac['source'] ?? 'advisor_contact');
                    fputcsv($out, [
                        (string) $ac['id'],
                        neutralizeCsvCell((string) $ac['full_name']),
                        neutralizeCsvCell((string) $ac['mobile_number']),
                        neutralizeCsvCell((string) $ac['city']),
                        $source_labels[$sk] ?? $sk,
                        (string) $ac['created_at'],
                    ]);
                }
                fclose($out);
            }
            exit();
        }
    } catch (PDOException $e) {
        error_log("Dashboard query failed: " . $e->getMessage());
    }
}

// Check for operation alerts
$alert = '';
$alert_type = 'success';
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'deleted') {
        $alert = 'Post deleted successfully.';
    } elseif ($_GET['status'] === 'saved') {
        $alert = 'Post saved successfully.';
    } elseif ($_GET['status'] === 'error') {
        $alert = 'An error occurred during operation.';
        $alert_type = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Pranavima Admin</title>
    <!-- Fonts & FontAwesome -->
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: var(--bg-light);
            color: var(--dark);
            min-height: 100vh;
            display: grid;
            grid-template-columns: 280px 1fr;
            overflow: hidden;
        }

        @media (max-width: 992px) {
            body {
                grid-template-columns: 1fr;
            }
            .sidebar {
                display: none !important;
            }
        }

        /* --- Left Navigation Sidebar --- */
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
            font-family: 'Outfit', sans-serif;
            font-size: 26px;
            font-weight: 800;
            color: var(--white);
            text-decoration: none;
            margin-bottom: 40px;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-logo-img {
              height: 70px;
    width: auto;
    display: block;
    filter: brightness(0) invert(1);
    transition: all 0.3s ease;
    margin: 0 auto;

        }

        .sidebar-logo-img:hover {
            transform: scale(1.02);
        }

        .sidebar-logo span {
            color: var(--primary);
        }

        /* Active User Profile Info Panel */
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
            box-shadow: 0 4px 10px rgba(15, 76, 230, 0.2);
            text-transform: uppercase;
        }

        .sidebar-user-details h5 {
            font-size: 13.5px;
            font-weight: 600;
            color: var(--white);
        }

        .sidebar-user-details span {
            font-size: 11px;
            color: var(--text-sidebar);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .sidebar-user-details span::before {
            content: '';
            width: 6px;
            height: 6px;
            background: var(--success);
            border-radius: 50%;
            display: inline-block;
        }

        /* Sidebar Navigation Items */
        .sidebar-nav {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex-grow: 1;
        }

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
            cursor: pointer;
            transition: var(--transition);
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            outline: none;
        }

        .sidebar-nav-link div {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-nav-link i {
            font-size: 16px;
            transition: var(--transition);
        }

        .sidebar-nav-link:hover {
            color: var(--white);
            background: rgba(255, 255, 255, 0.03);
        }

        .sidebar-nav-link.active {
            background: var(--primary);
            color: var(--white);
            box-shadow: 0 8px 20px rgba(15, 76, 230, 0.25);
        }

        .sidebar-nav-link.active i {
            transform: scale(1.1);
        }

        .sidebar-nav-link .badge-count {
            background: rgba(255, 255, 255, 0.1);
            color: var(--white);
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 10px;
            transition: var(--transition);
        }

        .sidebar-nav-link.active .badge-count {
            background: rgba(255, 255, 255, 0.2);
        }

        .sidebar-footer {
            border-top: 1px solid var(--border-sidebar);
            padding-top: 24px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .sidebar-footer-link {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-sidebar);
            text-decoration: none;
            transition: var(--transition);
            padding: 6px 12px;
            border-radius: 8px;
        }

        .sidebar-footer-link:hover {
            color: var(--white);
            background: rgba(255, 255, 255, 0.03);
        }

        .sidebar-footer-link.logout-link {
            color: #feb2b2;
        }

        .sidebar-footer-link.logout-link:hover {
            background: rgba(245, 101, 101, 0.1);
            color: #fff;
        }

        /* --- Right Content Area --- */
        .content-area {
            padding: 40px 50px 80px 50px;
            overflow-y: auto;
            max-height: 100vh;
            width: 100%;
        }

        @media (max-width: 768px) {
            .content-area {
                padding: 24px;
            }
        }

        /* Content Top Header Bar */
        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 36px;
            border-bottom: 1px solid var(--border);
            padding-bottom: 20px;
        }

        .content-header-title h1 {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary-dark);
            font-family: 'Outfit', sans-serif;
        }

        .content-header-title p {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 2px;
        }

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

        .btn-primary {
            background: var(--primary);
            color: var(--white);
            box-shadow: 0 4px 15px rgba(15, 76, 230, 0.15);
        }

        .btn-primary:hover {
            background: #1c5bff;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(15, 76, 230, 0.25);
        }

        .btn-secondary {
            background: var(--white);
            border: 1px solid var(--border);
            color: var(--primary-dark);
        }

        .btn-secondary:hover {
            background: #fafbfe;
            border-color: var(--primary-dark);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: var(--card-shadow);
        }

        .stat-info h4 {
            font-size: 12.5px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .stat-info p {
            font-size: 26px;
            font-weight: 800;
            color: var(--primary-dark);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .stat-icon.posts { background: rgba(15, 76, 230, 0.06); color: var(--primary); }
        .stat-icon.published { background: rgba(72, 187, 120, 0.06); color: var(--success); }
        .stat-icon.drafts { background: rgba(113, 128, 150, 0.06); color: var(--text-muted); }
        .stat-icon.leads { background: rgba(236, 151, 6, 0.06); color: #ec9706; }

        /* Alert styling */
        .alert-box {
            padding: 16px 24px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.3s ease-out;
        }

        .alert-box.success {
            background: #e6fffa;
            border: 1px solid #b2f5ea;
            color: #234e52;
        }

        .alert-box.error {
            background: #fff5f5;
            border: 1px solid #fed7d7;
            color: #742a2a;
        }

        @keyframes slideDown {
            from { transform: translateY(-10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        /* Management Panel Controls Card */
        .panel-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 36px;
            box-shadow: var(--card-shadow);
        }

        .tab-panel {
            display: none;
        }

        .tab-panel.active {
            display: block;
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }

        .panel-header h2 {
            font-size: 18px;
            font-weight: 800;
            color: var(--primary-dark);
        }

        .search-form {
            display: flex;
            gap: 10px;
            width: 320px;
            max-width: 100%;
        }

        .search-input-box {
            position: relative;
            flex-grow: 1;
        }

        .search-input-box input {
            width: 100%;
            padding: 10px 16px 10px 42px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 13px;
            outline: none;
            transition: var(--transition);
        }

        .search-input-box input:focus {
            border-color: var(--primary);
        }

        .search-input-box i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 13px;
        }

        /* Tables */
        .table-responsive {
            overflow-x: auto;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            padding: 16px 20px;
            background: #fafbfe;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border);
        }

        td {
            padding: 18px 20px;
            border-bottom: 1px solid var(--border);
            font-size: 13.5px;
            vertical-align: middle;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .post-title-cell {
            display: flex;
            align-items: center;
            gap: 16px;
            font-weight: 600;
            color: var(--primary-dark);
        }

        .post-title-cell img {
            width: 52px;
            height: 38px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid var(--border);
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 30px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge.published { background: #e6fffa; color: #234e52; }
        .badge.draft { background: #edf2f7; color: #4a5568; }
        .badge.category { background: rgba(15, 76, 230, 0.06); color: var(--primary); }
        .badge.popular { background: #fef3c7; color: #d97706; }
        .badge.lead-type { background: rgba(15, 76, 230, 0.06); color: var(--primary); }

        .lead-contact-info {
            font-size: 13px;
            line-height: 1.4;
        }

        .lead-contact-info a {
            color: var(--text-dark);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }

        .lead-contact-info a:hover {
            color: var(--primary);
        }

        .lead-message-preview {
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: var(--text-muted);
            font-size: 13px;
        }

        .actions-cell {
            display: flex;
            gap: 8px;
        }

        .btn-table {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            border: 1px solid var(--border);
            background: var(--white);
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            font-size: 13px;
        }

        .btn-table.edit:hover {
            color: var(--primary);
            border-color: var(--primary);
            background: var(--primary-light);
        }

        .btn-table.delete:hover {
            color: var(--danger);
            border-color: var(--danger);
            background: #fff5f5;
        }

        .btn-table.view-lead:hover {
            color: #2b6cb0;
            border-color: #2b6cb0;
            background: #ebf8ff;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: var(--text-muted);
            font-size: 14.5px;
        }

        /* --- Modal Popup Details styling --- */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(3, 10, 33, 0.4);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--white);
            border-radius: 20px;
            border: 1px solid var(--border);
            width: 90%;
            max-width: 580px;
            padding: 36px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            animation: modalScale 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
        }

        @keyframes modalScale {
            from { transform: scale(0.9); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
            padding-bottom: 16px;
            margin-bottom: 20px;
        }

        .modal-header h3 {
            font-size: 18px;
            font-weight: 800;
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 20px;
            color: var(--text-muted);
            cursor: pointer;
            transition: var(--transition);
        }

        .modal-close:hover {
            color: var(--danger);
        }

        .modal-body {
            font-size: 14px;
            line-height: 1.6;
        }

        .lead-detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 20px;
            background: #fafbfe;
            padding: 16px;
            border-radius: 12px;
            border: 1px solid var(--border);
        }

        .lead-detail-item label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 4px;
            letter-spacing: 0.5px;
        }

        .lead-detail-item span {
            font-weight: 600;
            color: var(--primary-dark);
        }

        .lead-message-full {
            background: #fafbfe;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            white-space: pre-wrap;
            color: var(--text-dark);
            max-height: 240px;
            overflow-y: auto;
            font-size: 13.5px;
        }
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
                <?php echo htmlspecialchars(substr((string) ($_SESSION['admin_username'] ?? 'A'), 0, 1)); ?>
            </div>
            <div class="sidebar-user-details">
                <h5><?php echo htmlspecialchars((string) ($_SESSION['admin_username'] ?? 'admin')); ?></h5>
                <span>Administrator</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <button class="sidebar-nav-link <?php echo ($active_tab === 'blogs') ? 'active' : ''; ?>" data-target="panel-blogs">
                <div>
                    <i class="fa-regular fa-newspaper"></i>
                    <span>Blogs Feed</span>
                </div>
                <span class="badge-count"><?php echo $total_posts; ?></span>
            </button>

            <a href="advisor-leads.php" class="sidebar-nav-link">
                <div>
                    <i class="fa-solid fa-user-plus"></i>
                    <span>Advisor Leads</span>
                </div>
                <span class="badge-count"><?php echo $total_contacts; ?></span>
            </a>
            
            <button class="sidebar-nav-link <?php echo ($active_tab === 'leads') ? 'active' : ''; ?>" data-target="panel-leads">
                <div>
                    <i class="fa-solid fa-headset"></i>
                    <span>Customer Leads</span>
                </div>
                <span class="badge-count"><?php echo $total_leads; ?></span>
            </button>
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

    <!-- Right Main Content Panel -->
    <div class="content-area">
        
        <!-- Main Header Bar -->
        <header class="content-header">
            <div class="content-header-title">
                <h1 id="page-header-title">Blogs & Articles Feed</h1>
                <p id="page-header-desc">Manage, edit, publish or draft all blog posts on the portal.</p>
            </div>
            <div id="header-action-container">
                <a href="edit-post.php" class="btn-action btn-primary"><i class="fa-solid fa-plus"></i> Add New Article</a>
            </div>
        </header>

        <!-- Operation Alerts -->
        <?php if (!empty($alert)): ?>
            <div class="alert-box <?php echo $alert_type; ?>">
                <i class="fa-solid <?php echo ($alert_type === 'success') ? 'fa-check-circle' : 'fa-circle-exclamation'; ?>"></i>
                <span><?php echo htmlspecialchars($alert); ?></span>
            </div>
        <?php endif; ?>

        <!-- Blog Stats Grid -->
        <section class="stats-grid" id="stats-blogs" style="<?php echo ($active_tab === 'blogs') ? 'display: grid;' : 'display: none;'; ?>">
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Total Posts</h4>
                    <p><?php echo $total_posts; ?></p>
                </div>
                <div class="stat-icon posts"><i class="fa-regular fa-file-lines"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Published</h4>
                    <p><?php echo $published_count; ?></p>
                </div>
                <div class="stat-icon published"><i class="fa-regular fa-circle-check"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Drafts</h4>
                    <p><?php echo $draft_count; ?></p>
                </div>
                <div class="stat-icon drafts"><i class="fa-regular fa-circle-pause"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Popular Posts</h4>
                    <p><?php echo $popular_count; ?></p>
                </div>
                <div class="stat-icon popular" style="background:rgba(236,151,6,0.06); color:#ec9706;"><i class="fa-regular fa-star"></i></div>
            </div>
        </section>

        <!-- Advisor Contacts Stats Grid -->
        <section class="stats-grid" id="stats-contacts" style="<?php echo ($active_tab === 'contacts') ? 'display: grid;' : 'display: none;'; ?>">
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Total Submissions</h4>
                    <p><?php echo $total_contacts; ?></p>
                </div>
                <div class="stat-icon leads" style="background:rgba(15,76,230,0.06); color:var(--primary);"><i class="fa-solid fa-users"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Contact Form</h4>
                    <p><?php echo $contact_form_count; ?></p>
                </div>
                <div class="stat-icon posts" style="background:rgba(72,187,120,0.06); color:var(--success);"><i class="fa-regular fa-address-card"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Register Modal</h4>
                    <p><?php echo $register_modal_count; ?></p>
                </div>
                <div class="stat-icon drafts" style="background:rgba(15,76,230,0.06); color:var(--primary);"><i class="fa-solid fa-user-plus"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Cities</h4>
                    <p><?php echo $unique_contact_cities; ?></p>
                </div>
                <div class="stat-icon popular" style="background:rgba(236,151,6,0.06); color:#ec9706;"><i class="fa-solid fa-location-dot"></i></div>
            </div>
        </section>

        <!-- Leads Stats Grid -->
        <section class="stats-grid" id="stats-leads" style="<?php echo ($active_tab === 'leads') ? 'display: grid;' : 'display: none;'; ?>">
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Total Leads</h4>
                    <p><?php echo $total_leads; ?></p>
                </div>
                <div class="stat-icon leads" style="background:rgba(15,76,230,0.06); color:var(--primary);"><i class="fa-solid fa-headset"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Health Leads</h4>
                    <p><?php echo $health_leads_count; ?></p>
                </div>
                <div class="stat-icon posts" style="background:rgba(72,187,120,0.06); color:var(--success);"><i class="fa-solid fa-heart-pulse"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Motor Leads</h4>
                    <p><?php echo $motor_leads_count; ?></p>
                </div>
                <div class="stat-icon drafts" style="background:rgba(15,76,230,0.06); color:var(--primary);"><i class="fa-solid fa-car"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Other Leads</h4>
                    <p><?php echo $other_leads_count; ?></p>
                </div>
                <div class="stat-icon popular" style="background:rgba(113,128,150,0.06); color:var(--text-muted);"><i class="fa-solid fa-shield-halved"></i></div>
            </div>
        </section>

        <!-- Main Card Management Panels -->
        <section class="panel-card">
            
            <!-- Panel 1: Blogs Feed Tab Content -->
            <div class="tab-panel <?php echo ($active_tab === 'blogs') ? 'active' : ''; ?>" id="panel-blogs">
                <div class="panel-header">
                    <h2>Manage Articles Feed</h2>
                    
                    <!-- Search Form -->
                    <form method="GET" action="dashboard.php" class="search-form">
                        <div class="search-input-box">
                            <input type="text" name="search" placeholder="Search title or category..." value="<?php echo htmlspecialchars($search); ?>">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </div>
                        <button type="submit" class="btn-action btn-secondary">Search</button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Article details</th>
                                <th>Category</th>
                                <th>Published Date</th>
                                <th>Status</th>
                                <th>Features</th>
                                <th style="width: 100px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($posts)): ?>
                                <tr>
                                    <td colspan="6" class="no-data">No articles found in database. Start by adding one!</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($posts as $p): ?>
                                    <tr>
                                        <td>
                                            <div class="post-title-cell">
                                                <img src="../../<?php echo htmlspecialchars($p['featured_image']); ?>" alt="Post Thumbnail">
                                                <span><?php echo htmlspecialchars($p['title']); ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge category"><?php echo htmlspecialchars($p['category_name']); ?></span>
                                        </td>
                                        <td>
                                            <span style="font-weight: 500; font-size: 13px; color: var(--text-dark);"><?php echo date('M d, Y', strtotime($p['published_date'])); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo ($p['status'] === 'published') ? 'published' : 'draft'; ?>">
                                                <?php echo htmlspecialchars($p['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($p['is_popular'] == 1): ?>
                                                <span class="badge popular"><i class="fa-solid fa-star" style="margin-right: 4px;"></i> Popular</span>
                                            <?php else: ?>
                                                <span style="color:var(--text-muted); font-size:12px;">--</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="actions-cell">
                                                <a href="edit-post.php?id=<?php echo (int) $p['id']; ?>" class="btn-table edit" title="Edit Article"><i class="fa-regular fa-edit"></i></a>
                                                <form method="POST" action="delete-post.php" style="display:inline;margin:0;" onsubmit="return confirm('Are you absolutely sure you want to delete this article?');">
                                                    <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                                    <button type="submit" class="btn-table delete" title="Delete Article"><i class="fa-regular fa-trash-can"></i></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Panel 2: Advisor Contacts Tab Content -->
            <div class="tab-panel <?php echo ($active_tab === 'contacts') ? 'active' : ''; ?>" id="panel-contacts">
                <div class="panel-header">
                    <h2>Advisor Contacts &amp; Registrations</h2>
                    <form method="GET" action="dashboard.php" class="search-form" style="flex-wrap: wrap;">
                        <input type="hidden" name="tab" value="contacts">
                        <select name="city" style="padding: 9px 12px; border: 1px solid var(--border); border-radius: 10px; font-size: 13px; background: #fff;">
                            <option value="">All Cities</option>
                            <?php foreach ($advisor_cities as $acCity): ?>
                                <option value="<?php echo htmlspecialchars($acCity); ?>" <?php echo ($contact_city === $acCity) ? 'selected' : ''; ?>><?php echo htmlspecialchars($acCity); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="source" style="padding: 9px 12px; border: 1px solid var(--border); border-radius: 10px; font-size: 13px; background: #fff;">
                            <option value="">All Sources</option>
                            <?php foreach ($source_labels as $sKey => $sLabel): ?>
                                <option value="<?php echo htmlspecialchars($sKey); ?>" <?php echo ($contact_source === $sKey) ? 'selected' : ''; ?>><?php echo htmlspecialchars($sLabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-action btn-secondary">Filter</button>
                        <a href="dashboard.php?<?php echo htmlspecialchars(http_build_query(['tab' => 'contacts', 'city' => $contact_city, 'source' => $contact_source, 'export' => 'advisor_csv'])); ?>" class="btn-action btn-primary"><i class="fa-solid fa-download"></i> CSV</a>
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
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($advisor_contacts)): ?>
                                <tr>
                                    <td colspan="6" class="no-data">No advisor contacts found for the selected filters.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($advisor_contacts as $ac): ?>
                                    <?php
                                        $sk = (string) ($ac['source'] ?? 'advisor_contact');
                                        $sl = $source_labels[$sk] ?? $sk;
                                        $isReg = ($sk === 'register_modal');
                                    ?>
                                    <tr>
                                        <td><strong>#<?php echo (int) $ac['id']; ?></strong></td>
                                        <td>
                                            <div style="font-weight:600; color:var(--primary-dark); display:flex; align-items:center; gap:8px;">
                                                <i class="fa-regular fa-user-circle" style="font-size:18px; color:var(--primary);"></i>
                                                <?php echo htmlspecialchars((string) $ac['full_name']); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="tel:<?php echo htmlspecialchars((string) $ac['mobile_number']); ?>" style="color:var(--primary); text-decoration:none; font-weight:600;">
                                                +91 <?php echo htmlspecialchars((string) $ac['mobile_number']); ?>
                                            </a>
                                        </td>
                                        <td><span class="badge category"><?php echo htmlspecialchars((string) $ac['city']); ?></span></td>
                                        <td>
                                            <span class="badge <?php echo $isReg ? 'published' : 'lead-type'; ?>">
                                                <?php echo htmlspecialchars($sl); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-weight: 500; font-size: 13px; color: var(--text-dark);">
                                                <?php echo date('M d, Y g:i A', strtotime((string) $ac['created_at'])); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Panel 3: Customer Leads Tab Content -->
            <div class="tab-panel <?php echo ($active_tab === 'leads') ? 'active' : ''; ?>" id="panel-leads">
                <div class="panel-header">
                    <h2>Received Consultation Leads</h2>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Submit Date</th>
                                <th>Customer Name</th>
                                <th>Contact Details</th>
                                <th>Insurance Choice</th>
                                <th>Message Brief</th>
                                <th style="width: 80px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($leads)): ?>
                                <tr>
                                    <td colspan="6" class="no-data">No consultation leads received yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($leads as $l): ?>
                                    <tr>
                                        <td>
                                            <span style="font-weight: 600; font-size: 13px; color: var(--text-dark);">
                                                <?php echo date('M d, Y', strtotime($l['created_at'])); ?><br>
                                                <small style="color:var(--text-muted); font-weight:normal;"><?php echo date('g:i A', strtotime($l['created_at'])); ?></small>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="font-weight:600; color:var(--primary-dark); display:flex; align-items:center; gap:8px;">
                                                <i class="fa-regular fa-user-circle" style="font-size:18px; color:var(--primary);"></i>
                                                <?php echo htmlspecialchars($l['name']); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="lead-contact-info">
                                                <i class="fa-regular fa-envelope" style="color:var(--text-muted); margin-right:4px;"></i> <a href="mailto:<?php echo htmlspecialchars($l['email']); ?>"><?php echo htmlspecialchars($l['email']); ?></a><br>
                                                <?php if(!empty($l['phone'])): ?>
                                                    <i class="fa-solid fa-phone" style="color:var(--text-muted); margin-right:4px;"></i> <a href="tel:<?php echo htmlspecialchars($l['phone']); ?>"><?php echo htmlspecialchars($l['phone']); ?></a>
                                                <?php else: ?>
                                                    <span style="color:var(--text-muted); font-style:italic;">No phone provided</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge lead-type">
                                                <i class="fa-solid fa-shield-halved" style="margin-right: 4px; font-size:10px;"></i>
                                                <?php echo htmlspecialchars($l['insurance_type']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="lead-message-preview">
                                                <?php echo htmlspecialchars($l['message']); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <button type="button" class="btn-table view-lead" title="View Full Message"
                                                data-name="<?php echo htmlspecialchars((string) $l['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-email="<?php echo htmlspecialchars((string) $l['email'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-phone="<?php echo htmlspecialchars((string) $l['phone'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-insurance="<?php echo htmlspecialchars((string) $l['insurance_type'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-date="<?php echo htmlspecialchars(date('M d, Y \a\t g:i A', strtotime((string) $l['created_at'])), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-message="<?php echo htmlspecialchars((string) $l['message'], ENT_QUOTES, 'UTF-8'); ?>"
                                                onclick="openLeadModal(this)">
                                                <i class="fa-regular fa-envelope-open"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </section>
    </div>

    <!-- Detailed Lead Message Modal Popup -->
    <div class="modal" id="leadModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fa-regular fa-envelope"></i> Received Message Details</h3>
                <button class="modal-close" onclick="closeLeadModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="lead-detail-grid">
                    <div class="lead-detail-item">
                        <label>Customer Name</label>
                        <span id="modalName">--</span>
                    </div>
                    <div class="lead-detail-item">
                        <label>Date Received</label>
                        <span id="modalDate">--</span>
                    </div>
                    <div class="lead-detail-item">
                        <label>Email Address</label>
                        <span id="modalEmail">--</span>
                    </div>
                    <div class="lead-detail-item">
                        <label>Phone Number</label>
                        <span id="modalPhone">--</span>
                    </div>
                    <div class="lead-detail-item" style="grid-column: span 2;">
                        <label>Insurance Interest</label>
                        <span id="modalInsurance">--</span>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; color:var(--text-muted); margin-bottom:8px;">Full Message Body</label>
                    <div class="lead-message-full" id="modalMessage">--</div>
                </div>
            </div>
        </div>
    </div>

    <!-- JS Toggles and Sidebar Navigation Switcher -->
    <script>
        const sidebarLinks = document.querySelectorAll('.sidebar-nav-link');
        const panels = document.querySelectorAll('.tab-panel');
        
        // Headers configurations
        const headers = {
            'panel-blogs': {
                title: 'Blogs & Articles Feed',
                desc: 'Manage, edit, publish or draft all blog posts on the portal.',
                action: `<a href="edit-post.php" class="btn-action btn-primary"><i class="fa-solid fa-plus"></i> Add New Article</a>`,
                stats: 'stats-blogs'
            },
            'panel-contacts': {
                title: 'Advisor Contacts & Registrations',
                desc: 'View submissions from the hero advisor contact form and Register modal.',
                action: '',
                stats: 'stats-contacts'
            },
            'panel-leads': {
                title: 'Customer Consultation Leads',
                desc: 'View, read, and coordinate client query responses received from the site contact form.',
                action: '',
                stats: 'stats-leads'
            }
        };

        const pageTitle = document.getElementById('page-header-title');
        const pageDesc = document.getElementById('page-header-desc');
        const headerAction = document.getElementById('header-action-container');
        const allStatsIds = ['stats-blogs', 'stats-contacts', 'stats-leads'];

        function activateTab(targetId) {
            sidebarLinks.forEach(l => l.classList.toggle('active', l.getAttribute('data-target') === targetId));
            panels.forEach(p => p.classList.toggle('active', p.id === targetId));
            const config = headers[targetId] || headers['panel-blogs'];
            pageTitle.textContent = config.title;
            pageDesc.textContent = config.desc;
            headerAction.innerHTML = config.action;
            allStatsIds.forEach(id => {
                const el = document.getElementById(id);
                if (el) el.style.display = (id === config.stats) ? 'grid' : 'none';
            });
        }

        sidebarLinks.forEach(link => {
            link.addEventListener('click', () => {
                activateTab(link.getAttribute('data-target'));
            });
        });

        // Initialize header for server-selected active tab
        activateTab('panel-<?php echo $active_tab; ?>');

        // Modal triggers (XSS-safe textContent + dataset)
        const modal = document.getElementById('leadModal');

        function openLeadModal(btn) {
            const name = btn.dataset.name || '';
            const email = btn.dataset.email || '';
            const phone = btn.dataset.phone || '';
            const insurance = btn.dataset.insurance || '';
            const date = btn.dataset.date || '';
            const message = btn.dataset.message || '';

            document.getElementById('modalName').textContent = name;

            const emailEl = document.getElementById('modalEmail');
            emailEl.textContent = '';
            if (email) {
                const a = document.createElement('a');
                a.href = 'mailto:' + email;
                a.style.cssText = 'color:var(--primary);text-decoration:none;font-weight:600;';
                a.textContent = email;
                emailEl.appendChild(a);
            } else {
                const s = document.createElement('span');
                s.style.cssText = 'color:var(--text-muted);font-style:italic;';
                s.textContent = 'No email provided';
                emailEl.appendChild(s);
            }

            const phoneEl = document.getElementById('modalPhone');
            phoneEl.textContent = '';
            if (phone) {
                const a = document.createElement('a');
                a.href = 'tel:' + phone;
                a.style.cssText = 'color:var(--primary);text-decoration:none;font-weight:600;';
                a.textContent = phone;
                phoneEl.appendChild(a);
            } else {
                const s = document.createElement('span');
                s.style.cssText = 'color:var(--text-muted);font-style:italic;';
                s.textContent = 'No phone provided';
                phoneEl.appendChild(s);
            }

            document.getElementById('modalInsurance').textContent = insurance;
            document.getElementById('modalDate').textContent = date;
            document.getElementById('modalMessage').textContent = message;

            modal.style.display = 'flex';
        }

        function closeLeadModal() {
            modal.style.display = 'none';
        }

        // Close on clicking overlay outside the content block
        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeLeadModal();
            }
        });
    </script>
</body>
</html>
