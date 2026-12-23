<?php
require_once __DIR__ . "/../includes/functions.php";
require_admin();

$pageTitle = "Manage airports";
$basePrefix = "../";
$error = "";
$form = ["id" => 0, "code" => "", "name" => "", "city" => "", "country" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $action = $_POST["action"] ?? "save";
    $id = (int)($_POST["airport_id"] ?? 0);

    if ($action === "delete" && $id > 0) {
        $usage = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM flights WHERE departure_airport_id = ? OR arrival_airport_id = ?");
        mysqli_stmt_bind_param($usage, "ii", $id, $id);
        mysqli_stmt_execute($usage);
        $usageRow = stmt_row($usage);
        mysqli_stmt_close($usage);
        if ((int)($usageRow["total"] ?? 0) > 0) {
            $error = "This airport is used by a flight route and cannot be deleted.";
        } else {
            $delete = mysqli_prepare($conn, "DELETE FROM airports WHERE id = ?");
            mysqli_stmt_bind_param($delete, "i", $id);
            mysqli_stmt_execute($delete);
            mysqli_stmt_close($delete);
            set_flash("Airport deleted.");
            redirect("airports.php");
        }
    } elseif ($action === "save") {
        $form = [
            "id" => $id,
            "code" => strtoupper(trim($_POST["code"] ?? "")),
            "name" => trim($_POST["name"] ?? ""),
            "city" => trim($_POST["city"] ?? ""),
            "country" => trim($_POST["country"] ?? "")
        ];
        if (!preg_match("/^[A-Z]{3}$/", $form["code"]) || $form["name"] === "" || $form["city"] === "" || $form["country"] === "") {
            $error = "Enter a valid 3-letter airport code and complete details.";
        } else {
            if ($id > 0) {
                $save = mysqli_prepare($conn, "UPDATE airports SET code = ?, name = ?, city = ?, country = ? WHERE id = ?");
                mysqli_stmt_bind_param($save, "ssssi", $form["code"], $form["name"], $form["city"], $form["country"], $id);
            } else {
                $save = mysqli_prepare($conn, "INSERT INTO airports (code, name, city, country) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($save, "ssss", $form["code"], $form["name"], $form["city"], $form["country"]);
            }
            if (mysqli_stmt_execute($save)) {
                mysqli_stmt_close($save);
                set_flash($id > 0 ? "Airport updated." : "Airport added.");
                redirect("airports.php");
            }
            $error = "Could not save the airport. The 3-letter code may already exist.";
            mysqli_stmt_close($save);
        }
    }
} elseif (isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];
    $stmt = mysqli_prepare($conn, "SELECT id, code, name, city, country FROM airports WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $existing = stmt_row($stmt);
    mysqli_stmt_close($stmt);
    if ($existing) $form = $existing;
    else $error = "The selected airport could not be found.";
}

$results = mysqli_query($conn, "SELECT * FROM airports ORDER BY country, city");
include __DIR__ . "/../includes/header.php";
?>
<section class="page-banner"><div class="container"><h1>Airports</h1><p>Add, update or remove airport records used by flight routes.</p></div></section>
<section class="page-content"><div class="container admin-layout">
    <aside class="admin-menu"><a href="dashboard.php">Dashboard</a><a href="flights.php">Flights</a><a href="airports.php">Airports</a><a href="airlines.php">Airlines</a><a href="bookings.php">Bookings</a></aside>
    <div class="admin-two-column">
        <div class="panel"><h2><?= (int)$form["id"] > 0 ? "Edit airport" : "Add airport" ?></h2>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="airports.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="airport_id" value="<?= (int)$form["id"] ?>">
                <div class="field"><label for="airport_code">Airport code (IATA)</label><input id="airport_code" name="code" maxlength="3" value="<?= e($form["code"]) ?>" placeholder="CAI" required></div>
                <div class="field"><label for="airport_name">Airport name</label><input id="airport_name" name="name" value="<?= e($form["name"]) ?>" required></div>
                <div class="field"><label for="airport_city">City</label><input id="airport_city" name="city" value="<?= e($form["city"]) ?>" required></div>
                <div class="field"><label for="airport_country">Country</label><input id="airport_country" name="country" value="<?= e($form["country"]) ?>" required></div>
                <div class="actions"><button class="btn" type="submit"><?= (int)$form["id"] > 0 ? "Save changes" : "Add airport" ?></button><?php if ((int)$form["id"] > 0): ?><a class="btn btn-secondary" href="airports.php">Cancel edit</a><?php endif; ?></div>
            </form>
        </div>
        <div class="table-wrap"><table><thead><tr><th>Code</th><th>Airport</th><th>City</th><th>Country</th><th>Actions</th></tr></thead><tbody>
        <?php while ($airport = mysqli_fetch_assoc($results)): ?><tr><td><strong><?= e($airport["code"]) ?></strong></td><td><?= e($airport["name"]) ?></td><td><?= e($airport["city"]) ?></td><td><?= e($airport["country"]) ?></td><td><div class="actions"><a class="btn btn-secondary" href="airports.php?edit=<?= (int)$airport["id"] ?>">Edit</a><form method="post" action="airports.php" class="inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="airport_id" value="<?= (int)$airport["id"] ?>"><button class="btn btn-danger" type="submit">Delete</button></form></div></td></tr><?php endwhile; ?>
        </tbody></table></div>
    </div>
</div></section>
<?php include __DIR__ . "/../includes/footer.php"; ?>
