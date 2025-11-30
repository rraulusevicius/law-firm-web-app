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

// Delete user
if (isset($_GET['istrinti'])) {
    $user_id = intval($_GET['istrinti']);
    
    // Don't allow deleting yourself
    if ($user_id == $_SESSION['user_id']) {
        $error = "Negalite ištrinti savo paskyros";
    } else {
        $sql = "DELETE FROM vartotojas WHERE id = $user_id";
        if (mysqli_query($conn, $sql)) {
            $success = "Vartotojas sėkmingai ištrintas";
        } else {
            $error = "Klaida trinant vartotoją: " . mysqli_error($conn);
        }
    }
}

// Change user role
if (isset($_POST['keisti_role'])) {
    $user_id = intval($_POST['user_id']);
    $new_role = mysqli_real_escape_string($conn, $_POST['new_role']);
    
    $sql = "UPDATE vartotojas SET role = '$new_role' WHERE id = $user_id";
    if (mysqli_query($conn, $sql)) {
        $success = "Vartotojo rolė sėkmingai pakeista";
    } else {
        $error = "Klaida keičiant rolę";
    }
}

// Reset password
if (isset($_POST['reset_password'])) {
    $user_id = intval($_POST['user_id']);
    $new_password = 'demo123'; // Default password
    $hashed = hashPassword($new_password);
    
    $sql = "UPDATE vartotojas SET slaptazodis = '$hashed' WHERE id = $user_id";
    if (mysqli_query($conn, $sql)) {
        $success = "Slaptažodis atstatytas į: demo123";
    } else {
        $error = "Klaida atstatant slaptažodį";
    }
}
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vartotojų valdymas</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        .role-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        .role-klientas { background-color: #e3f2fd; color: #1976d2; }
        .role-advokatas { background-color: #f3e5f5; color: #7b1fa2; }
        .role-administratorius { background-color: #ffebee; color: #c62828; }
    </style>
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
    <h2>👤 Vartotojų valdymas</h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="panel panel-default">
        <div class="panel-heading">
            <h3 class="panel-title">Visi sistemos vartotojai</h3>
        </div>
        <div class="panel-body">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Vardas</th>
                        <th>Pavardė</th>
                        <th>El. paštas</th>
                        <th>Telefonas</th>
                        <th>Rolė</th>
                        <th>Registracijos data</th>
                        <th>Veiksmai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT v.*, 
                                   (SELECT COUNT(*) FROM registracija WHERE kliento_id = v.id) as registraciju,
                                   a.id as advokato_id
                            FROM vartotojas v
                            LEFT JOIN advokatas a ON v.id = a.vartotojo_id
                            ORDER BY v.registracijos_data DESC";
                    
                    $result = mysqli_query($conn, $sql);
                    
                    while ($row = mysqli_fetch_assoc($result)):
                        $is_current = ($row['id'] == $_SESSION['user_id']);
                    ?>
                        <tr <?php echo $is_current ? 'style="background-color: #d1ecf1;"' : ''; ?>>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['vardas']); ?></td>
                            <td><?php echo htmlspecialchars($row['pavarde']); ?></td>
                            <td><?php echo htmlspecialchars($row['el_pastas']); ?></td>
                            <td><?php echo htmlspecialchars($row['telefonas'] ?? '-'); ?></td>
                            <td>
                                <span class="role-badge role-<?php echo $row['role']; ?>">
                                    <?php echo strtoupper($row['role']); ?>
                                </span>
                                <?php if ($row['advokato_id']): ?>
                                    <small>(Advokato ID: <?php echo $row['advokato_id']; ?>)</small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('Y-m-d H:i', strtotime($row['registracijos_data'])); ?></td>
                            <td>
                                <!-- Change Role -->
                                <div class="btn-group">
                                    <button type="button" class="btn btn-xs btn-primary dropdown-toggle" data-toggle="dropdown">
                                        Keisti rolę <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <?php foreach(['klientas', 'advokatas', 'administratorius'] as $role): ?>
                                            <?php if ($role != $row['role']): ?>
                                                <li>
                                                    <a href="#" onclick="changeRole(<?php echo $row['id']; ?>, '<?php echo $role; ?>')">
                                                        <?php echo ucfirst($role); ?>
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                
                                <!-- Reset Password -->
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" name="reset_password" class="btn btn-xs btn-warning"
                                            onclick="return confirm('Atstatyti slaptažodį į demo123?')">
                                        Atstatyti slaptažodį
                                    </button>
                                </form>
                                
                                <!-- Delete -->
                                <?php if (!$is_current): ?>
                                    <a href="?istrinti=<?php echo $row['id']; ?>" 
                                       class="btn btn-xs btn-danger"
                                       onclick="return confirm('Ar tikrai norite ištrinti šį vartotoją? Visi jo duomenys bus pašalinti.')">
                                        Ištrinti
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h3 class="panel-title">Statistika</h3>
                </div>
                <div class="panel-body">
                    <?php
                    $stats_sql = "SELECT 
                                    (SELECT COUNT(*) FROM vartotojas WHERE role = 'klientas') as klientu,
                                    (SELECT COUNT(*) FROM vartotojas WHERE role = 'advokatas') as advokatu,
                                    (SELECT COUNT(*) FROM vartotojas WHERE role = 'administratorius') as adminu,
                                    (SELECT COUNT(*) FROM vartotojas) as viso";
                    $stats = mysqli_fetch_assoc(mysqli_query($conn, $stats_sql));
                    ?>
                    <dl class="dl-horizontal">
                        <dt>Viso vartotojų:</dt>
                        <dd><span class="badge"><?php echo $stats['viso']; ?></span></dd>
                        
                        <dt>Klientų:</dt>
                        <dd><span class="badge"><?php echo $stats['klientu']; ?></span></dd>
                        
                        <dt>Advokatų:</dt>
                        <dd><span class="badge"><?php echo $stats['advokatu']; ?></span></dd>
                        
                        <dt>Administratorių:</dt>
                        <dd><span class="badge"><?php echo $stats['adminu']; ?></span></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
    
    <a href="index.php" class="btn btn-default">← Grįžti</a>
</div>

<!-- Hidden form for role change -->
<form id="roleForm" method="POST" style="display: none;">
    <input type="hidden" name="user_id" id="roleUserId">
    <input type="hidden" name="new_role" id="roleNewRole">
    <input type="hidden" name="keisti_role" value="1">
</form>

<script>
function changeRole(userId, newRole) {
    if (confirm('Ar tikrai norite pakeisti vartotojo rolę į ' + newRole + '?')) {
        document.getElementById('roleUserId').value = userId;
        document.getElementById('roleNewRole').value = newRole;
        document.getElementById('roleForm').submit();
    }
}
</script>

<?php mysqli_close($conn); ?>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>