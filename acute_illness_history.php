<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get family_number and member_number from GET or POST (POST takes precedence on submit)
$family_number = $_POST['family_number'] ?? (isset($_GET['family_number']) ? trim($_GET['family_number']) : '');
$member_number = $_POST['member_number'] ?? (isset($_GET['member_number']) ? trim($_GET['member_number']) : '');

if (!$family_number || !$member_number) {
    die("Family number or member number not provided.");
}

// Fetch member name for display and validation
$member_name = '';
$stmt = $conn->prepare("SELECT name FROM members WHERE family_number = ? AND member_number = ?");
$stmt->bind_param("ss", $family_number, $member_number);
$stmt->execute();
$stmt->bind_result($member_name);
if (!$stmt->fetch()) {
    die("Member not found.");
}
$stmt->close();

// Initialize variables for form fields
$illness = '';
$hospitalization = '';
$medications = '';
$message = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $illness = trim($_POST['illness'] ?? '');
    $hospitalization = $_POST['hospitalization'] ?? '';
    $medications = trim($_POST['medications'] ?? '');

    // Basic validation
    if (empty($illness)) {
        $message = "Please enter the illness.";
    } elseif (!in_array($hospitalization, ['Yes', 'No'])) {
        $message = "Please select hospitalization status.";
    } elseif (empty($medications)) {
        $message = "Please enter medications details.";
    } else {
        // Insert into database
        $stmt = $conn->prepare("INSERT INTO acute_illness_history (family_number, member_number, illness, hospitalization, medications) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $family_number, $member_number, $illness, $hospitalization, $medications);

        if ($stmt->execute()) {
            $stmt->close();
            // Redirect back to person.php with family_number and member_number
            header("Location: person.php?family_number=" . urlencode($family_number) . "&member_number=" . urlencode($member_number));
            exit();
        } else {
            $message = "Database error: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Acute Illness History</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f9f9f9; padding: 20px; }
        form { max-width: 600px; margin: auto; background: #fff; padding: 25px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #003366; }
        label { display: block; margin-top: 15px; font-weight: bold; }
        input[type="text"], textarea, select { width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ccc; border-radius: 5px; }
        .radio-group { margin-top: 10px; }
        .radio-group label { font-weight: normal; margin-right: 15px; }
        button { margin-top: 20px; width: 100%; padding: 12px; background: #0066cc; color: white; border: none; border-radius: 6px; font-size: 16px; cursor: pointer; }
        button:hover { background: #004c99; }
        .message { margin-top: 15px; font-weight: bold; color: red; text-align: center; }
        .member-info {
            font-weight: bold;
            color: #003366;
            margin-bottom: 20px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 10px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
    </style>
</head>
<body>

<h2>Acute Illness History</h2>

<div class="member-info">
    Family Number: <?php echo htmlspecialchars($family_number); ?><br>
    Member Number: <?php echo htmlspecialchars($member_number); ?><br>
    Name: <?php echo htmlspecialchars($member_name); ?>
</div>

<?php if ($message): ?>
    <div class="message"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<form method="POST" action="">
    <!-- Important: Include family_number and member_number as hidden inputs -->
    <input type="hidden" name="family_number" value="<?php echo htmlspecialchars($family_number); ?>">
    <input type="hidden" name="member_number" value="<?php echo htmlspecialchars($member_number); ?>">

    <label>Illness:</label>
    <input type="text" name="illness" value="<?php echo htmlspecialchars($illness); ?>" required>

    <label>Hospitalization:</label>
    <div class="radio-group">
        <label><input type="radio" name="hospitalization" value="Yes" <?php if ($hospitalization === 'Yes') echo 'checked'; ?> required> Yes</label>
        <label><input type="radio" name="hospitalization" value="No" <?php if ($hospitalization === 'No') echo 'checked'; ?>> No</label>
    </div>

    <label>Medications:</label>
    <textarea name="medications" rows="4" required><?php echo htmlspecialchars($medications); ?></textarea>

    <button type="submit">Save & Back</button>
</form>

</body>
</html>
