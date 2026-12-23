<?php
require_once __DIR__ . "/../includes/functions.php";
require_admin();

$pageTitle = "Manage airlines";
$basePrefix = "../";
$error = "";
$form = ["id" => 0, "code" => "", "name" => "", "country" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $action = $_POST["action"] ?? "save";
    $id = (int)($_POST["airline_id"] ?? 0);

    if ($action === "delete" && $id > 0) {
        $usage = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM flights WHERE airline_id = ?");
        mysqli_stmt_bind_param($usage, "i", $id);
        mysqli_stmt_execute($usage);
        $usageRow = stmt_row($usage);
        mysqli_stmt_close($usage);
        if ((int)($usageRow["total"] ?? 0) > 0) {
            $error = "This airline is assigned to one or more flights and cannot be deleted.";
        } else {
            $delete = mysqli_prepare($conn, "DELETE FROM airlines WHERE id = ?");
            mysqli_stmt_bind_param($delete, "i", $id);
            mysqli_stmt_execute($delete);
            mysqli_stmt_close($delete);
            set_flash("Airline deleted.");
            redirect("airlines.php");
        }
    } elseif ($action === "save") {
        $form = [
            "id" => $id,
            "code" => strtoupper(trim($_POST["code"] ?? "")),
            "name" => trim($_POST["name"] ?? ""),
            "country" => trim($_POST["country"] ?? "")
        ];
        if (!preg_match("/^[A-Z0-9]{2,3}$/", $form["code"]) || $form["name"] === "" || $form["country"] === "") {
            $error = "Enter a valid airline code, name and country.";
        } else {
            if ($id > 0) {
                $save = mysqli_prepare($conn, "UPDATE airlines SET code = ?, name = ?, country = ? WHERE id = ?");
                mysqli_stmt_bind_param($save, "sssi", $form["code"], $form["name"], $form["country"], $id);
            } else {
                $save = mysqli_prepare($conn, "INSERT INTO airlines (code, name, country) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($save, "sss", $form["code"], $form["name"], $form["country"]);
            }
            if (mysqli_stmt_execute($save)) {
                mysqli_stmt_close($save);
                set_flash($id > 0 ? "Airline updated." : "Airline added.");
                redirect("airlines.php");
            }
            $error = "Could not save the airline. The code may already exist.";
            mysqli_stmt_close($save);
        }
    }
} elseif (isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];
    $stmt = mysqli_prepare($conn, "SELECT id, code, name, country FROM airlines WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $existing = stmt_row($stmt);
    mysqli_stmt_close($stmt);
    if ($existing) $form = $existing;
    else $error = "The selected airline could not be found.";
}

$results = mysqli_query($conn, "SELECT * FROM airlines ORDER BY name");
include __DIR__ . "/../includes/header.php";
?>
<section class="page-banner"><div class="container"><h1>Airlines</h1><p>Add, update or remove airline records used by flight schedules.</p></div></section>
<section class="page-content"><div class="container admin-layout">
    <aside class="admin-menu"><a href="dashboard.php">Dashboard</a><a href="flights.php">Flights</a><a href="airports.php">Airports</a><a href="airlines.php">Airlines</a><a href="bookings.php">Bookings</a></aside>
    <div class="admin-two-column">
        <div class="panel"><h2><?= (int)$form["id"] > 0 ? "Edit airline" : "Add airline" ?></h2>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="airlines.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="airline_id" value="<?= (int)$form["id"] ?>">
                <div class="field"><label for="airline_code">Airline code</label><input id="airline_code" name="code" maxlength="3" value="<?= e($form["code"]) ?>" placeholder="MS" required></div>
                <div class="field"><label for="airline_name">Airline name</label><input id="airline_name" name="name" value="<?= e($form["name"]) ?>" required></div>
                <div class="field"><label for="airline_country">Country</label><input id="airline_country" name="country" value="<?= e($form["country"]) ?>" required></div>
                <div class="actions"><button class="btn" type="submit"><?= (int)$form["id"] > 0 ? "Save changes" : "Add airline" ?></button><?php if ((int)$form["id"] > 0): ?><a class="btn btn-secondary" href="airlines.php">Cancel edit</a><?php endif; ?></div>
            </form>
        </div>
        <div class="table-wrap"><table><thead><tr><th>Code</th><th>Airline</th><th>Country</th><th>Actions</th></tr></thead><tbody>
        <?php while ($airline = mysqli_fetch_assoc($results)): ?><tr><td><strong><?= e($airline["code"]) ?></strong></td><td><?= e($airline["name"]) ?></td><td><?= e($airline["country"]) ?></td><td><div class="actions"><a class="btn btn-secondary" href="airlines.php?edit=<?= (int)$airline["id"] ?>">Edit</a><form method="post" action="airlines.php" class="inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="airline_id" value="<?= (int)$airline["id"] ?>"><button class="btn btn-danger" type="submit">Delete</button></form></div></td></tr><?php endwhile; ?>
        </tbody></table></div>
    </div>
</div></section>
<?php include __DIR__ . "/../includes/footer.php"; ?>
