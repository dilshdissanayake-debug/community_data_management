<?php
header('Content-Type: application/json');
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed']);
    exit();
}

$family_number = isset($_GET['family_number']) ? $_GET['family_number'] : '';

if (!$family_number) {
    echo json_encode(['address' => '']);
    exit();
}

// Get address for this family_number from members table (first non-empty address)
$stmt = $conn->prepare("SELECT address FROM members WHERE family_number = ? AND address IS NOT NULL AND address != '' LIMIT 1");
$stmt->bind_param("s", $family_number);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode(['address' => $row['address']]);
} else {
    echo json_encode(['address' => '']);
}

$stmt->close();
$conn->close();
?>
