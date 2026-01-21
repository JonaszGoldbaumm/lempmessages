<?php 
error_reporting(E_ALL & ~E_NOTICE);

ini_set('display_errors', 0);

ini_set('log_errors', 1);
function is_logged_in(){
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['user_id']);
}
function redirect($url){
    header("Location: $url");
    exit();
}
is_logged_in();

$mysqli = new mysqli("mysql", "root", getenv('MYSQL_ROOT_PASSWORD'), getenv("MYSQL_DATABASE"));
if($mysqli->connect_error){
    die("Connection to DB failed: " . $mysqli->connect_error);
}






if (isset($_POST['action']) && $_POST['action'] === 'register') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        die("Username and password cannot be empty.");
    }

    $stmt = $mysqli->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->close();
        die("Username already taken.");
    }
    $stmt->close();

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $mysqli->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
    $stmt->bind_param("ss", $username, $hashed_password);
    $stmt->execute();
    $stmt->close();

    redirect('login.php');
}

if (isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        die("Username and password cannot be empty.");
    }
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);


    $stmt = $mysqli->prepare("SELECT id, password FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($id, $hashed_password);
    $stmt->fetch();
    $stmt->close();

    if ($id && password_verify($password, $hashed_password)) {
        $_SESSION['user_id'] = $id;
        $_SESSION['username'] = $username;
        redirect('index.php');
    } else {
        die("Invalid credentials.");
    }
}

if (isset($_POST['action']) && $_POST['action'] === 'add_post' && is_logged_in()) {
    $content = trim($_POST['content']);
    if (empty($content)) {
        die("Post cannot be empty.");
    }

    $user_id = $_SESSION['user_id'];
    $stmt = $mysqli->prepare("INSERT INTO posts (user_id, content) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $content);
    $stmt->execute();
    $stmt->close();

    redirect('index.php');
}





if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    redirect('login.php');
}
?>