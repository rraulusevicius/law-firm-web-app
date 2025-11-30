<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config.php';
checkLogin();

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Nuskaityti vartotojo duomenis
$sql = "SELECT * FROM vartotojas WHERE id = $user_id";
$result = mysqli_query($conn, $sql);
$user = mysqli_fetch_assoc($result);

// Jei advokatas, gauti papildomą info
$lawyer_info = null;
if ($_SESSION['role'] == 'advokatas') {
    $sql_lawyer = "SELECT a.*, k.pavadinimas as kontora 
                   FROM advokatas a
                   JOIN adv_kontora k ON a.kontoros_id = k.id
                   WHERE a.vartotojo_id = $user_id";
    $result_lawyer = mysqli_query($conn, $sql_lawyer);
    $lawyer_info = mysqli_fetch_assoc($result_lawyer);
}

// Atnaujinti profilį
if (isset($_POST['atnaujinti'])) {
    $vardas = mysqli_real_escape_string($conn, cleanInput($_POST['vardas']));
    $pavarde = mysqli_real_escape_string($conn, cleanInput($_POST['pavarde']));
    $telefonas = mysqli_real_escape_string($conn, cleanInput($_POST['telefonas']));
    
    $update_sql = "UPDATE vartotojas SET vardas = '$vardas', pavarde = '$pavarde', telefonas = '$telefonas' 
                   WHERE id = $user_id";
    
    if (mysqli_query($conn, $update_sql)) {
        $_SESSION['vardas'] = $vardas;
        $_SESSION['pavarde'] = $pavarde;
        $success = "Profilis sėkmingai atnaujintas";
        
        // Atnaujinti vartotojo duomenis
        $sql = "SELECT * FROM vartotojas WHERE id = $user_id";
        $result = mysqli_query($conn, $sql);
        $user = mysqli_fetch_assoc($result);
    } else {
        $error = "Klaida atnaujinant profilį";
    }
}

// Keisti slaptažodį
if (isset($_POST['keisti_slaptazodi'])) {
    $senasis = $_POST['senasis_slaptazodis'];
    $naujasis = $_POST['naujasis_slaptazodis'];
    $patvirtinimas = $_POST['patvirtinimas'];
    
    if (verifyPassword($senasis, $user['slaptazodis'])) {
        if ($naujasis === $patvirtinimas && strlen($naujasis) >= 6) {
            $hashed = hashPassword($naujasis);
            $update_sql = "UPDATE vartotojas SET slaptazodis = '$hashed' WHERE id = $user_id";
            
            if (mysqli_query($conn, $update_sql)) {
                $success = "Slaptažodis sėkmingai pakeistas";
            } else {
                $error = "Klaida keičiant slaptažodį";
            }
        } else {
            $error = "Nauji slaptažodžiai nesutampa arba per trumpi (min. 6 simboliai)";
        }
    } else {
        $error = "Neteisingas senasis slaptažodis";
    }
}
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profilis</title>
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
    <h2>👤 Mano profilis</h2>
    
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
                    <h3 class="panel-title">Asmeninė informacija</h3>
                </div>
                <div class="panel-body">
                    <form method="POST">
                        <div class="form-group">
                            <label for="vardas">Vardas:</label>
                            <input type="text" class="form-control" id="vardas" name="vardas" 
                                   value="<?php echo htmlspecialchars($user['vardas']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="pavarde">Pavardė:</label>
                            <input type="text" class="form-control" id="pavarde" name="pavarde" 
                                   value="<?php echo htmlspecialchars($user['pavarde']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="el_pastas">El. paštas:</label>
                            <input type="email" class="form-control" id="el_pastas" 
                                   value="<?php echo htmlspecialchars($user['el_pastas']); ?>" disabled>
                            <small class="text-muted">El. pašto keisti negalima</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="telefonas">Telefonas:</label>
                            <input type="tel" class="form-control" id="telefonas" name="telefonas" 
                                   value="<?php echo htmlspecialchars($user['telefonas']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Rolė:</label>
                            <p class="form-control-static">
                                <span class="label label-info"><?php echo strtoupper($user['role']); ?></span>
                            </p>
                        </div>
                        
                        <div class="form-group">
                            <label>Registracijos data:</label>
                            <p class="form-control-static">
                                <?php echo date('Y-m-d H:i', strtotime($user['registracijos_data'])); ?>
                            </p>
                        </div>
                        
                        <button type="submit" name="atnaujinti" class="btn btn-primary">Atnaujinti</button>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <?php if ($lawyer_info): ?>
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h3 class="panel-title">Advokato informacija</h3>
                </div>
                <div class="panel-body">
                    <dl class="dl-horizontal">
                        <dt>Kontora:</dt>
                        <dd><?php echo htmlspecialchars($lawyer_info['kontora']); ?></dd>
                        
                        <dt>Specializacija:</dt>
                        <dd><?php echo htmlspecialchars($lawyer_info['specialybe']); ?></dd>
                        
                        <dt>Darbo stažas:</dt>
                        <dd><?php echo $lawyer_info['darbo_stazas']; ?> metų</dd>
                        
                        <dt>Aptarnautų klientų:</dt>
                        <dd><span class="badge"><?php echo $lawyer_info['klientu_skaicius']; ?></span></dd>
                    </dl>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="panel panel-warning">
                <div class="panel-heading">
                    <h3 class="panel-title">Slaptažodžio keitimas</h3>
                </div>
                <div class="panel-body">
                    <form method="POST">
                        <div class="form-group">
                            <label for="senasis_slaptazodis">Senasis slaptažodis:</label>
                            <input type="password" class="form-control" id="senasis_slaptazodis" 
                                   name="senasis_slaptazodis" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="naujasis_slaptazodis">Naujasis slaptažodis:</label>
                            <input type="password" class="form-control" id="naujasis_slaptazodis" 
                                   name="naujasis_slaptazodis" required>
                            <small class="text-muted">Mažiausiai 6 simboliai</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="patvirtinimas">Pakartokite naująjį:</label>
                            <input type="password" class="form-control" id="patvirtinimas" 
                                   name="patvirtinimas" required>
                        </div>
                        
                        <button type="submit" name="keisti_slaptazodi" class="btn btn-warning">
                            Keisti slaptažodį
                        </button>
                    </form>
                </div>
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