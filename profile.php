<?php
session_start();
require_once 'config/database.php';

/* ---------- AUTH GUARD ---------- */
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];

/* ---------- FETCH CURRENT USER ---------- */
$stmt = $pdo->prepare("SELECT username, email, avatar FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

/* ---------- HANDLE FORM SUBMIT ---------- */
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';
    $avatar   = $_FILES['avatar']  ?? null;

    /* --- BASIC VALIDATION --- */
    if ($username === '' || $email === '') {
        $error = 'Username and e-mail are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid e-mail format.';
    } else {

        /* --- CHECK UNIQUE (exclude current user) --- */
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $stmt->execute([$username, $email, $userId]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Username or e-mail already taken.';
        } else {

            /* --- AVATAR UPLOAD --- */
            $avatarName = $user['avatar']; // keep old unless new uploaded
            if ($avatar && $avatar['error'] === UPLOAD_ERR_OK) {
                $allowed = ['image/jpeg', 'image/png', 'image/gif'];
                if (!in_array($avatar['type'], $allowed)) {
                    $error = 'Only JPG, PNG, GIF images allowed.';
                } else {
                    $ext = pathinfo($avatar['name'], PATHINFO_EXTENSION);
                    $avatarName = uniqid('avatar_') . '.' . $ext;
                    move_uploaded_file($avatar['tmp_name'], __DIR__ . '/uploads/' . $avatarName);
                }
            }

            /* --- UPDATE QUERY --- */
            if (!$error) {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, password = ?, avatar = ? WHERE id = ?");
                    $stmt->execute([$username, $email, $hash, $avatarName, $userId]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, avatar = ? WHERE id = ?");
                    $stmt->execute([$username, $email, $avatarName, $userId]);
                }
                $_SESSION['username'] = $username; // sync session
                $success = 'Profile updated successfully.';
                $user['username'] = $username;
                $user['email']    = $email;
                $user['avatar']   = $avatarName;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Re-use dashboard glass-card style */
        .profile-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 15px;
            padding: 30px;
            max-width: 600px;
            margin: 0 auto;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            color: rgba(255,255,255,0.8);
        }
        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            border: none;
            border-radius: 10px;
            background: rgba(255,255,255,0.15);
            color: #fff;
            font-size: 16px;
        }
        input::placeholder { color: rgba(255,255,255,0.6); }
        input:focus {
            outline: none;
            background: rgba(255,255,255,0.25);
        }
        .avatar-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255,255,255,0.3);
            margin-bottom: 10px;
        }
        .btn-save {
            background: #fff;
            color: #6366F1;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all .3s;
        }
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .alert-success { background: rgba(0,255,0,0.2); }
        .alert-error   { background: rgba(255,0,0,0.2); }
    </style>
</head>
<body>

<!-- ===== TOP NAVBAR (same as dashboard) ===== -->
<nav class="top-navbar">
    <div class="nav-left">
        <button class="sidebar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <h1 class="nav-title">Edit Profile</h1>
    </div>
    <div class="nav-right">
        <div class="user-profile">
            <img src="<?= $user['avatar'] ? 'uploads/'.$user['avatar'] : 'https://via.placeholder.com/40' ?>" class="profile-img">
            <span><?= htmlspecialchars($_SESSION['username']) ?></span>
            <div class="dropdown">
                <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>
</nav>

<!-- ===== SIDEBAR (same as dashboard) ===== -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header"><h3>My App</h3></div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
        <li class="active"><a href="profile.php"><i class="fas fa-user"></i> <span>Profile</span></a></li>
        <li><a href="#"><i class="fas fa-cog"></i> <span>Settings</span></a></li>
    </ul>
</aside>

<!-- ===== MAIN CONTENT ===== -->
<main class="main-content" id="mainContent">
    <div class="profile-card">
        <h2 style="margin-bottom:25px;font-weight:300;">Edit Your Profile</h2>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php elseif ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div style="text-align:center;margin-bottom:25px;">
                <img id="avatarPreview"
                     src="<?= $user['avatar'] ? 'uploads/'.$user['avatar'] : 'https://via.placeholder.com/100' ?>"
                     class="avatar-preview">
                <div>
                    <input type="file" name="avatar" id="avatarInput" accept="image/*" style="display:none;">
                    <button type="button" class="btn-save" style="margin-top:10px;" onclick="document.getElementById('avatarInput').click()">
                        Change Picture
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
            </div>

            <div class="form-group">
                <label>E-mail</label>
                <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
            </div>

            <div class="form-group">
                <label>New Password <small>(leave blank to keep current)</small></label>
                <input type="password" name="password" placeholder="••••••••">
            </div>

            <button type="submit" class="btn-save">Save Changes</button>
        </form>
    </div>
</main>

<!-- ===== FOOTER ===== -->
<footer class="footer">
    <div class="footer-content">
        <div class="footer-section">
            <h4>About</h4>
            <p>Manage your profile information securely.</p>
        </div>
        <div class="footer-section">
            <h4>Quick Links</h4>
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; 2025 Advanced Dashboard. All rights reserved.</p>
    </div>
</footer>

<script>
/* Sidebar toggle (same as dashboard) */
document.getElementById('sidebarToggle').addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('collapsed');
    document.getElementById('mainContent').classList.toggle('expanded');
});

/* Live avatar preview */
document.getElementById('avatarInput').addEventListener('change', function(e){
    const file = e.target.files[0];
    if(file){
        const reader = new FileReader();
        reader.onload = evt => document.getElementById('avatarPreview').src = evt.target.result;
        reader.readAsDataURL(file);
    }
});
</script>
</body>
</html>