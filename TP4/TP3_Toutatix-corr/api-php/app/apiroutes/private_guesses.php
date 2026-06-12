<?php

require_once __DIR__ . '/../auth/JwtHandler.php';
require_once __DIR__ . '/../auth/Exceptions.php';
require_once __DIR__ . '/../db/DBConnection.php';
require_once __DIR__ . '/../utils/AutoDeleteStream.php';

use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\ResponseInterface as Response;

/**
 * Get History (see documentation)
 */
$app->get('/api/guesses', function( Request $request, Response $response){

    // Do a try catch which try to get user infos from token 
    // (using get_token_infos function which throw exception if token is wrong)
    try
    {
        /* TODO : RÃ©cupÃ©rer les informations de l'utilisateur Ã  partir du token */
        $user = get_token_infos($request);

        try {
            // From DB, get all guesses and return json array with all infos (see swagger api response format)
            // (response code should be 200 if everything is OK)
            /* TODO : RÃ©cupÃ©rer les guesses de l'utilisateur depuis la base de donnÃ©es 
              API response  format = application/json*/

            $sql = "SELECT * FROM guesses";
            $dbconn= new DB\DBConnection();
            $pdo = $dbconn->connect();  

            $stmt = $pdo->prepare("SELECT id, imagepath, guess, win FROM guesses order by id desc");
            $stmt->execute();
            $guesses = $stmt->fetchAll(PDO::FETCH_ASSOC);

            //formatage de la rÃ©ponse
            $result = [];
            foreach ($guesses as $guess) {
                //on convertit l'identifiant en timestamp pour rÃ©cupÃ©rer la date de la prÃ©diction
                $date = date(DATE_RFC2822, (int) ($guess['id'] / 1000));

                $result[] = [
                    "id" => $guess["id"],
                    "date" => $date,  // la date 
                    "imagepath" => $guess["imagepath"],
                    "guess" => $guess["guess"],
                    "win" => $guess["win"] !== null? (int) $guess["win"] : null
                ];
            }

            $response->getBody()->write(json_encode($result));

            //on retourne la rÃ©ponse en format json avec un code 200
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);

        } catch( PDOException $e ) {
            // response : 500 : PDO Error (DB) : Erreur connexion BDD
            $response->getBody()->write('{"success": false, "message": "' . $e->getMessage() . '"}');
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);

        }
    }
    catch (Auth\UnauthenticatedException $e)
    {
        //response : 401 : catch UnauthenticatedException : Authentication Error
        $response->getBody()->write('{"success": false, "message": "' . $e->getMessage() . '"}');
        return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
    }
    catch (Exception $e)
    {
        // Response 500 : Error
        $response->getBody()->write('{"error": {"msg": "' . $e->getMessage() . '"}}');
        return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
    }
 
    
});

/**
 * Download History Images classed by Character (Asterix / Obelix) and good or bad prediction :
 * 
 * ../Images
 *   |__ Asterix
 *       |__ GoodPred
 *       |__ BadPred
 *   |__ Obelix 
 *       |__ GoodPred
 *       |__ BadPred
 * 
 * (Images with no feedback (win == NULL) or with feedback Stalemate (win == 0) are not downloaded)
 */
$app->get('/api/guesses/images', function( Request $request, Response $response){
    //retrieve upload directory from config
    // the zip file will be temparary stored inside $directory root folder
    $directory = $this->get('upload_directory');


    // Do a try catch which try to get user infos from token 
    // (using get_token_infos function which throw exception if token is wrong)
    try
    {
        /* TODO */
        $user = get_token_infos($request);

        try {
            // Browse History entries from DB (table guesses) and add downloadable images as entries in a zip archive
            // You should use createZip Function :)
            //
            // /!\ must produce 2 variable :
            // - $filepath : path to the zip file (ex: /data/uploads/archive.zip)
            // - $filename : file name of the zip file (ex : archive.zip)

            /* TODO */
            $dbConnection= new DB\DBConnection();
            $pdo = $dbConnection->connect();  

            //recuperer les guesses avec un feedback (win == 1 ou win == -1)
            $stmt = $pdo->query("SELECT id, imagepath, guess, win FROM guesses WHERE win IN (1, -1)");
            $guesses = $stmt->fetchAll(PDO::FETCH_ASSOC);

            //preparation des fichiers Ã  zipper
             $filespaths = [];
             $entriesnames = [];

            foreach ($guesses as $guess) { // pour chaque ligne guess de la table{
                $imagePath = $directory . '/' . basename($guess['imagepath']);
                
                if (file_exists($imagePath)) {
                    $filespaths[] = $imagePath;
                    
                    // DÃ©terminer le dossier (GoodPred = win=1, BadPred = win=-1)
                    $folder = ($guess['win'] == 1) ? 'GoodPred' : 'BadPred';
                    $character = $guess['guess'];
                    
                    $entryname = "Images/{$character}/{$folder}/" . basename($guess['imagepath']);
                    $entriesnames[] = $entryname;
                }
            }

            //on crÃ©e le zip
            $zipFileName = $directory . '/guesses_images_' . time() . '.zip';
            createZip($filespaths, $entriesnames, $zipFileName);
            // chemins physiques, chemin internes dans le zip, le zip final

                $filepath = $zipFileName;
                $filename = basename($zipFileName);


            // return the response (code 200) containing the zip file as stream.
            return $response->withHeader('Content-Type', 'application/zip')
                ->withHeader('Content-Disposition', 'attachment; filename=' . $filename)
                ->withHeader('Content-Length', filesize($filepath))
                ->withBody(AutoDeleteStream::createFromFilePath($filepath));
        } 
        catch( PDOException $e ) {
            // response : 500 : PDO Error (DB)
            $response->getBody()->write('{"success": false, "message": "' . $e->getMessage() . '"}');
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);

        }
    }
    catch (Auth\UnauthenticatedException $e)
    {
        //response : 401 : catch UnauthenticatedException : Authentication Error
        $response->getBody()->write('{"success": false, "message": "' . $e->getMessage() . '"}');
        return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
    }
    catch (Exception $e)
    {
        // Response 500 : Error
        $response->getBody()->write('{"error": {"msg": "' . $e->getMessage() . '"}}');
        return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
    }
 
});

/**
 * Delete all entries from History & cleaning upload directory folder (delete file from FileSystem)
 * /!\ This method is authorized only for user with admin flag (Asterix)
 */
$app->delete('/api/guesses', function( Request $request, Response $response){
    //retrieve upload directory from config
    $directory = $this->get('upload_directory');
    
    // Do a try catch which try to get user infos from token 
    // (using get_token_infos function which throw exception if token is wrong)
    try
    {
        //recupere les infos
        $user = get_token_infos($request);

        //retrieve admin field from token user info and if admin => Do All Deletions / else not admin => throw 403 response
        if ($user->isadmin == true || $user->isadmin == 1) {
            
            // Do delete from DB & FileSystem
            /* TODO */
            $dbConnection= new DB\DBConnection();
            $pdo = $dbConnection->connect();

            $stmt = $pdo->query("SELECT imagepath FROM guesses");

            //tableau de tous les chemins d'images
            $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            //supprimer les fichiers du filesystem -> boucle
            foreach ($images as $image) {
                $filepath = $directory . '/' . basename($image['imagepath']);
                if (file_exists($filepath)) {
                    unlink($filepath); //supprime le fichier du disque
                }
            }

            $pdo->exec("DELETE FROM guesses");


            $response->getBody()->write('{"success": true, "message": "All guesses deleted !"}');
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        }
        else{
            $response->getBody()->write('{"success": false, "message": "Access Denied : Not Allowed Operation with user\'s privilege"}');
            return $response->withHeader('Content-Type', 'application/json')->withStatus(403);
        }

    }
    catch (Auth\UnauthenticatedException $e)
    {
        //response : 401 : catch UnauthenticatedException : Authentication Error
        $response->getBody()->write('{"success": false, "message": "' . $e->getMessage() . '"}');
        return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
    }
    catch (Exception $e)
    {
        // Response 500 : Error
        $response->getBody()->write('{"error": {"msg": "' . $e->getMessage() . '"}}');
        return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
    }
});


/**
 * Create Zip : 
 * - $filespaths : array of every files (images paths) to add (ex: /data/uploads/1714995215898.jpg )
 * - $entriesname : array of entries destination path (ex: Images/Obelix/GoodPred/1714995215898.jpg )
 * - out zip file path (ex: /data/uploads/archive.zip)
 */
function createZip($filespaths, $entriesnames, $zipFileName)
{
    // Create instance of ZipArchive. and open the zip folder.
    $zip = new \ZipArchive();
    if ($zip->open($zipFileName, \ZipArchive::CREATE) !== TRUE) {
        exit("cannot open <$zipFileName>\n");
    }

    // Adding every attachments files into the ZIP.
    for ($i = 0; $i < count($filespaths); $i++) {
        $filepath = $filespaths[$i];
        $entryname = $entriesnames[$i];

        $zip->addFile($filepath, $entryname);
    }
    $zip->close();
}


/**
 * Function which parse token, decode user infos from this token and Throws UnauthenticatedException if Autthentication Issue.
 * 
 * The UnauthenticatedException must be catched in the caller and should result to a 401 Http Error
 */
function get_token_infos(Request $request){


    if ($request->hasHeader('Authorization')) {
        list($token) = sscanf($request->getHeaderLine('Authorization'), 'Bearer %s');

        $jwt = new Auth\JwtHandler();
        try
        {
            $data = $jwt->_jwt_decode_data($token);

            return $data;
        }
        catch (Exception $e)
        {
            throw new Auth\UnauthenticatedException("Invalid token : ". $e->getMessage());
        }
        
        
    }
    else{
        throw new Auth\UnauthenticatedException("Unable to find Authorization Header");
    }
}


?>