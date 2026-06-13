<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get family_number and member_number
$member_number = $_GET['member_number'] ?? '';
$family_number = $_GET['family_number'] ?? '';

if (!$member_number || !$family_number) {
    die("Family number or member number not provided.");
}

// Fetch member name for display (optional)
$stmt = $conn->prepare("SELECT name FROM members WHERE family_number = ? AND member_number = ?");
$stmt->bind_param("ss", $family_number, $member_number);
$stmt->execute();
$stmt->bind_result($member_name);
if (!$stmt->fetch()) {
    $stmt->close();
    die("Member not found.");
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Maternal & Child Health</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f0f4f8;
            padding: 40px;
            text-align: center;
        }
        h1 {
            color: #003366;
        }
        .button-group {
            margin-top: 40px;
        }
        .button-group a {
            display: block;
            width: 300px;
            margin: 20px auto;
            padding: 15px;
            background: #0066cc;
            color: white;
            text-decoration: none;
            font-size: 18px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: background 0.3s;
        }
        .button-group a:hover {
            background: #004c99;
        }
    </style>
</head>
<body>

<h1>Maternal & Child Health</h1>
<p><strong>Member Number:</strong> <?php echo htmlspecialchars($member_number); ?></p>
<p><strong>Family Number:</strong> <?php echo htmlspecialchars($family_number); ?></p>
<p><strong>Name:</strong> <?php echo htmlspecialchars($member_name); ?></p>

<div class="button-group">
    <a href="gynecological.php?member_number=<?php echo urlencode($member_number); ?>&family_number=<?php echo urlencode($family_number); ?>">
        1. Gynecological History
    </a>

    <a href="obstetrical.php?member_number=<?php echo urlencode($member_number); ?>&family_number=<?php echo urlencode($family_number); ?>">
        2. Obstetrical History
    </a>
</div>

</body>
</html>
