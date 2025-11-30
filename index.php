<?php
header('Content-Type: text/html; charset=UTF-8');
require_once 'config.php';
checkLogin();

$vardas = $_SESSION['vardas'];
$pavarde = $_SESSION['pavarde'];
$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagrindinis - Advokatų Kontorų Tinklas</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f5f5f5;
        }
        .navbar-brand {
            font-weight: bold;
        }
        .welcome-section {
            background: white;
            padding: 30px;
            margin-top: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .menu-card {
            background: white;
            padding: 20px;
            margin: 15px 0;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .menu-card h4 {
            color: #667eea;
            margin-top: 0;
        }
        .menu-card a {
            text-decoration: none;
            color: inherit;
        }
        .role-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 10px;
        }
        .role-klientas {
            background-color: #e3f2fd;
            color: #1976d2;
        }
        .role-advokatas {
            background-color: #f3e5f5;
            color: #7b1fa2;
        }
        .role-administratorius {
            background-color: #ffebee;
            color: #c62828;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-inverse">
    <div class="container-fluid">
        <div class="navbar-header">
            <button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#myNavbar">
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
            </button>
            <a class="navbar-brand" href="index.php">⚖️ Advokatų Kontorų Tinklas</a>
        </div>
        <div class="collapse navbar-collapse" id="myNavbar">
            <ul class="nav navbar-nav navbar-right">
                <li><a href="index.php">Pagrindinis</a></li>
                <li><a href="duk.php">DUK</a></li>
                <li><a href="profilis.php">Profilis</a></li>
                <li><a href="logout.php">Atsijungti</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    <div class="welcome-section">
        <h2>Sveiki, <?php echo htmlspecialchars($vardas . ' ' . $pavarde); ?>! 
            <span class="role-badge role-<?php echo $role; ?>">
                <?php echo strtoupper($role); ?>
            </span>
        </h2>
        <p>Pasirinkite norimą funkciją iš žemiau esančio meniu.</p>
    </div>
    
    <div class="row">
        <?php if ($role == 'klientas' || $role == 'advokatas'): ?>
        <!-- Kliento funkcijos (tik klientams ir advokatams, NE administratoriui) -->
        <div class="col-md-4">
            <a href="registracija_konsultacijai.php">
                <div class="menu-card">
                    <h4>📅 Registracija konsultacijai</h4>
                    <p>Užsiregistruokite konsultacijai pas advokatą</p>
                </div>
            </a>
        </div>
        
        <div class="col-md-4">
            <a href="mano_registracijos.php">
                <div class="menu-card">
                    <h4>📋 Mano registracijos</h4>
                    <p>Peržiūrėkite ir valdykite savo registracijas</p>
                </div>
            </a>
        </div>
        
        <div class="col-md-4">
            <a href="kontoros.php">
                <div class="menu-card">
                    <h4>🏢 Advokatų kontoros</h4>
                    <p>Peržiūrėkite visas advokatų kontoras</p>
                </div>
            </a>
        </div>
        <?php endif; ?>
        
        <?php if ($role == 'advokatas'): ?>
        <!-- Advokato funkcijos (tik advokatams, ne admin) -->
        <div class="col-md-4">
            <a href="darbotvarka.php">
                <div class="menu-card">
                    <h4>🕐 Mano darbotvarkė</h4>
                    <p>Valdykite savo darbo laiką</p>
                </div>
            </a>
        </div>
        
        <div class="col-md-4">
            <a href="mano_paslaugos.php">
                <div class="menu-card">
                    <h4>⚖️ Mano paslaugos</h4>
                    <p>Nurodykite teikiamas paslaugas</p>
                </div>
            </a>
        </div>
        
        <div class="col-md-4">
            <a href="adv_registracijos.php">
                <div class="menu-card">
                    <h4>👥 Klientų registracijos</h4>
                    <p>Peržiūrėkite ir tvarkykite registracijas</p>
                </div>
            </a>
        </div>
        
        <div class="col-md-4">
            <a href="statistika.php">
                <div class="menu-card">
                    <h4>📊 Statistika</h4>
                    <p>Peržiūrėkite klientų ir reitingų statistiką</p>
                </div>
            </a>
        </div>
        <?php endif; ?>
        
        <?php if ($role == 'administratorius'): ?>
        <!-- Administratoriaus funkcijos -->
        <div class="col-md-4">
            <a href="admin_vartotojai.php">
                <div class="menu-card">
                    <h4>👤 Vartotojų valdymas</h4>
                    <p>Valdykite sistemos vartotojus</p>
                </div>
            </a>
        </div>
        
        <div class="col-md-4">
            <a href="admin_kontoros.php">
                <div class="menu-card">
                    <h4>🏛️ Kontorų valdymas</h4>
                    <p>Valdykite advokatų kontoras</p>
                </div>
            </a>
        </div>
        
        <div class="col-md-4">
            <a href="admin_paslaugos.php">
                <div class="menu-card">
                    <h4>📝 Paslaugų valdymas</h4>
                    <p>Valdykite paslaugų grupes</p>
                </div>
            </a>
        </div>
        
        <div class="col-md-4">
            <a href="admin_duk.php">
                <div class="menu-card">
                    <h4>❓ DUK valdymas</h4>
                    <p>Valdykite dažnai užduodamus klausimus</p>
                </div>
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<footer class="text-center" style="margin-top: 50px; padding: 20px; background-color: #333; color: white;">
    <p>&copy; 2025 Advokatų Kontorų Tinklas. Visos teisės saugomos.</p>
</footer>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>