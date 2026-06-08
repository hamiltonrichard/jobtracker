<?php
/**
 * contact_manager.php
 * Full recruiter directory with all address, phone, and company fields.
 */
require_once 'config.php';
checkLogin();
include 'header.php';

$edit_id = $_GET['edit_id'] ?? null;
$search = $_GET['search'] ?? '';

// 1. Initialize data structure for all fields [1, 2]
$contact_data = [
    'first_name' => '', 'last_name' => '', 'company_name' => '', 
    'street_address' => '', 'city' => '', 'state' => '', 'zip' => '', 
    'primary_phone' => '', 'secondary_phone' => '', 'email' => '', 'web_url' => ''
];

if ($edit_id) {
    $stmt = $pdo->prepare("SELECT * FROM contacts WHERE id = ?");
    $stmt->execute([$edit_id]);
    $fetched = $stmt->fetch();
    if ($fetched) $contact_data = $fetched;
}

// 2. Handle Saving with ALL fields [6]
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) die("CSRF validation failed.");

    $params = [
        $_POST['first_name'], $_POST['last_name'], $_POST['company_name'],
        $_POST['street_address'], $_POST['city'], $_POST['state'], $_POST['zip'],
        $_POST['primary_phone'], $_POST['secondary_phone'], $_POST['email'], $_POST['web_url']
    ];

    if ($edit_id) {
        $sql = "UPDATE contacts SET first_name=?, last_name=?, company_name=?, street_address=?, 
                city=?, state=?, zip=?, primary_phone=?, secondary_phone=?, email=?, web_url=? WHERE id=?";
        $params[] = $edit_id;
    } else {
        $sql = "INSERT INTO contacts (first_name, last_name, company_name, street_address, 
                city, state, zip, primary_phone, secondary_phone, email, web_url) VALUES (?,?,?,?,?,?,?,?,?,?,?)";
    }
    
    $pdo->prepare($sql)->execute($params);
    header("Location: contact_manager.php");
    exit;
}

// 3. Search Logic for Directory [Conversation History]
$query_sql = "SELECT * FROM contacts";
$query_params = [];
if ($search) {
    $query_sql .= " WHERE first_name LIKE :q OR last_name LIKE :q OR company_name LIKE :q OR email LIKE :q";
    $query_params = ['q' => "%$search%"];
}
$contacts_list = $pdo->prepare($query_sql . " ORDER BY last_name ASC");
$contacts_list->execute($query_params);
?>

<h1>Contact Manager</h1>

<div class="calendar-card">
    <h3><?= $edit_id ? "Edit Contact" : "Add New Contact" ?></h3>
    <form method="POST">
        <!-- FIXED: Removed space in CSRF tag to allow saving [4, 5] -->
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        
        <label>Full Name:</label><br>
        <div style="display: flex; gap: 10px; margin-bottom: 20px;">
            <input type="text" name="first_name" placeholder="First Name" value="<?= htmlspecialchars($contact_data['first_name']) ?>" style="width: 245px;" required>
            <input type="text" name="last_name" placeholder="Last Name" value="<?= htmlspecialchars($contact_data['last_name']) ?>" style="width: 245px;" required>
        </div>

        <label>Company Name:</label><br>
        <input type="text" name="company_name" value="<?= htmlspecialchars($contact_data['company_name']) ?>"><br>

        <label>Street Address:</label><br>
        <input type="text" name="street_address" value="<?= htmlspecialchars($contact_data['street_address']) ?>"><br>

        <label>City, State, Zip:</label><br>
        <div style="display: flex; gap: 10px; margin-bottom: 20px;">
            <input type="text" name="city" placeholder="City" value="<?= htmlspecialchars($contact_data['city']) ?>" style="width: 240px;">
            <input type="text" name="state" placeholder="ST" value="<?= htmlspecialchars($contact_data['state']) ?>" style="width: 80px;">
            <input type="text" name="zip" placeholder="Zip" value="<?= htmlspecialchars($contact_data['zip']) ?>" style="width: 150px;">
        </div>

        <label>Primary & Secondary Phone:</label><br>
        <div style="display: flex; gap: 10px; margin-bottom: 20px;">
            <input type="text" name="primary_phone" placeholder="Primary Phone" value="<?= htmlspecialchars($contact_data['primary_phone']) ?>" style="width: 245px;">
            <input type="text" name="secondary_phone" placeholder="Secondary Phone" value="<?= htmlspecialchars($contact_data['secondary_phone']) ?>" style="width: 245px;">
        </div>

        <label>Email Address:</label><br>
        <input type="email" name="email" value="<?= htmlspecialchars($contact_data['email']) ?>"><br>

        <label>Website / LinkedIn URL:</label><br>
        <input type="url" name="web_url" value="<?= htmlspecialchars($contact_data['web_url']) ?>"><br>

        <button type="submit" class="btn"><?= $edit_id ? "Update" : "Save" ?> Contact</button>
        <?php if ($edit_id): ?> <a href="contact_manager.php" style="margin-left:10px;">Cancel</a> <?php endif; ?>
    </form>
</div>

<hr>

<!-- Directory Search -->
<form method="GET" style="margin-bottom: 20px;">
    <input type="text" name="search" placeholder="Search contacts..." value="<?= htmlspecialchars($search) ?>" style="width: 400px; margin-bottom: 0;">
    <button type="submit" class="btn">Search</button>
</form>

<h3>Stored Contacts Directory</h3>
<table>
    <thead>
        <tr>
            <th>Name & Company</th>
            <th>Location</th>
            <th>Contact Details</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($contacts_list->fetchAll() as $c): ?>
            <tr>
                <td>
                    <strong><?= htmlspecialchars($c['last_name'] . ", " . $c['first_name']) ?></strong><br>
                    <small><?= htmlspecialchars($c['company_name'] ?? 'N/A') ?></small>
                </td>
                <td><?= htmlspecialchars($c['city'] . ", " . $c['state']) ?></td>
                <td>
                    <a href="mailto:<?= $c['email'] ?>"><?= htmlspecialchars($c['email']) ?></a><br>
                    <a href="tel:<?= $c['primary_phone'] ?>"><?= htmlspecialchars($c['primary_phone']) ?></a>
                </td>
                <td><a href="contact_manager.php?edit_id=<?= $c['id'] ?>">Edit</a></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include 'footer.php'; ?>

