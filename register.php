<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = getDBConnection();
    
    $vardas = mysqli_real_escape_string($conn, cleanInput($_POST['vardas']));
    $pavarde = mysqli_real_escape_string($conn, cleanInput($_POST['pavarde']));
    $el_pastas = mysqli_real_escape_string($conn, cleanInput($_POST['el_pastas']));
    $telefonas = mysqli_real_escape_string($conn, cleanInput($_POST['telefonas']));
    $slaptazodis = $_POST['slaptazodis'];
    $slaptazodis_patvirtinimas = $_POST['slaptazodis_patvirtinimas'];
    
    if (empty($vardas) || empty($pavarde) || empty($el_pastas) || empty($slaptazodis)) {
        $error = "Prašome užpildyti visus privalomus laukus";
    } elseif (!filter_var($el_pastas, FILTER_VALIDATE_EMAIL)) {
        $error = "Neteisingas el. pašto formatas";
    } elseif (strlen($slaptazodis) < 6) {
        $error = "Slaptažodis turi būti bent 6 simbolių ilgio";
    } elseif ($slaptazodis !== $slaptazodis_patvirtinimas) {
        $error = "Slaptažodžiai nesutampa";
    } else {
        $check_sql = "SELECT id FROM vartotojas WHERE el_pastas = '$el_pastas'";
        $check_result = mysqli_query($conn, $check_sql);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Vartotojas su tokiu el. paštu jau užregistruotas";
        } else {
            $hashed_password = hashPassword($slaptazodis);
            
            $sql = "INSERT INTO vartotojas (vardas, pavarde, el_pastas, slaptazodis, telefonas, role) 
                    VALUES ('$vardas', '$pavarde', '$el_pastas', '$hashed_password', '$telefonas', 'klientas')";
            
            if (mysqli_query($conn, $sql)) {
                $success = "Registracija sėkminga! Galite prisijungti.";
                header("refresh:2;url=login.php");
            } else {
                $error = "Klaida registruojant: " . mysqli_error($conn);
            }
        }
    }
    
    mysqli_close($conn);
}
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registracija - Advokatų Kontorų Tinklas</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 30px 0;
        }
        .register-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 500px;
            margin: 20px auto;
        }
        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .register-header h2 {
            color: #667eea;
            font-weight: bold;
        }
        .btn-primary {
            background-color: #667eea;
            border-color: #667eea;
            width: 100%;
        }
        .btn-primary:hover {
            background-color: #764ba2;
            border-color: #764ba2;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="register-container">
        <div class="register-header">
            <h2>⚖️ Registracija</h2>
            <p>Sukurkite naują paskyrą</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="vardas">Vardas: *</label>
                <input type="text" class="form-control" name="vardas" required>
            </div>
            
            <div class="form-group">
                <label for="pavarde">Pavardė: *</label>
                <input type="text" class="form-control" name="pavarde" required>
            </div>
            
            <div class="form-group">
                <label for="el_pastas">El. paštas: *</label>
                <input type="email" class="form-control" name="el_pastas" required>
            </div>
            
            <div class="form-group">
                <label for="telefonas">Telefonas:</label>
                <input type="tel" class="form-control" name="telefonas">
            </div>
            
            <div class="form-group">
                <label for="slaptazodis">Slaptažodis: * (mažiausiai 6 simboliai)</label>
                <input type="password" class="form-control" name="slaptazodis" required>
            </div>
            
            <div class="form-group">
                <label for="slaptazodis_patvirtinimas">Pakartokite slaptažodį: *</label>
                <input type="password" class="form-control" name="slaptazodis_patvirtinimas" required>
            </div>
            
            <button type="submit" class="btn btn-primary">Registruotis</button>
        </form>
        
        <hr>
        <div class="text-center">
            <p>Jau turite paskyrą? <a href="login.php">Prisijungti</a></p>
        </div>
    </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
</body>
</html>