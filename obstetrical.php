<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$member_number = isset($_GET['member_number']) ? trim($_GET['member_number']) : '';
$family_number = isset($_GET['family_number']) ? trim($_GET['family_number']) : '';

if (!$member_number || !$family_number) {
    die("❌ Member number or family number not provided.");
}

// Optionally confirm that the member really belongs to this family
$stmt = $conn->prepare("SELECT name FROM members WHERE family_number = ? AND member_number = ?");
$stmt->bind_param("ss", $family_number, $member_number);
$stmt->execute();
$stmt->bind_result($member_name);
if (!$stmt->fetch()) {
    $stmt->close();
    die("❌ Member not found in this family.");
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Obstetrical Section</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #eef6ff;
            padding: 30px;
        }
        .container {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            text-align: center;
        }
        h2 {
            color: #003366;
            margin-bottom: 20px;
        }
        .info {
            background: #f0f8ff;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 16px;
            color: #333;
        }
        .btn {
            display: block;
            width: 100%;
            padding: 15px;
            margin: 15px 0;
            font-size: 18px;
            color: white;
            background: #0077cc;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn:hover {
            background: #005fa3;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Obstetrical Section</h2>

    <div class="info">
        <strong>Family Number:</strong> <?php echo htmlspecialchars($family_number); ?><br>
        <strong>Member Number:</strong> <?php echo htmlspecialchars($member_number); ?><br>
        <strong>Name:</strong> <?php echo htmlspecialchars($member_name); ?>
    </div>

    <a class="btn" href="current_pregnancy.php?member_number=<?php echo urlencode($member_number); ?>&family_number=<?php echo urlencode($family_number); ?>">
        ➤ Current Pregnancies
    </a>

    <a class="btn" href="infant_child_history.php?member_number=<?php echo urlencode($member_number); ?>&family_number=<?php echo urlencode($family_number); ?>">
        ➤ Infant and Child History Taking
    </a>
</div>

</body>
</html>
