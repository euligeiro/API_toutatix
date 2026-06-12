<?php

require_once __DIR__ . '/../db/DBConnection.php';
require_once __DIR__ . '/../auth/JwtHandler.php';

use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\UploadedFileInterface as UploadFile;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7;
use DB\DBConnection;

/* GUESSES PUBLIC ROUTES  : see https://www.slimframework.com/docs/v4/ */

/**
 *  Post Image and Make a guess ('Asterix' or 'Obelix') :
 **/
$app->post('/api/guesses', function (Request $request, Response $response) {
    //retrieve upload directory from config ==> $directory
    /* TODO: Définir le répertoire où stocker les images uploadées */
    $directory = $this->get('upload_directory');

    //get files from multipart request
    /* TODO: Récupérer les fichiers uploadés depuis la requête */
    $uploadedFiles = $request->getUploadedFiles();

    // get 'guessimage' uploaded file (if field doesn't exist ==> status http 400)
    /* TODO: Vérifier si le champ 'guessimage' existe */
    $uploadedFile = $uploadedFiles['guessimage'] ?? null;

    if (!$uploadedFile) {
        $response->getBody()->write(json_encode(['error' => 'Missing guessimage field']));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }

    //test if uploadedFile error === UPLOAD_ERR_OK (everything OK)
    /* TODO: Vérifier si l'upload s'est bien passé */
    if ($uploadedFile->getError() === UPLOAD_ERR_OK) {

        //test media type == 'image/jpeg' or 'image/jpg' or 'image/png'
        /* TODO: Vérifier le type MIME de l'image */
        $mediaType = $uploadedFile->getClientMediaType();
        if (in_array($mediaType, ['image/jpeg', 'image/jpg', 'image/png'])) {
            //generate guess id = time in MilliSeconds (use microtime function)
            /* TODO */
            $guessId = round(microtime(true) * 1000);

            //generate current date
            /* TODO */
            $currentDate = date('Y-m-d H:i:s', (int)($guessId / 1000));

            //write image locally 
            // - change filename from 'xxxx.ext' to <guess_id>.ext
            // - move file into $directory folder (see below)
            /* TODO: MOVE */
            $extension = pathinfo($uploadedFile->getClientFilename(), PATHINFO_EXTENSION);
            $filename = $guessId . '.' . $extension;
            $uploadedFile->moveTo($directory . '/' . $filename);

            //call node api for prediction :
            //- use GuzzleHttp\Client class : https://odan.github.io/slim4-skeleton/http-client.html / https://docs.guzzlephp.org/en/stable/psr7.html#requests
            //- node js api url : 'http://node:3000/api/guesses'
            //- upload file into a multipart body parameter
            //- store nodejs api response into $nodeResponse
            /* TODO: Appel API*/
            $client = new Client();
            try {
                $nodeResponse = $client->post('http://node:3000/api/guesses', [
                    'multipart' => [
                        [
                            'name'     => 'guessimage',
                            'contents' => fopen($directory . '/' . $filename, 'r'),
                            'filename' => $filename
                        ]
                    ]
                ]);
            } catch (Exception $e) {
                $response->getBody()->write(json_encode(['error' => 'Node.js API unreachable']));
                return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
            }

            //check $nodeResponse status code == 201 or 200
            /* TODO: Vérifier le code de statut de la réponse Node.js */
            $statusCode = $nodeResponse->getStatusCode();
            if ($statusCode == 200 || $statusCode == 201) {
                //PROCESS IA ANSWER : 
                //- decode ia answer (use json_decode php function)
                //- store answer in database (use DBConnection - see tests route in index.php) into table 'guesses' (check already created table 'guesses' in the database)
                //- catch PDO exception and if error, return suitable json response with status 500 
                /* TODO: Décoder la réponse et stocker en BDD */
                $data = json_decode($nodeResponse->getBody(), true);
                $prediction = $data['guess'] ?? null;

                try {
                    $dbConnection = new DBConnection();
                    $pdo = $dbConnection->connect();
                    $stmt = $pdo->prepare('INSERT INTO guesses (id, imagepath, guess) VALUES (?, ?, ?)');
                    $stmt->execute([$guessId, 'data/uploads/' . $filename, $prediction]);
                } catch (PDOException $e) {
                    $response->getBody()->write(json_encode(['error' => 'Database error: ' . $e->getMessage()]));
                    return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
                }

                //return suitable json response with status 201 (CREATED)
                /* TODO: Retourner la réponse JSON de succès */
                $response->getBody()->write(json_encode([
                    'id' => $guessId,
                    'date' => $currentDate,
                    'imagepath' => 'data/uploads/' . $filename,
                    'guess' => $prediction
                ]));
                return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
            } else {
                //return suitable json response with status 500 
                /* TODO: Retourner une erreur 500 si l'API Node échoue */
                $response->getBody()->write(json_encode(['error' => 'Node.js API returned error status']));
                return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
            }
        } else {
            //return suitable json response with status 415 (unsupported Media Type) 
            /* TODO: Retourner une erreur 415 pour type MIME non supporté */
            $response->getBody()->write(json_encode(['error' => 'Unsupported media type. Only JPEG and PNG are allowed.']));
            return $response->withStatus(415)->withHeader('Content-Type', 'application/json');
        }
    } else {
        //return suitable json response with status 400 (Bad Request)
        /* TODO: Retourner une erreur 400 si l'upload a échoué */
        $response->getBody()->write(json_encode(['error' => 'File upload error: ' . $uploadedFile->getError()]));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }


    return $response;
});

/**
 * Put Guess Feedback (if AI Win or Not)
 **/
$app->put('/api/guesses/{guessid}', function (Request $request, Response $response) {
    // retrieve path param : guessid
    /* TODO: Récupérer l'ID depuis l'URL */
    $guessId = $request->getAttribute('guessid');

    //connect to DB and check guess already exists or not (by guessid)
    /* TODO: Vérifier si le guess existe en BDD */
    try {
        $dbConnection = new DBConnection();
        $pdo = $dbConnection->connect();
        $stmt = $pdo->prepare('SELECT * FROM guesses WHERE id = ?');
        $stmt->execute([$guessId]);
        $guess = $stmt->fetch();
    } catch (PDOException $e) {
        $response->getBody()->write(json_encode(['error' => 'Database error: ' . $e->getMessage()]));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }

    //If guess not exist ==> return suitable json response with status code 404 (not found)
    /* TODO: Retourner 404 si le guess n'existe pas */
    if (!$guess) {
        $response->getBody()->write(json_encode(['error' => 'Guess not found']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }

    //Else : 
    //- retrieve the body parameter 'win' if exists (else return suitable json response with code 400)
    /* TODO: Récupérer le paramètre 'win' du body */
    $rawBody = (string)$request->getBody();
    $data = json_decode($rawBody, true);

    $win = $data['win'] ?? null;

    if ($win === null) {
        $response->getBody()->write(json_encode(['error' => "Missing win field"]));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }

    //- update the row in table 'guesses' in DB
    /* TODO: Mettre à jour la ligne dans la table guesses */
    try {
        $stmt = $pdo->prepare('UPDATE guesses SET win = ? WHERE id = ?');
        $stmt->execute([$win, $guessId]);
    } catch (PDOException $e) {
        $response->getBody()->write(json_encode(['error' => 'Database error: ' . $e->getMessage()]));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }

    //- return suitable json answer counting total feedbacked guesses and number of winned guesses - with the code 200
    /* TODO: Compter le total des feedbacks et des victoires, puis retourner la réponse */
    try {
        $totalStmt = $pdo->query('SELECT COUNT(*) FROM guesses WHERE win IS NOT NULL');
        $total = $totalStmt->fetchColumn();

        $winsStmt = $pdo->query('SELECT COUNT(*) FROM guesses WHERE win = 1');
        $wins = $winsStmt->fetchColumn();
    } catch (PDOException $e) {
        $response->getBody()->write(json_encode(['error' => 'Database error: ' . $e->getMessage()]));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }

    $response->getBody()->write(json_encode([
        'total_feedbacked' => (int)$total,
        'total_wins' => (int)$wins
    ]));
    return $response->withStatus(200)->withHeader('Content-Type', 'application/json');
});
