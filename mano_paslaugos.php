<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config.php';
checkLogin();

// Patikrinti ar vartotojas yra advokatas
if ($_SESSION['role'] != 'advokatas' && $_SESSION['role'] != 'administratorius') {
    header("Location: index.php");
    exit();
}

$conn = getDBConnection();
$advokato_id = $_SESSION['advokato_id'];

// CRITICAL FIX: Check if admin has advokato_id
if (empty($advokato_id)) {
    ?>
    <!DOCTYPE html>
    <html lang="lt">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Klaida</title>
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    </head>
    <body>
    <div class="container" style="margin-top: 50px;">
        <div class="alert alert-warning">
            <h4>⚠️ Prieiga negalima</h4>
            <p>Ši funkcija prieinama tik advokatams. Administratorius negali naudoti šios funkcijos, nebent būtų sukurtas advokato profilis.</p>
            <p><a href="index.php" class="btn btn-primary">← Grįžti į pagrindinį</a></p>
        </div>
    </div>
    </body>
    </html>
    <?php
    exit();
}

$error = '';
$success = '';

// Pridėti paslaugą
if (isset($_POST['prideti'])) {
    $paslauga_id = intval($_POST['paslauga_id']);
    
    // Patikrinti ar jau egzistuoja
    $check_sql = "SELECT id FROM advokato_paslauga 
                  WHERE advokato_id = $advokato_id AND paslaugu_grupes_id = $paslauga_id";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (mysqli_num_rows($check_result) > 0) {
        $error = "Ši paslauga jau pridėta";
    } else {
        $sql = "INSERT INTO advokato_paslauga (advokato_id, paslaugu_grupes_id) 
                VALUES ($advokato_id, $paslauga_id)";
        if (mysqli_query($conn, $sql)) {
            $success = "Paslauga sėkmingai pridėta";
        } else {
            $error = "Klaida pridedant paslaugą";
        }
    }
}

// Pašalinti paslaugą
if (isset($_GET['pasalinti'])) {
    $id = intval($_GET['pasalinti']);
    
    $sql = "DELETE FROM advokato_paslauga 
            WHERE id = $id AND advokato_id = $advokato_id";
    if (mysqli_query($conn, $sql)) {
        $success = "Paslauga sėkmingai pašalinta";
    } else {
        $error = "Klaida šalinant paslaugą";
    }
}
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mano paslaugos</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
</head>
<body>

<nav class="navbar navbar-inverse">
    <div class="container-fluid">
        <div class="navbar-header">
            <a class="navbar-brand" href="index.php">⚖️ Advokatų Kontorų Tinklas</a>
        </div>
        <ul class="nav navbar-nav navbar-right">
            <li><a href="index.php">Pagrindinis</a></li>
            <li><a href="logout.php">Atsijungti</a></li>
        </ul>
    </div>
</nav>

<div class="container">
    <h2>⚖️ Mano teikiamos paslaugos</h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">Pridėti naują paslaugą</h3>
                </div>
                <div class="panel-body">
                    <form method="POST">
                        <div class="form-group">
                            <label for="paslauga_id">Pasirinkite paslaugą:</label>
                            <select name="paslauga_id" id="paslauga_id" class="form-control" required>
                                <option value="">-- Pasirinkite --</option>
                                <?php
                                // Gauti paslaugas, kurių dar neteikia
                                $available_sql = "SELECT pg.id, pg.pavadinimas, pg.aprasymas
                                                  FROM paslaugu_grupe pg
                                                  WHERE pg.id NOT IN (
                                                      SELECT paslaugu_grupes_id 
                                                      FROM advokato_paslauga 
                                                      WHERE advokato_id = $advokato_id
                                                  )
                                                  ORDER BY pg.pavadinimas";
                                $available_result = mysqli_query($conn, $available_sql);
                                
                                while ($paslauga = mysqli_fetch_assoc($available_result)):
                                ?>
                                    <option value="<?php echo $paslauga['id']; ?>">
                                        <?php echo htmlspecialchars($paslauga['pavadinimas']); ?> - 
                                        <?php echo htmlspecialchars($paslauga['aprasymas']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <button type="submit" name="prideti" class="btn btn-primary">Pridėti</button>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="panel panel-success">
                <div class="panel-heading">
                    <h3 class="panel-title">Teikiamos paslaugos</h3>
                </div>
                <div class="panel-body">
                    <?php
                    $my_sql = "SELECT ap.id, pg.pavadinimas, pg.aprasymas,
                                      (SELECT COUNT(*) FROM registracija 
                                       WHERE advokato_id = $advokato_id 
                                       AND paslaugu_grupes_id = pg.id) as registraciju
                               FROM advokato_paslauga ap
                               JOIN paslaugu_grupe pg ON ap.paslaugu_grupes_id = pg.id
                               WHERE ap.advokato_id = $advokato_id
                               ORDER BY pg.pavadinimas";
                    $my_result = mysqli_query($conn, $my_sql);
                    
                    if (mysqli_num_rows($my_result) > 0):
                    ?>
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Paslauga</th>
                                    <th>Registracijų</th>
                                    <th>Veiksmai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = mysqli_fetch_assoc($my_result)): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['pavadinimas']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($row['aprasymas']); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge"><?php echo $row['registraciju']; ?></span>
                                        </td>
                                        <td>
                                            <a href="?pasalinti=<?php echo $row['id']; ?>" 
                                               class="btn btn-xs btn-danger"
                                               onclick="return confirm('Ar tikrai norite pašalinti šią paslaugą?')">
                                                Pašalinti
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="alert alert-info">
                            Jūs dar nenurodėte jokių paslaugų. Pridėkite paslaugas, kurias teikiate.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="alert alert-warning">
        <strong>Pastaba:</strong> Klientai galės registruotis konsultacijoms tik pagal jūsų nurodytas paslaugas. 
        Įsitikinkite, kad pasirinkote visas paslaugas, kurias teikiate.
    </div>
    
    <a href="index.php" class="btn btn-default">← Grįžti</a>
</div>

<?php mysqli_close($conn); ?>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>