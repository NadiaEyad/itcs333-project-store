<?php
declare(strict_types=1);

/**
 * ITCS333 Project starter — m1_auth handler (module under construction).
 * Implement the endpoints in contracts/ for your module.
 * The routing context is in $GLOBALS['__route'] ('area', 'rest', 'uri').
 * Use db() from src/db.php and the helpers in src/http.php.
 */

$rest = $GLOBALS['__route']['rest'] ?? '';

//register
if($rest == '/register' && $_SERVER["REQUEST_METHOD"] == 'POST'){
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    
    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';
    
    $fields = [];
    
    if($username == ''){
    $fields['username'] = 'required';
    }
    
    if($password == ''){
    $fields['password'] = 'required';
    }
    
    if($fields){
    http_response_code(422);
    echo json_encode(['error' => 'VALIDATION', 'fields' => $fields]);
    exit;
    }

    $pdo = db();
    
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$username]);
    
    if($check->fetch()){
    http_response_code(409);
    echo json_encode(['error' => 'USERNAME_TAKEN']);
    exit;
    }
    
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    $isAdmin = (int) ($data['is_admin'] ?? 0);
    
    $id = db_insert_and_get_id($pdo, 'users', [
        'username' => $username,
        'password_hash' => $passwordHash,
        'is_admin' => $isAdmin
    ]);

    http_response_code(201);
    echo json_encode([
        'id' => $id,
        'username' => $username,
        'is_admin' => $isAdmin
    ]);
    exit;

}


//login
if($rest == '/login' && $_SERVER["REQUEST_METHOD"] == 'POST'){
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    
    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';
    
    $pdo = db();

    $stmt = $pdo->prepare("SELECT id, username, password_hash, is_admin FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if(!$user || !password_verify($password, $user['password_hash'])){
        http_response_code(401);
        echo json_encode(['error' => 'INVALID_CREDENTIALS']);
        exit;
    }

    if(session_status() !== PHP_SESSION_ACTIVE){
        session_start();
    }
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['is_admin'] = (int) $user['is_admin'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    http_response_code(200);
    echo json_encode([
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'is_admin' => (int) $user['is_admin'],
        'token' => $_SESSION['csrf_token']
    ]);
    exit;

}


//logout
if($rest == '/logout' && $_SERVER["REQUEST_METHOD"] == 'POST'){
    if(session_status() !== PHP_SESSION_ACTIVE){
        session_start();
    }
    $_SESSION = [];
    session_destroy();

    http_response_code(200);
    echo json_encode(['ok' => true]);
    exit;

}



//me
if($rest == '/me' && $_SERVER["REQUEST_METHOD"] == 'GET'){
    if(session_status() !== PHP_SESSION_ACTIVE){
        session_start();
    }

    if(!isset($_SESSION['user_id'])){
        http_response_code(401);
        echo json_encode(['error' => 'AUTH_REQUIRED']);
        exit;
    }

    $pdo = db();

    $stmt = $pdo->prepare("SELECT id, username, is_admin FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if(!$user){
        http_response_code(401);
        echo json_encode(['error' => 'AUTH_REQUIRED']);
        exit;
    }

    http_response_code(200);
    echo json_encode([
        'id' => (int) $user['id'],
        'username'=> $user['username'],
        'is_admin' => (int) $user['is_admin']
        ]);
     exit;
    
}

send_error(501, 'NOT_IMPLEMENTED', ['module' => 'm1_auth', 'rest' => $rest]);
?>