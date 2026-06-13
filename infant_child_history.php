<?php
$conn = new mysqli("localhost", "root", "", "com");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$family_number = isset($_GET['family_number']) ? trim($_GET['family_number']) : null;
$member_number = isset($_GET['member_number']) ? trim($_GET['member_number']) : null;

if (!$member_number) {
    die("❌ Member number not provided.");
}

if (!$family_number) {
    $stmt = $conn->prepare("SELECT family_number, name FROM members WHERE member_number = ?");
    $stmt->bind_param("s", $member_number);
    $stmt->execute();
    $stmt->bind_result($family_number, $member_name);
    if (!$stmt->fetch()) {
        die("❌ Member not found.");
    }
    $stmt->close();
} else {
    $stmt = $conn->prepare("SELECT name FROM members WHERE family_number = ? AND member_number = ?");
    $stmt->bind_param("ss", $family_number, $member_number);
    $stmt->execute();
    $stmt->bind_result($member_name);
    if (!$stmt->fetch()) {
        die("❌ Member not found in the specified family.");
    }
    $stmt->close();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $success = true;

    $birth_dates = $_POST['birth_date'] ?? [];
    $birth_weights = $_POST['birth_weight'] ?? [];
    $years_of_pregnancy = $_POST['year_of_pregnancy'] ?? [];
    $pregnancy_outcomes = $_POST['pregnancy_outcome'] ?? [];
    $delivery_methods = $_POST['delivery_method'] ?? [];
    $breastfeedings = $_POST['breastfeeding'] ?? [];
    $complimentary_feeds = $_POST['complimentary_feed'] ?? [];
    $growths = $_POST['growth'] ?? [];
    $special_disorders = $_POST['special_disorders'] ?? [];

    $bcgs = $_POST['bcg'] ?? [];
    $triples = $_POST['triple'] ?? [];
    $polios = $_POST['polio'] ?? [];
    $jes = $_POST['je'] ?? [];
    $measles = $_POST['measles'] ?? [];
    $dts = $_POST['dt'] ?? [];
    $others = $_POST['other'] ?? [];
    $hep_bs = $_POST['hep_b'] ?? [];
    $rubellas = $_POST['rubella'] ?? [];

    $num_children = max(count($birth_dates), count($bcgs));

    // Delete old records first
    $del1 = $conn->prepare("DELETE FROM infant_child_history WHERE family_number = ? AND member_number = ?");
    $del1->bind_param("ss", $family_number, $member_number);
    $del1->execute();
    $del1->close();

    $del2 = $conn->prepare("DELETE FROM immunization_history WHERE family_number = ? AND member_number = ?");
    $del2->bind_param("ss", $family_number, $member_number);
    $del2->execute();
    $del2->close();

    for ($i = 0; $i < $num_children; $i++) {
        $bd = $birth_dates[$i] ?? null;
        $bw = $birth_weights[$i] ?? null;
        $yop = $years_of_pregnancy[$i] ?? null;
        $po = $pregnancy_outcomes[$i] ?? null;
        $dm = $delivery_methods[$i] ?? null;
        $bf = $breastfeedings[$i] ?? null;
        $cf = $complimentary_feeds[$i] ?? null;
        $gr = $growths[$i] ?? null;
        $sd = $special_disorders[$i] ?? null;

        $child_order = $i + 1;

        if ($bd || $bw || $yop || $po || $dm || $bf || $cf || $gr || $sd) {
            $stmt = $conn->prepare("INSERT INTO infant_child_history 
                (family_number, member_number, child_order, birth_date, birth_weight, year_of_pregnancy, pregnancy_outcome, delivery_method, breastfeeding, complimentary_feed_start_date, growth, special_disorders) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssississssss",
                $family_number,
                $member_number,
                $child_order,
                $bd,
                $bw,
                $yop,
                $po,
                $dm,
                $bf,
                $cf,
                $gr,
                $sd
            );
            if (!$stmt->execute()) {
                $success = false;
                $message .= "Error inserting infant child history for child #$child_order: " . $stmt->error . "<br>";
            }
            $stmt->close();
        }

        $bcg = isset($bcgs[$i]) ? 1 : 0;
        $triple = isset($triples[$i]) ? 1 : 0;
        $polio = isset($polios[$i]) ? 1 : 0;
        $je = isset($jes[$i]) ? 1 : 0;
        $measles_v = isset($measles[$i]) ? 1 : 0;
        $dt = isset($dts[$i]) ? 1 : 0;
        $other = $others[$i] ?? null;
        $hep_b = isset($hep_bs[$i]) ? 1 : 0;
        $rubella = isset($rubellas[$i]) ? 1 : 0;

        if ($bcg || $triple || $polio || $je || $measles_v || $dt || $other || $hep_b || $rubella) {
            $stmt = $conn->prepare("INSERT INTO immunization_history
                (family_number, member_number, child_order, bcg, triple, polio, je, measles, dt, other, hep_b, rubella)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssiiiiiiiiss",
                $family_number,
                $member_number,
                $child_order,
                $bcg,
                $triple,
                $polio,
                $je,
                $measles_v,
                $dt,
                $other,
                $hep_b,
                $rubella
            );
            if (!$stmt->execute()) {
                $success = false;
                $message .= "Error inserting immunization history for child #$child_order: " . $stmt->error . "<br>";
            }
            $stmt->close();
        }
    }

    if ($success) {
        header("Location: person.php?family_number=" . urlencode($family_number) . "&member_number=" . urlencode($member_number));
        exit();
    }
}

function getOrdinal($n) {
    if (!in_array(($n % 100), [11, 12, 13])) {
        switch ($n % 10) {
            case 1: return "st";
            case 2: return "nd";
            case 3: return "rd";
        }
    }
    return "th";
}

$infant_data = [];
$stmt = $conn->prepare("SELECT child_order, birth_date, birth_weight, year_of_pregnancy, pregnancy_outcome, delivery_method, breastfeeding, complimentary_feed_start_date, growth, special_disorders FROM infant_child_history WHERE family_number = ? AND member_number = ? ORDER BY child_order ASC");
$stmt->bind_param("ss", $family_number, $member_number);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $infant_data[] = $row;
}
$stmt->close();

$immunization_data = [];
$stmt = $conn->prepare("SELECT child_order, bcg, triple, polio, je, measles, dt, other, hep_b, rubella FROM immunization_history WHERE family_number = ? AND member_number = ? ORDER BY child_order ASC");
$stmt->bind_param("ss", $family_number, $member_number);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $immunization_data[$row['child_order']] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Infant and Child History for <?=htmlspecialchars($member_name)?></title>
<style>
    body { font-family: 'Segoe UI', sans-serif; background: #f9f9f9; padding: 20px; }
    h2, h3 { text-align: center; color: #003366; margin-bottom: 25px; }
    table { border-collapse: collapse; width: 100%; margin-bottom: 10px; }
    th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
    th { background: #0077cc; color: white; }
    label { display: block; margin-bottom: 5px; font-weight: bold; }
    input[type="text"], input[type="date"], select, textarea { width: 100%; padding: 5px; box-sizing: border-box; }
    textarea { resize: vertical; }
    button, .add-row-btn {
        display: inline-block;
        margin: 10px 0;
        padding: 10px 15px;
        background: #0077cc;
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
    }
    button:hover, .add-row-btn:hover { background: #005fa3; }
    .message { color: red; font-weight: bold; margin-bottom: 15px; text-align: center; }
    .member-info {
        background: #dcefff;
        padding: 15px;
        border-radius: 6px;
        margin-bottom: 20px;
        font-size: 16px;
        color: #004080;
        max-width: 700px;
        margin-left: auto;
        margin-right: auto;
    }
</style>
<script>
function addInfantRow() {
    const infantTableBody = document.querySelector("#infantTable tbody");
    const newRowIndex = infantTableBody.rows.length;

    // Create new row with inputs
    const row = document.createElement("tr");

    // Child column with ordinal
    const tdChild = document.createElement("td");
    tdChild.textContent = (newRowIndex + 1) + getOrdinal(newRowIndex + 1) + " child";
    row.appendChild(tdChild);

    // Helper function for input creation
    function createInput(type, name, placeholder = "") {
        const td = document.createElement("td");
        let input;
        if (type === "select") {
            input = document.createElement("select");
            input.name = name;
            // Options to be added outside
        } else if (type === "textarea") {
            input = document.createElement("textarea");
            input.name = name;
            input.rows = 2;
            input.placeholder = placeholder;
        } else {
            input = document.createElement("input");
            input.type = type;
            input.name = name;
            if (placeholder) input.placeholder = placeholder;
        }
        td.appendChild(input);
        return td;
    }

    // Date of Birth
    row.appendChild(createInput("date", "birth_date[]"));

    // Birth Weight
    row.appendChild(createInput("text", "birth_weight[]", "kg"));

    // Year of Pregnancy Outcome
    row.appendChild(createInput("text", "year_of_pregnancy[]", "e.g. 2023"));

    // Pregnancy Outcome select
    const tdPo = document.createElement("td");
    const selPo = document.createElement("select");
    selPo.name = "pregnancy_outcome[]";
    ["", "Live Birth", "Stillbirth", "Miscarriage", "Other"].forEach(opt => {
        const o = document.createElement("option");
        o.value = opt;
        o.text = opt === "" ? "Select" : opt;
        selPo.appendChild(o);
    });
    tdPo.appendChild(selPo);
    row.appendChild(tdPo);

    // Delivery Method select
    const tdDm = document.createElement("td");
    const selDm = document.createElement("select");
    selDm.name = "delivery_method[]";
    ["", "NVD", "LSCS", "Death"].forEach(opt => {
        const o = document.createElement("option");
        o.value = opt;
        o.text = opt === "" ? "Select" : opt;
        selDm.appendChild(o);
    });
    tdDm.appendChild(selDm);
    row.appendChild(tdDm);

    // Breastfeeding select
    const tdBf = document.createElement("td");
    const selBf = document.createElement("select");
    selBf.name = "breastfeeding[]";
    ["", "regular", "irregular", "none"].forEach(opt => {
        const o = document.createElement("option");
        o.value = opt;
        o.text = opt === "" ? "Select" : opt.charAt(0).toUpperCase() + opt.slice(1);
        selBf.appendChild(o);
    });
    tdBf.appendChild(selBf);
    row.appendChild(tdBf);

    // Complimentary Feed start date
    row.appendChild(createInput("date", "complimentary_feed[]"));

    // Growth
    row.appendChild(createInput("text", "growth[]", "e.g. Normal"));

    // Special Disorders (textarea)
    row.appendChild(createInput("textarea", "special_disorders[]", "Describe disorders/treatments"));

    infantTableBody.appendChild(row);

    // Also add a corresponding immunization row
    addImmunizationRow();
}

function addImmunizationRow() {
    const immunizationTableBody = document.querySelector("#immunizationTable tbody");
    const newRowIndex = immunizationTableBody.rows.length;

    const row = document.createElement("tr");

    const tdChild = document.createElement("td");
    tdChild.textContent = (newRowIndex + 1) + getOrdinal(newRowIndex + 1) + " child";
    row.appendChild(tdChild);

    // Helper for checkbox input
    function createCheckbox(name) {
        const td = document.createElement("td");
        const input = document.createElement("input");
        input.type = "checkbox";
        input.name = name + "[" + newRowIndex + "]";
        input.value = "1";
        td.appendChild(input);
        return td;
    }

    // BCG, Triple, Polio, JE, Measles, DT, Other (text), Hep B, Rubella
    row.appendChild(createCheckbox("bcg"));
    row.appendChild(createCheckbox("triple"));
    row.appendChild(createCheckbox("polio"));
    row.appendChild(createCheckbox("je"));
    row.appendChild(createCheckbox("measles"));

    row.appendChild(createCheckbox("dt"));

    // Other - text input
    const tdOther = document.createElement("td");
    const inputOther = document.createElement("input");
    inputOther.type = "text";
    inputOther.name = "other[]";
    tdOther.appendChild(inputOther);
    row.appendChild(tdOther);

    row.appendChild(createCheckbox("hep_b"));
    row.appendChild(createCheckbox("rubella"));

    immunizationTableBody.appendChild(row);
}

// Returns ordinal suffix for number (1st, 2nd, 3rd, etc.)
function getOrdinal(n) {
    if (![11,12,13].includes(n % 100)) {
        switch (n % 10) {
            case 1: return "st";
            case 2: return "nd";
            case 3: return "rd";
        }
    }
    return "th";
}
</script>
</head>
<body>

<h2>Infant and Child History Taking</h2>

<div class="member-info">
    <strong>Family Number:</strong> <?=htmlspecialchars($family_number)?><br>
    <strong>Member Number:</strong> <?=htmlspecialchars($member_number)?><br>
    <strong>Name:</strong> <?=htmlspecialchars($member_name)?>
</div>

<?php if ($message): ?>
    <div class="message"><?= $message ?></div>
<?php endif; ?>

<form method="POST" action="">

<table id="infantTable">
    <thead>
        <tr>
            <th>Child</th>
            <th>Date of Birth</th>
            <th>Birth Weight (kg)</th>
            <th>Year of Pregnancy Outcome</th>
            <th>Pregnancy Outcome</th>
            <th>Delivery Method</th>
            <th>Breastfeeding</th>
            <th>Initiation of Complimentary Feedings</th>
            <th>Growth</th>
            <th>Special Disorders and Treatments</th>
        </tr>
    </thead>
    <tbody>
        <?php
        if (count($infant_data) > 0) {
            foreach ($infant_data as $child) {
                $child_num = (int)$child['child_order'];
                ?>
                <tr>
                    <td><?= $child_num . getOrdinal($child_num) ?> child</td>
                    <td><input type="date" name="birth_date[]" value="<?= htmlspecialchars($child['birth_date']) ?>"></td>
                    <td><input type="text" name="birth_weight[]" value="<?= htmlspecialchars($child['birth_weight']) ?>" placeholder="kg"></td>
                    <td><input type="text" name="year_of_pregnancy[]" value="<?= htmlspecialchars($child['year_of_pregnancy']) ?>" placeholder="e.g. 2023"></td>
                    <td>
                        <select name="pregnancy_outcome[]">
                            <option value="">Select</option>
                            <?php
                            $options = ["Live Birth", "Stillbirth", "Miscarriage", "Other"];
                            foreach ($options as $opt) {
                                $selected = ($child['pregnancy_outcome'] === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                            ?>
                        </select>
                    </td>
                    <td>
                        <select name="delivery_method[]">
                            <option value="">Select</option>
                            <?php
                            $delivery_opts = ["NVD", "LSCS", "Death"];
                            foreach ($delivery_opts as $opt) {
                                $selected = ($child['delivery_method'] === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>$opt</option>";
                            }
                            ?>
                        </select>
                    </td>
                    <td>
                        <select name="breastfeeding[]">
                            <option value="">Select</option>
                            <?php
                            $bf_opts = ["regular", "irregular", "none"];
                            foreach ($bf_opts as $opt) {
                                $selected = ($child['breastfeeding'] === $opt) ? 'selected' : '';
                                echo "<option value=\"$opt\" $selected>" . ucfirst($opt) . "</option>";
                            }
                            ?>
                        </select>
                    </td>
                    <td><input type="date" name="complimentary_feed[]" value="<?= htmlspecialchars($child['complimentary_feed_start_date']) ?>"></td>
                    <td><input type="text" name="growth[]" value="<?= htmlspecialchars($child['growth']) ?>" placeholder="e.g. Normal"></td>
                    <td><textarea name="special_disorders[]" rows="2" placeholder="Describe disorders/treatments"><?= htmlspecialchars($child['special_disorders']) ?></textarea></td>
                </tr>
                <?php
            }
        } else {
            ?>
            <tr>
                <td>1st child</td>
                <td><input type="date" name="birth_date[]"></td>
                <td><input type="text" name="birth_weight[]" placeholder="kg"></td>
                <td><input type="text" name="year_of_pregnancy[]" placeholder="e.g. 2023"></td>
                <td>
                    <select name="pregnancy_outcome[]">
                        <option value="">Select</option>
                        <option value="Live Birth">Live Birth</option>
                        <option value="Stillbirth">Stillbirth</option>
                        <option value="Miscarriage">Miscarriage</option>
                        <option value="Other">Other</option>
                    </select>
                </td>
                <td>
                    <select name="delivery_method[]">
                        <option value="">Select</option>
                        <option value="NVD">NVD</option>
                        <option value="LSCS">LSCS</option>
                        <option value="Death">Death</option>
                    </select>
                </td>
                <td>
                    <select name="breastfeeding[]">
                        <option value="">Select</option>
                        <option value="regular">Regular</option>
                        <option value="irregular">Irregular</option>
                        <option value="none">None</option>
                    </select>
                </td>
                <td><input type="date" name="complimentary_feed[]"></td>
                <td><input type="text" name="growth[]" placeholder="e.g. Normal"></td>
                <td><textarea name="special_disorders[]" rows="2" placeholder="Describe disorders/treatments"></textarea></td>
            </tr>
            <?php
        }
        ?>
    </tbody>
</table>
<button type="button" class="add-row-btn" onclick="addInfantRow()">Add More Child</button>

<h3>Immunization Related Details</h3>
<table id="immunizationTable">
    <thead>
        <tr>
            <th>Child</th>
            <th>BCG (2m)</th>
            <th>Triple (4m)</th>
            <th>Polio (6m)</th>
            <th>JE (2yr)</th>
            <th>Measles (4yr)</th>
            <th>DT (6yr)</th>
            <th>Other</th>
            <th>Hep. B</th>
            <th>Rubella</th>
        </tr>
    </thead>
    <tbody>
        <?php
        if (count($infant_data) > 0) {
            foreach ($infant_data as $index => $child) {
                $child_num = (int)$child['child_order'];
                $imm = $immunization_data[$child_num] ?? [];
                ?>
                <tr>
                    <td><?= $child_num . getOrdinal($child_num) ?> child</td>
                    <td><input type="checkbox" name="bcg[<?= $index ?>]" value="1" <?= (!empty($imm['bcg']) && $imm['bcg'] == 1) ? 'checked' : '' ?>></td>
                    <td><input type="checkbox" name="triple[<?= $index ?>]" value="1" <?= (!empty($imm['triple']) && $imm['triple'] == 1) ? 'checked' : '' ?>></td>
                    <td><input type="checkbox" name="polio[<?= $index ?>]" value="1" <?= (!empty($imm['polio']) && $imm['polio'] == 1) ? 'checked' : '' ?>></td>
                    <td><input type="checkbox" name="je[<?= $index ?>]" value="1" <?= (!empty($imm['je']) && $imm['je'] == 1) ? 'checked' : '' ?>></td>
                    <td><input type="checkbox" name="measles[<?= $index ?>]" value="1" <?= (!empty($imm['measles']) && $imm['measles'] == 1) ? 'checked' : '' ?>></td>
                    <td><input type="checkbox" name="dt[<?= $index ?>]" value="1" <?= (!empty($imm['dt']) && $imm['dt'] == 1) ? 'checked' : '' ?>></td>
                    <td><input type="text" name="other[]" value="<?= htmlspecialchars($imm['other'] ?? '') ?>"></td>
                    <td><input type="checkbox" name="hep_b[<?= $index ?>]" value="1" <?= (!empty($imm['hep_b']) && $imm['hep_b'] == 1) ? 'checked' : '' ?>></td>
                    <td><input type="checkbox" name="rubella[<?= $index ?>]" value="1" <?= (!empty($imm['rubella']) && $imm['rubella'] == 1) ? 'checked' : '' ?>></td>
                </tr>
                <?php
            }
        } else {
            ?>
            <tr>
                <td>1st child</td>
                <td><input type="checkbox" name="bcg[0]" value="1"></td>
                <td><input type="checkbox" name="triple[0]" value="1"></td>
                <td><input type="checkbox" name="polio[0]" value="1"></td>
                <td><input type="checkbox" name="je[0]" value="1"></td>
                <td><input type="checkbox" name="measles[0]" value="1"></td>
                <td><input type="checkbox" name="dt[0]" value="1"></td>
                <td><input type="text" name="other[]" ></td>
                <td><input type="checkbox" name="hep_b[0]" value="1"></td>
                <td><input type="checkbox" name="rubella[0]" value="1"></td>
            </tr>
            <?php
        }
        ?>
    </tbody>
</table>
<button type="button" class="add-row-btn" onclick="addImmunizationRow()">Add More Child</button>

<br><br>
<button type="submit">Save</button>
</form>

</body>
</html>
