<?php
session_start();

// Login
if(isset($_POST['login'])){
    $username = $_POST['email-username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Data user
    $users = [
        'rizma' => ['password'=>'281007', 'role'=>'admin'],
        'nanda' => ['password'=>'281007', 'role'=>'kasir'],
        'rani'  => ['password'=>'281007', 'role'=>'owner']
    ];

    if(isset($users[$username]) && $users[$username]['password']===$password){
        $_SESSION['user_username'] = $username;
        $_SESSION['user_role'] = $users[$username]['role'];

        // Redirect sesuai role
        switch($users[$username]['role']){
            case 'admin':
            case 'owner':
                header("Location: dashboard.php");
                break;
            case 'kasir':
                header("Location: pos.php");
                break;
        }
        exit;
    } else {
        $_SESSION['login_error'] = "Username atau password salah!";
        header("Location: login.php");
        exit;
    }
}

// Logout
if(isset($_GET['logout'])){
    session_destroy();
    header("Location: login.php");
    exit;
}

// Fungsi cek akses halaman
function check_access($allowed_roles = []){
    if(!isset($_SESSION['user_role'])){
        header("Location: login.php");
        exit;
    }
    if(!in_array($_SESSION['user_role'], $allowed_roles)){
        echo "<h3 style='text-align:center;margin-top:50px;'>Anda tidak punya akses ke halaman ini.</h3>";
        exit;
    }
}
?>
