<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config.php';
checkLogin();

// Check if user is admin
if ($_SESSION['role'] != 'administratorius') {
    header("Location: index.php");
    exit();
}

$conn = getDBConnection();
$error = '';
$success = '';

// Add new service
if (isset($_POST['prideti'])) {
    $pavadinimas = mysqli_real_escape_string($conn, cleanInput($_POST['pavadinimas']));
    $aprasymas = mysqli_real_escape_string($conn, cleanInput($_POST['aprasymas']));
    
    if (empty($pavadinimas)) {
        $error = "Pavadinimas yra privalomas";
    } else {
        $sql = "INSERT INTO paslaugu_grupe (pavadinimas, aprasymas)
                VALUES ('$pavadinimas', '$aprasymas')";
        
        if (mysqli_query($conn, $sql)) {
            $success = "Paslauga sėkmingai pridėta";
        } else {
            $error = "Klaida pridedant paslaugą: " . mysqli_error($conn);
        }
    }
}

// Update service
if (isset($_POST['redaguoti'])) {
    $id = intval($_POST['id']);
    $pavadinimas = mysqli_real_escape_string($conn, cleanInput($_POST['pavadinimas']));
    $aprasymas = mysqli_real_escape_string($conn, cleanInput($_POST['aprasymas']));
    
    $sql = "UPDATE paslaugu_grupe SET 
            pavadinimas = '$pavadinimas',
            aprasymas = '$aprasymas'
            WHERE id = $id";
    
    if (mysqli_query($conn, $sql)) {
        $success = "Paslauga sėkmingai atnaujinta";
    } else {
        $error = "Klaida atnaujinant paslaugą";
    }
}

// Delete service
if (isset($_GET['istrinti'])) {
    $id = intval($_GET['istrinti']);
    
    // Check if service is used
    $check_sql = "SELECT COUNT(*) as count FROM advokato_paslauga WHERE paslaugu_grupes_id = $id";
    $check_result = mysqli_query($conn, $check_sql);
    $check = mysqli_fetch_assoc($check_result);
    
    if ($check['count'] > 0) {
        $error = "Negalima ištrinti paslaugos, nes ja naudojasi advokatai";
    } else {
        $sql = "DELETE FROM paslaugu_grupe WHERE id = $id";
        if (mysqli_query($conn, $sql)) {
            $success = "Paslauga sėkmingai ištrinta";
        } else {
            $error = "Klaida trinant paslaugą";
        }
    }
}

// Get service for editing
$edit_service = null;
if (isset($_GET['redaguoti'])) {
    $edit_id = intval($_GET['redaguoti']);
    $edit_sql = "SELECT * FROM paslaugu_grupe WHERE id = $edit_id";
    $edit_result = mysqli_query($conn, $edit_sql);
    $edit_service = mysqli_fetch_assoc($edit_result);
}
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paslaugų valdymas</title>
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
    <h2>📝 Paslaugų grupių valdymas</h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-5">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h3 class="panel-title">
                        <?php echo $edit_service ? 'Redaguoti paslaugą' : 'Pridėti naują paslaugą'; ?>
                    </h3>
                </div>
                <div class="panel-body">
                    <form method="POST">
                        <?php if ($edit_service): ?>
                            <input type="hidden" name="id" value="<?php echo $edit_service['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="pavadinimas">Pavadinimas: *</label>
                            <input type="text" class="form-control" name="pavadinimas" 
                                   value="<?php echo $edit_service ? htmlspecialchars($edit_service['pavadinimas']) : ''; ?>" 
                                   placeholder="pvz: Civilinė teisė" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="aprasymas">Aprašymas:</label>
                            <textarea class="form-control" name="aprasymas" rows="4" 
                                      placeholder="Trumpas paslaugos aprašymas..."><?php echo $edit_service ? htmlspecialchars($edit_service['aprasymas']) : ''; ?></textarea>
                        </div>
                        
                        <?php if ($edit_service): ?>
                            <button type="submit" name="redaguoti" class="btn btn-primary">Atnaujinti</button>
                            <a href="admin_paslaugos.php" class="btn btn-default">Atšaukti</a>
                        <?php else: ?>
                            <button type="submit" name="prideti" class="btn btn-success">Pridėti</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h3 class="panel-title">Statistika</h3>
                </div>
                <div class="panel-body">
                    <?php
                    $stats_sql = "SELECT 
                                    (SELECT COUNT(*) FROM paslaugu_grupe) as paslaugu,
                                    (SELECT COUNT(DISTINCT advokato_id) FROM advokato_paslauga) as advokatu,
                                    (SELECT COUNT(*) FROM registracija) as registraciju";
                    $stats = mysqli_fetch_assoc(mysqli_query($conn, $stats_sql));
                    ?>
                    <dl class="dl-horizontal">
                        <dt>Paslaugų grupių:</dt>
                        <dd><span class="badge"><?php echo $stats['paslaugu']; ?></span></dd>
                        
                        <dt>Advokatų su paslaugomis:</dt>
                        <dd><span class="badge"><?php echo $stats['advokatu']; ?></span></dd>
                        
                        <dt>Viso registracijų:</dt>
                        <dd><span class="badge"><?php echo $stats['registraciju']; ?></span></dd>
                    </dl>
                </div>
            </div>
        </div>
        
        <div class="col-md-7">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">Visos paslaugų grupės</h3>
                </div>
                <div class="panel-body">
                    <?php
                    $sql = "SELECT p.*, 
                                   (SELECT COUNT(*) FROM advokato_paslauga WHERE paslaugu_grupes_id = p.id) as advokatu,
                                   (SELECT COUNT(*) FROM registracija WHERE paslaugu_grupes_id = p.id) as registraciju
                            FROM paslaugu_grupe p
                            ORDER BY p.pavadinimas";
                    $result = mysqli_query($conn, $sql);
                    
                    if (mysqli_num_rows($result) > 0):
                    ?>
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Pavadinimas</th>
                                    <th>Aprašymas</th>
                                    <th>Advokatų</th>
                                    <th>Registracijų</th>
                                    <th>Veiksmai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($row['pavadinimas']); ?></strong></td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($row['aprasymas']); ?>
                                            </small>
                                        </td>
                                        <td><span class="badge"><?php echo $row['advokatu']; ?></span></td>
                                        <td><span class="badge"><?php echo $row['registraciju']; ?></span></td>
                                        <td>
                                            <a href="?redaguoti=<?php echo $row['id']; ?>" 
                                               class="btn btn-xs btn-primary">
                                                Redaguoti
                                            </a>
                                            <?php if ($row['advokatu'] == 0): ?>
                                                <a href="?istrinti=<?php echo $row['id']; ?>" 
                                                   class="btn btn-xs btn-danger"
                                                   onclick="return confirm('Ar tikrai norite ištrinti šią paslaugą?')">
                                                    Ištrinti
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="alert alert-info">Paslaugų dar nėra. Pridėkite naują paslaugą.</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="alert alert-warning">
                <strong>Pastaba:</strong> Paslaugų grupes naudoja advokatai nurodyti, kokias paslaugas teikia. 
                Negalite ištrinti paslaugos, kurią naudoja bent vienas advokatas.
            </div>
        </div>
    </div>
    
    <a href="index.php" class="btn btn-default">← Grįžti</a>
</div>

<?php mysqli_close($conn); ?>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>