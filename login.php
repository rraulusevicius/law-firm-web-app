<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = getDBConnection();
    
    $el_pastas = mysqli_real_escape_string($conn, cleanInput($_POST['el_pastas']));
    $slaptazodis = $_POST['slaptazodis'];
    
    if (empty($el_pastas) || empty($slaptazodis)) {
        $error = "Prašome užpildyti visus laukus";
    } else {
        $sql = "SELECT v.id, v.vardas, v.pavarde, v.el_pastas, v.slaptazodis, v.role, 
                       a.id as advokato_id
                FROM vartotojas v
                LEFT JOIN advokatas a ON v.id = a.vartotojo_id
                WHERE v.el_pastas = '$el_pastas'";
        
        $result = mysqli_query($conn, $sql);
        
        if (mysqli_num_rows($result) == 1) {
            $row = mysqli_fetch_assoc($result);
            
            if (verifyPassword($slaptazodis, $row['slaptazodis'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['vardas'] = $row['vardas'];
                $_SESSION['pavarde'] = $row['pavarde'];
                $_SESSION['el_pastas'] = $row['el_pastas'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['role_level'] = $user_roles[$row['role']];
                $_SESSION['advokato_id'] = $row['advokato_id'];
                
                header("Location: index.php");
                exit();
            } else {
                $error = "Neteisingas el. paštas arba slaptažodis";
            }
        } else {
            $error = "Neteisingas el. paštas arba slaptažodis";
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
    <title>Prisijungimas - Advokatų Kontorų Tinklas</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 450px;
            margin: 50px auto;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h2 {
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
    <div class="login-container">
        <div class="login-header">
            <h2>⚖️ Advokatų Kontorų Tinklas</h2>
            <p>Prisijunkite prie savo paskyros</p>
			<p>Romualdas Raulusevicius IF3-1</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="form-group">
                <label for="el_pastas">El. paštas:</label>
                <input type="email" class="form-control" id="el_pastas" name="el_pastas" required>
            </div>
            
            <div class="form-group">
                <label for="slaptazodis">Slaptažodis:</label>
                <input type="password" class="form-control" id="slaptazodis" name="slaptazodis" required>
            </div>
            
            <button type="submit" class="btn btn-primary">Prisijungti</button>
        </form>
        
        <hr>
        
        <div class="text-center">
            <p>Neturite paskyros? <a href="register.php">Registruotis</a></p>
            <p><a href="duk.php">Dažnai užduodami klausimai</a></p>
        </div>
        
        <hr>
        
        <div class="well well-sm">
            <strong>Testavimui:</strong><br>
            <small>
                <strong>Administratorius:</strong> admin@advokatu.lt / admin123<br>
                <strong>Advokatas:</strong> jonas.p@advokatu.lt / demo123<br>
                <strong>Klientas:</strong> tomas@gmail.com / demo123
            </small>
        </div>
    </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>