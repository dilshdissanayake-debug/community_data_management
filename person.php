<?php
// Connect to database
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$member_number = isset($_GET['member_number']) ? trim($_GET['member_number']) : '';
$family_number = isset($_GET['family_number']) ? trim($_GET['family_number']) : '';

if (!$member_number || !$family_number) {
    die("❌ Member number or family number not provided.");
}

// Fetch member info using both family_number and member_number
$stmt = $conn->prepare("SELECT * FROM members WHERE family_number = ? AND member_number = ?");
$stmt->bind_param("ss", $family_number, $member_number);
$stmt->execute();
$result = $stmt->get_result();
$person = $result->fetch_assoc();
$stmt->close();

if (!$person) {
    die("❌ Person not found.");
}


// Determine if "Maternal and Child" button should show
$show_maternal_child = false;
$eligible_statuses = ['married', 'widowed', 'divorced', 'separated'];

if (
    isset($person['gender'], $person['marital_status']) &&
    strtoupper($person['gender']) === 'F' &&
    in_array(strtolower($person['marital_status']), $eligible_statuses)
) {
    $show_maternal_child = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Person Details - <?php echo htmlspecialchars($person['name'] ?? ''); ?></title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f5f8fa;
            margin: 0; padding: 20px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        h1 {
            color: #004080;
            text-align: center;
        }
        .person-info {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            text-align: center;
        }
        .buttons {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
        }
        .btn {
            background-color: #0066cc;
            color: white;
            text-align: center;
            padding: 15px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            font-size: 18px;
            transition: background-color 0.3s;
        }
        .btn:hover {
            background-color: #0052a3;
        }
        .btn-home {
            background-color: #28a745; /* green */
        }

        .btn-home:hover {
            background-color: #1e7e34;
        }

    </style>
</head>
<body>

<h1>Person Details</h1>

<div class="person-info">
    <p><strong>Name:</strong> <?php echo htmlspecialchars($person['name']); ?></p>
    <p><strong>Gender:</strong> <?php echo htmlspecialchars($person['gender']); ?></p>
    <p><strong>Marital Status:</strong> <?php echo htmlspecialchars($person['marital_status']); ?></p>
<p><strong>Age:</strong> <?php 
    $age_years = $person['age_years'] ?? 0;
    $age_months = $person['age_months'] ?? 0;
    echo htmlspecialchars("$age_years years, $age_months months");
?></p>
    <!-- Add more fields here if needed -->
</div>

<div class="buttons">
    <a class="btn" href="social_relationships.php?family_number=<?php echo urlencode($family_number); ?>&member_number=<?php echo urlencode($member_number); ?>">1. Social Relationships</a>
    <a class="btn" href="health_conditions.php?family_number=<?php echo urlencode($family_number); ?>&member_number=<?php echo urlencode($member_number); ?>">2. Health and Disease Conditions</a>
    <a class="btn" href="medication_usage.php?family_number=<?php echo urlencode($family_number); ?>&member_number=<?php echo urlencode($member_number); ?>">3. Medication Usage</a>
    <a class="btn" href="acute_illness_history.php?family_number=<?php echo urlencode($family_number); ?>&member_number=<?php echo urlencode($member_number); ?>">4. History of Acute Illnesses</a>
    <a class="btn" href="health_habits.php?family_number=<?php echo urlencode($family_number); ?>&member_number=<?php echo urlencode($member_number); ?>">5. Health Habits</a>

    <?php if ($show_maternal_child): ?>
        <a class="btn" href="maternal_child.php?family_number=<?php echo urlencode($family_number); ?>&member_number=<?php echo urlencode($member_number); ?>">6. Maternal and Child</a>
    <?php endif; ?>
    <a class="btn btn-home" href="member.php">🏠 Home</a>
</div>


</body>
</html>
