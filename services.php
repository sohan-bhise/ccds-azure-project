<?php
// Database connection
$host = "ccds-db-sohan.postgres.database.azure.com";
$dbname = "postgres";
$user = "azureuser";
$password = "Sohan@ccds2026";

try {
    $pdo = new PDO("pgsql:host=$host;dbname=$dbname;sslmode=require", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("<div style='color:red;padding:2rem;font-family:monospace'>Connection failed: " . $e->getMessage() . "</div>");
}

// Handle form actions
$message = "";
$edit_record = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // CREATE
    if ($action === 'create') {
        $name = trim($_POST['service_name']);
        $purpose = trim($_POST['purpose']);
        $status = $_POST['status'];
        if ($name && $purpose) {
            $stmt = $pdo->prepare("INSERT INTO cloud_services (service_name, purpose, status) VALUES (?, ?, ?)");
            $stmt->execute([$name, $purpose, $status]);
            $message = "Service added successfully.";
        }
    }

    // UPDATE
    if ($action === 'update') {
        $id = $_POST['id'];
        $name = trim($_POST['service_name']);
        $purpose = trim($_POST['purpose']);
        $status = $_POST['status'];
        $stmt = $pdo->prepare("UPDATE cloud_services SET service_name=?, purpose=?, status=? WHERE id=?");
        $stmt->execute([$name, $purpose, $status, $id]);
        $message = "Service updated successfully.";
    }

    // DELETE
    if ($action === 'delete') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM cloud_services WHERE id=?");
        $stmt->execute([$id]);
        $message = "Service deleted.";
    }
}

// Load edit record
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM cloud_services WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $edit_record = $stmt->fetch(PDO::FETCH_ASSOC);
}

// READ all
$records = $pdo->query("SELECT * FROM cloud_services ORDER BY date_added DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>CloudDeploy — Services Log</title>
  <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;800&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --bg: #050a0f;
      --surface: #0d1821;
      --border: #1a2e42;
      --accent: #00d4ff;
      --accent2: #0077ff;
      --text: #c8dce8;
      --muted: #4a6a82;
      --white: #eaf4fb;
      --green: #00ff99;
      --red: #ff4466;
      --yellow: #ffd700;
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      background: var(--bg);
      color: var(--text);
      font-family: 'Syne', sans-serif;
      min-height: 100vh;
    }

    body::before {
      content: '';
      position: fixed;
      inset: 0;
      background-image:
        linear-gradient(rgba(0,212,255,0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(0,212,255,0.04) 1px, transparent 1px);
      background-size: 50px 50px;
      pointer-events: none;
      z-index: 0;
    }

    nav {
      position: fixed;
      top: 0; left: 0; right: 0;
      z-index: 100;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1.2rem 3rem;
      background: rgba(5,10,15,0.85);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
    }

    .logo {
      font-family: 'Space Mono', monospace;
      font-size: 1rem;
      color: var(--accent);
    }
    .logo span { color: var(--white); }

    nav ul { list-style: none; display: flex; gap: 2.5rem; }
    nav ul a {
      text-decoration: none;
      color: var(--muted);
      font-size: 0.9rem;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      transition: color 0.2s;
    }
    nav ul a:hover, nav ul a.active { color: var(--accent); }

    .page-header {
      position: relative;
      z-index: 1;
      padding: 10rem 3rem 3rem;
      max-width: 1100px;
      margin: 0 auto;
    }

    .tag {
      display: inline-block;
      font-family: 'Space Mono', monospace;
      font-size: 0.75rem;
      color: var(--accent);
      border: 1px solid var(--accent);
      padding: 0.3rem 0.8rem;
      border-radius: 2px;
      margin-bottom: 1.5rem;
      letter-spacing: 0.1em;
    }

    .page-header h1 {
      font-size: clamp(2.2rem, 4vw, 3.5rem);
      font-weight: 800;
      color: var(--white);
      line-height: 1.1;
    }

    .page-header p {
      margin-top: 1rem;
      font-size: 1rem;
      color: var(--muted);
      max-width: 560px;
      line-height: 1.7;
    }

    .content {
      position: relative;
      z-index: 1;
      max-width: 1100px;
      margin: 0 auto;
      padding: 1rem 3rem 6rem;
    }

    /* Message */
    .message {
      font-family: 'Space Mono', monospace;
      font-size: 0.82rem;
      color: var(--green);
      border: 1px solid rgba(0,255,153,0.3);
      background: rgba(0,255,153,0.05);
      padding: 1rem 1.5rem;
      margin-bottom: 2rem;
    }

    /* Form */
    .form-card {
      border: 1px solid var(--border);
      background: var(--surface);
      padding: 2.5rem;
      margin-bottom: 3rem;
    }

    .form-label {
      font-family: 'Space Mono', monospace;
      font-size: 0.72rem;
      color: var(--accent);
      letter-spacing: 0.12em;
      text-transform: uppercase;
      margin-bottom: 1.5rem;
      display: block;
    }

    .form-grid {
      display: grid;
      grid-template-columns: 1fr 1fr auto;
      gap: 1rem;
      align-items: end;
    }

    @media (max-width: 700px) {
      .form-grid { grid-template-columns: 1fr; }
    }

    .field { display: flex; flex-direction: column; gap: 0.5rem; }

    .field label {
      font-family: 'Space Mono', monospace;
      font-size: 0.7rem;
      color: var(--muted);
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .field input, .field select {
      background: var(--bg);
      border: 1px solid var(--border);
      color: var(--white);
      padding: 0.75rem 1rem;
      font-family: 'Syne', sans-serif;
      font-size: 0.9rem;
      outline: none;
      transition: border-color 0.2s;
      border-radius: 2px;
    }

    .field input:focus, .field select:focus {
      border-color: var(--accent);
    }

    .field select option { background: var(--surface); }

    .btn {
      padding: 0.75rem 1.8rem;
      font-family: 'Space Mono', monospace;
      font-size: 0.8rem;
      letter-spacing: 0.08em;
      border: none;
      cursor: pointer;
      border-radius: 2px;
      transition: all 0.2s;
      white-space: nowrap;
    }

    .btn-primary {
      background: var(--accent);
      color: var(--bg);
      font-weight: 700;
    }
    .btn-primary:hover {
      background: var(--white);
      transform: translateY(-2px);
    }

    .btn-edit {
      background: transparent;
      border: 1px solid var(--border);
      color: var(--accent);
      padding: 0.4rem 1rem;
      font-size: 0.72rem;
    }
    .btn-edit:hover { border-color: var(--accent); }

    .btn-delete {
      background: transparent;
      border: 1px solid var(--border);
      color: var(--red);
      padding: 0.4rem 1rem;
      font-size: 0.72rem;
    }
    .btn-delete:hover { border-color: var(--red); }

    .btn-cancel {
      background: transparent;
      border: 1px solid var(--border);
      color: var(--muted);
      padding: 0.75rem 1.2rem;
    }
    .btn-cancel:hover { border-color: var(--muted); color: var(--white); }

    /* Table */
    .table-label {
      font-family: 'Space Mono', monospace;
      font-size: 0.72rem;
      color: var(--accent);
      letter-spacing: 0.15em;
      text-transform: uppercase;
      margin-bottom: 1rem;
    }

    .table-wrap { overflow-x: auto; }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    thead th {
      font-family: 'Space Mono', monospace;
      font-size: 0.7rem;
      color: var(--muted);
      letter-spacing: 0.12em;
      text-transform: uppercase;
      text-align: left;
      padding: 1rem 1.2rem;
      background: var(--surface);
      border-bottom: 1px solid var(--border);
    }

    tbody td {
      padding: 1rem 1.2rem;
      background: var(--bg);
      border-bottom: 1px solid var(--border);
      font-size: 0.9rem;
      vertical-align: middle;
    }

    tbody tr:hover td { background: var(--surface); }

    .status-badge {
      display: inline-block;
      font-family: 'Space Mono', monospace;
      font-size: 0.68rem;
      padding: 0.25rem 0.7rem;
      border-radius: 2px;
      letter-spacing: 0.08em;
    }

    .status-active {
      background: rgba(0,255,153,0.08);
      color: var(--green);
      border: 1px solid rgba(0,255,153,0.25);
    }

    .status-inactive {
      background: rgba(255,68,102,0.08);
      color: var(--red);
      border: 1px solid rgba(255,68,102,0.25);
    }

    .status-planned {
      background: rgba(255,215,0,0.08);
      color: var(--yellow);
      border: 1px solid rgba(255,215,0,0.25);
    }

    .actions { display: flex; gap: 0.5rem; }

    .empty {
      text-align: center;
      padding: 3rem;
      font-family: 'Space Mono', monospace;
      font-size: 0.82rem;
      color: var(--muted);
      background: var(--bg);
      border-bottom: 1px solid var(--border);
    }

    footer {
      position: relative;
      z-index: 1;
      border-top: 1px solid var(--border);
      padding: 2rem 3rem;
      text-align: center;
      font-family: 'Space Mono', monospace;
      font-size: 0.75rem;
      color: var(--muted);
    }
  </style>
</head>
<body>

<nav>
  <div class="logo">&lt;<span>cloud</span>deploy /&gt;</div>
  <ul>
    <li><a href="index.html">Home</a></li>
    <li><a href="setup.html">My Setup</a></li>
    <li><a href="assets.html">Assets</a></li>
    <li><a href="services.php" class="active">Services Log</a></li>
    <li><a href="contact.html">Contact</a></li>
  </ul>
</nav>

<div class="page-header">
  <div class="tag">// Azure PostgreSQL — CRUD Operations</div>
  <h1>Cloud Services<br>Log</h1>
  <p>Track and manage all Azure services used in this deployment. Data is stored in an Azure PostgreSQL Flexible Server database.</p>
</div>

<div class="content">

  <?php if ($message): ?>
    <div class="message">// <?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <!-- FORM: Create or Edit -->
  <div class="form-card">
    <?php if ($edit_record): ?>
      <span class="form-label">// Edit Service — ID #<?= $edit_record['id'] ?></span>
      <form method="POST">
        <input type="hidden" name="action" value="update"/>
        <input type="hidden" name="id" value="<?= $edit_record['id'] ?>"/>
        <div class="form-grid">
          <div class="field">
            <label>Service Name</label>
            <input type="text" name="service_name" value="<?= htmlspecialchars($edit_record['service_name']) ?>" required/>
          </div>
          <div class="field">
            <label>Purpose</label>
            <input type="text" name="purpose" value="<?= htmlspecialchars($edit_record['purpose']) ?>" required/>
          </div>
          <div class="field">
            <label>Status</label>
            <select name="status">
              <option <?= $edit_record['status']==='Active'?'selected':'' ?>>Active</option>
              <option <?= $edit_record['status']==='Inactive'?'selected':'' ?>>Inactive</option>
              <option <?= $edit_record['status']==='Planned'?'selected':'' ?>>Planned</option>
            </select>
          </div>
        </div>
        <div style="margin-top:1.2rem; display:flex; gap:1rem;">
          <button type="submit" class="btn btn-primary">Update Service</button>
          <a href="services.php" class="btn btn-cancel">Cancel</a>
        </div>
      </form>
    <?php else: ?>
      <span class="form-label">// Add New Service</span>
      <form method="POST">
        <input type="hidden" name="action" value="create"/>
        <div class="form-grid">
          <div class="field">
            <label>Service Name</label>
            <input type="text" name="service_name" placeholder="e.g. Azure VM" required/>
          </div>
          <div class="field">
            <label>Purpose</label>
            <input type="text" name="purpose" placeholder="e.g. Hosts the web application" required/>
          </div>
          <div class="field">
            <label>Status</label>
            <select name="status">
              <option>Active</option>
              <option>Inactive</option>
              <option>Planned</option>
            </select>
          </div>
        </div>
        <div style="margin-top:1.2rem;">
          <button type="submit" class="btn btn-primary">+ Add Service</button>
        </div>
      </form>
    <?php endif; ?>
  </div>

  <!-- TABLE: Read -->
  <div class="table-label">// Registered Services (<?= count($records) ?> total)</div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Service Name</th>
          <th>Purpose</th>
          <th>Status</th>
          <th>Date Added</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($records)): ?>
          <tr><td colspan="6" class="empty">No services logged yet. Add your first one above.</td></tr>
        <?php else: ?>
          <?php foreach ($records as $row): ?>
            <tr>
              <td style="font-family:'Space Mono',monospace; color:var(--muted); font-size:0.8rem;"><?= $row['id'] ?></td>
              <td style="color:var(--white); font-weight:600;"><?= htmlspecialchars($row['service_name']) ?></td>
              <td style="color:var(--muted);"><?= htmlspecialchars($row['purpose']) ?></td>
              <td>
                <span class="status-badge status-<?= strtolower($row['status']) ?>">
                  ● <?= htmlspecialchars($row['status']) ?>
                </span>
              </td>
              <td style="font-family:'Space Mono',monospace; font-size:0.78rem; color:var(--muted);"><?= $row['date_added'] ?></td>
              <td>
                <div class="actions">
                  <a href="services.php?edit=<?= $row['id'] ?>" class="btn btn-edit">Edit</a>
                  <form method="POST" onsubmit="return confirm('Delete this service?')">
                    <input type="hidden" name="action" value="delete"/>
                    <input type="hidden" name="id" value="<?= $row['id'] ?>"/>
                    <button type="submit" class="btn btn-delete">Delete</button>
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

<footer>
  &copy; 2026 — Built on Azure &nbsp;|&nbsp; CCDS Lab Assignment &nbsp;|&nbsp; PostgreSQL Flexible Server
</footer>

</body>
</html>
