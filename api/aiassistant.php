<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/local-dialogflow-dispatcher.php';

use Google\Cloud\Dialogflow\V2\Client\SessionsClient;
use Google\Cloud\Dialogflow\V2\DetectIntentRequest;
use Google\Cloud\Dialogflow\V2\QueryInput;
use Google\Cloud\Dialogflow\V2\QueryParameters;
use Google\Cloud\Dialogflow\V2\TextInput;
use Google\Protobuf\Struct;
use Google\Protobuf\Value;

if(function_exists('startSecureSession')){
    startSecureSession();
}elseif(session_status()===PHP_SESSION_NONE){
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

function sendJson(array $data,int $status=200):void{
    http_response_code($status);
    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES
    );
    exit;
}

try{
    $patientId=null;

    if(isset($_SESSION['patient_id'])){
        $patientId=(int)$_SESSION['patient_id'];
    }elseif(isset($_SESSION['user_id'])){
        $patientId=(int)$_SESSION['user_id'];
    }

    if(!$patientId){
        sendJson([
            'success'=>false,
            'message'=>'Please log in as a patient first.'
        ],401);
    }

    // Handle GET or action=get_prompts to return active suggested questions for quick-ask buttons
    if ($_SERVER['REQUEST_METHOD'] === 'GET' || (isset($_GET['action']) && $_GET['action'] === 'get_prompts')) {
        $db = getDB();
        $stmt = $db->query("SELECT id, question_text, category FROM chatbot_prompts WHERE is_active = 1 ORDER BY id ASC");
        $prompts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        sendJson([
            'success' => true,
            'prompts' => $prompts
        ]);
    }

    $rawInput=file_get_contents('php://input');
    $request=json_decode($rawInput,true);

    if(!is_array($request)){
        sendJson([
            'success'=>false,
            'message'=>'Invalid request.'
        ],400);
    }

    // Also support JSON POST request with action: 'get_prompts'
    if (isset($request['action']) && $request['action'] === 'get_prompts') {
        $db = getDB();
        $stmt = $db->query("SELECT id, question_text, category FROM chatbot_prompts WHERE is_active = 1 ORDER BY id ASC");
        $prompts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        sendJson([
            'success' => true,
            'prompts' => $prompts
        ]);
    }

    $message=trim((string)($request['message']??''));
    $latitude=isset($request['latitude'])&&is_numeric($request['latitude'])?(float)$request['latitude']:null;
    $longitude=isset($request['longitude'])&&is_numeric($request['longitude'])?(float)$request['longitude']:null;

    if($message===''){
        sendJson([
            'success'=>false,
            'message'=>'Please enter a message.'
        ],400);
    }

    $projectId='easydocai-bkeh';
    $languageCode='en-US';

    if(
        !isset($_SESSION['easydoc_ai_session_id'])||
        !is_string($_SESSION['easydoc_ai_session_id'])||
        $_SESSION['easydoc_ai_session_id']===''
    ){
        $_SESSION['easydoc_ai_session_id']=
            'patient-'.$patientId.'-'.bin2hex(random_bytes(8));
    }

    $sessionId=$_SESSION['easydoc_ai_session_id'];

    // Check if Google credentials are configured in environment or service account file
    $hasGoogleCredentials = false;
    $credEnv = getenv('GOOGLE_APPLICATION_CREDENTIALS');
    if ($credEnv && file_exists($credEnv)) {
        $hasGoogleCredentials = true;
    }

    // If Google ADC is not explicitly configured, use local dispatcher directly for ultra-fast, 100% reliable responses
    if (!$hasGoogleCredentials) {
        $localResult = dispatchLocalDialogflow($patientId, $message, $latitude, $longitude);
        sendJson([
            'success' => true,
            'message' => $localResult['message'],
            'intent' => $localResult['intent'] ?? ''
        ]);
    }

    // Try Google Cloud Dialogflow if credentials exist
    try {
        $sessionPath=
            SessionsClient::sessionName(
                $projectId,
                $sessionId
            );

        $textInput=new TextInput([
            'text'=>$message,
            'language_code'=>$languageCode
        ]);

        $queryInput=new QueryInput([
            'text'=>$textInput
        ]);

        $payload=new Struct([
            'fields'=>[
                'patient_id'=>new Value([
                    'number_value'=>(float)$patientId
                ]),
                'source'=>new Value([
                    'string_value'=>'easydoc_web'
                ]),
                'role'=>new Value([
                    'string_value'=>'patient'
                ]),
                'latitude'=>new Value([
                    'number_value'=>$latitude??0
                ]),
                'longitude'=>new Value([
                    'number_value'=>$longitude??0
                ])
            ]
        ]);

        $queryParameters=new QueryParameters([
            'payload'=>$payload
        ]);

        $dialogflowRequest=new DetectIntentRequest([
            'session'=>$sessionPath,
            'query_input'=>$queryInput,
            'query_params'=>$queryParameters
        ]);

        $sessionsClient=new SessionsClient();
        $response=$sessionsClient->detectIntent($dialogflowRequest);
        $queryResult=$response->getQueryResult();

        $intentName='';
        if($queryResult->hasIntent()){
            $intentName=$queryResult->getIntent()->getDisplayName();
        }

        $reply=trim((string)$queryResult->getFulfillmentText());

        if($reply===''){
            foreach($queryResult->getFulfillmentMessages() as $messageResponse){
                if(!$messageResponse->hasText()){
                    continue;
                }
                $texts=$messageResponse->getText()->getText();
                if(count($texts)>0){
                    $reply=trim((string)$texts[0]);
                    if($reply!==''){
                        break;
                    }
                }
            }
        }

        $sessionsClient->close();

        if($reply!==''){
            sendJson([
                'success'=>true,
                'message'=>$reply,
                'intent'=>$intentName
            ]);
        }
    } catch (Throwable $dfError) {
        error_log('[EasyDoc AI Dialogflow Fallback] ' . $dfError->getMessage());
        // Fall back to local dispatcher
        $localResult = dispatchLocalDialogflow($patientId, $message, $latitude, $longitude);
        sendJson([
            'success' => true,
            'message' => $localResult['message'],
            'intent' => $localResult['intent'] ?? ''
        ]);
    }

    // Default if reply was empty
    $localResult = dispatchLocalDialogflow($patientId, $message, $latitude, $longitude);
    sendJson([
        'success' => true,
        'message' => $localResult['message'],
        'intent' => $localResult['intent'] ?? ''
    ]);

}catch(Throwable $e){
    error_log(
        '[EasyDoc AI] '.
        date('Y-m-d H:i:s').
        ' | '.
        $e->getFile().
        ':'.
        $e->getLine().
        ' | '.
        $e->getMessage()
    );

    sendJson([
        'success'=>false,
        'message'=>'Sorry, something went wrong while connecting to EasyDoc.'
    ],500);
}
