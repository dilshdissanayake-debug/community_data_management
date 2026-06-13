<?php
// download_table.php

$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$allowed_tables = [
    "acute_illness_history", "beliefs", "current_pregnancy",
    "environment", "garden", "gynecological_data", "healthcare",
    "health_conditions", "health_habits", "immunization_history",
    "infant_child_history", "medication_usage", "members", "nutrition",
    "social_relationships", "water_sanitation", "family_photos"
];

if (!isset($_GET['table']) || !in_array($_GET['table'], $allowed_tables)) {
    http_response_code(400);
    die("Invalid or missing table name.");
}

$table = $_GET['table'];

// Set CSV headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $table . '.csv');

// Prepare output
$output = fopen('php://output', 'w');

// Fetch data from the table
$result = $conn->query("SELECT * FROM `$table`");

if ($result && $result->num_rows > 0) {
    $fields = $result->fetch_fields();
    $headers = [];
    foreach ($fields as $field) {
        $headers[] = $field->name;
    }
    fputcsv($output, $headers);

    // Create a folder to store images if the table is 'family_photos'
    if ($table === 'family_photos') {
        $photoDir = __DIR__ . '/exported_photos';
        if (!file_exists($photoDir)) {
            mkdir($photoDir, 0777, true);
        }
    }

    while ($row = $result->fetch_assoc()) {
        // For family_photos, store photo as file and include path in CSV
        if ($table === 'family_photos' && isset($row['photo']) && !empty($row['photo'])) {
            $photo_id = isset($row['id']) ? $row['id'] : uniqid();
            $filename = "photo_$photo_id.jpg";
            $file_path = $photoDir . '/' . $filename;

            // Save binary image to file
            file_put_contents($file_path, $row['photo']);

            // Add file path (relative) to CSV instead of binary data
            $row['photo'] = 'exported_photos/' . $filename;
        }

        fputcsv($output, $row);
    }
} else {
    fputcsv($output, ['No data available']);
}

fclose($output);
$conn->close();
exit;
