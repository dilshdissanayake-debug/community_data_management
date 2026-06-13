<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$family_number = $_POST['family_number'] ?? '';
$upload_dir = "uploads/photos/";

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if (isset($_FILES['family_photo']) && $_FILES['family_photo']['error'] === UPLOAD_ERR_OK) {
    $tmpPath = $_FILES['family_photo']['tmp_name'];
    $originalName = basename($_FILES['family_photo']['name']);
    $cleanName = time() . "_" . preg_replace("/[^A-Za-z0-9.\-_]/", "", $originalName);
    $destination = $upload_dir . $cleanName;

    if (move_uploaded_file($tmpPath, $destination)) {
        $stmt = $conn->prepare("INSERT INTO family_photos (family_number, photo) VALUES (?, ?)");
        $stmt->bind_param("ss", $family_number, $cleanName);
        $stmt->execute();
        $stmt->close();

        header("Location: family_photo.php?family_number=" . urlencode($family_number));
        exit();
    } else {
        echo "❌ Failed to move uploaded file.";
    }
} else {
    echo "❌ No file uploaded or upload error.";
}
?>
