<?php

require_once __DIR__ . '/../auth/JwtHandler.php';
require_once __DIR__ . '/../db/DBConnection.php';

global $app;

use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\ResponseInterface as Response;
use DB\DBConnection;
use Auth\JwtHandler;

/**
 * POST /login
 */
$app->post('/login', function (Request $request, Response $response) {

    //CHECK CREDENTIALS FROM DB
    //If OK :
    //- Generate a token (see Auth\JwtHandler class + _jwt_encode_data method) containing username and 'isadmin' as Payload
    //- Return suitable json response with token inside and status 201
    //Else : 
    //- Return suitable json error response with status 401
    //
    //catch PDO exception and if error, return suitable json response with status 500 
    /*TODO*/

    // 1) Récupérer le JSON envoyé dans le body
    $rawBody = (string)$request->getBody();
    $data = json_decode($rawBody, true);

    $email = $data['email'] ?? null;
    $pass  = $data['pass'] ?? null;

    if (!$email || !$pass) {
        $response->getBody()->write(json_encode([
            'success' => false,
            'message' => "Missing email or pass field"
        ]));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }

    // 2) Vérifier les credentials dans la base de données
    try {
        $db = new DBConnection();
        $pdo = $db->connect();

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

    } catch (PDOException $e) {
        $response->getBody()->write(json_encode([
            'success' => false,
            'message' => "Database error: " . $e->getMessage()
        ]));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }

    // 3) Si l'utilisateur n'existe pas → 401
    if (!$user) {
        $response->getBody()->write(json_encode([
            'success' => false,
            'message' => "Invalid credentials"
        ]));
        return $response->withStatus(401)->withHeader('Content-Type', 'application/json');
    }

    // 4) Vérifier le mot de passe (hashé en BDD)
    if (!password_verify($pass, $user['pass'])) {
        $response->getBody()->write(json_encode([
            'success' => false,
            'message' => "Invalid credentials"
        ]));
        return $response->withStatus(401)->withHeader('Content-Type', 'application/json');
    }

    // 5) Générer un JWT contenant email + isadmin
    $jwt = new JwtHandler();
    $token = $jwt->_jwt_encode_data(
        "http://localhost", // issuer
        [
            "email"   => $user['email'],
            "isadmin" => (bool)$user['isadmin']
        ]
    );

    // 6) Retourner la réponse JSON avec le token
    $response->getBody()->write(json_encode([
        'success' => true,
        'message' => "Login successful",
        'token'   => $token
    ]));

    return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
});
