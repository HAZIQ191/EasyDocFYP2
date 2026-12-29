<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

function jsonResponse(bool $success,string $message,array $extra=[]):void{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge([
        'success'=>$success,
        'message'=>$message
    ],$extra));
    exit;
}

function cleanLocationPart(string $value):string{
    return trim(preg_replace('/\s+/',' ',$value));
}

function locationHash(array $data):string{
    $parts=[
        cleanLocationPart($data['address_line1']??''),
        cleanLocationPart($data['postal_code']??''),
        cleanLocationPart($data['city']??''),
        cleanLocationPart($data['state']??''),
        cleanLocationPart($data['country']??'Malaysia')
    ];
    return hash('sha256',strtolower(implode('|',$parts)));
}

function httpJsonGet(string $url,string $userAgent='EasyDoc/1.0 (FYP clinic location verification)'):array{
    $ch=curl_init($url);
    curl_setopt_array($ch,[
        CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_FOLLOWLOCATION=>true,
        CURLOPT_CONNECTTIMEOUT=>10,
        CURLOPT_TIMEOUT=>20,
        CURLOPT_HTTPHEADER=>[
            'Accept: application/json',
            'User-Agent: '.$userAgent
        ]
    ]);
    $response=curl_exec($ch);
    $httpCode=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
    $curlError=curl_error($ch);
    curl_close($ch);
    if($response===false||$httpCode<200||$httpCode>=300){
        error_log('EasyDoc geocoding error: '.($curlError?:'HTTP '.$httpCode));
        return [];
    }
    $json=json_decode($response,true);
    return is_array($json)?$json:[];
}

function nominatimSearch(string $query):array{
    $params=http_build_query([
        'q'=>$query,
        'format'=>'jsonv2',
        'addressdetails'=>1,
        'limit'=>5,
        'countrycodes'=>'my',
        'dedupe'=>1
    ]);
    return httpJsonGet(
        'https://nominatim.openstreetmap.org/search?'.$params
    );
}

function photonSearch(string $query):array{
    $params=http_build_query([
        'q'=>$query,
        'limit'=>5,
        'lang'=>'en',
        'countrycode'=>'MY',
        'dedupe'=>1
    ]);
    $json=httpJsonGet(
        'https://photon.komoot.io/api/?'.$params,
        'EasyDoc/1.0 (FYP clinic location verification; OpenStreetMap/Photon)'
    );
    return isset($json['features'])&&is_array($json['features'])
        ?$json['features']
        :[];
}

function normalizeLocationText(string $value):string{
    $value=strtolower(trim($value));
    $value=preg_replace('/[^a-z0-9]+/i',' ',$value);
    return trim(preg_replace('/\s+/',' ',$value));
}

function containsLocationPart(string $haystack,string $needle):bool{
    $haystack=normalizeLocationText($haystack);
    $needle=normalizeLocationText($needle);
    if($needle==='')return false;
    if(strpos($haystack,$needle)!==false)return true;
    $words=array_values(array_filter(explode(' ',$needle),fn($word)=>strlen($word)>=3));
    if(!$words)return false;
    $matches=0;
    foreach($words as $word){
        if(strpos($haystack,$word)!==false)$matches++;
    }
    return $matches>=max(1,(int)ceil(count($words)*.6));
}

function candidateFromNominatim(array $result):?array{
    $lat=isset($result['lat'])?(float)$result['lat']:null;
    $lng=isset($result['lon'])?(float)$result['lon']:null;
    if($lat===null||$lng===null||$lat===0||$lng===0)return null;
    if($lat<0||$lat>8||$lng<99||$lng>120)return null;
    return [
        'lat'=>$lat,
        'lng'=>$lng,
        'display_name'=>(string)($result['display_name']??''),
        'place_id'=>(string)($result['place_id']??''),
        'source'=>'Nominatim'
    ];
}

function candidateFromPhoton(array $feature):?array{
    if(!isset($feature['geometry']['coordinates'])||!is_array($feature['geometry']['coordinates']))return null;

    $coordinates=$feature['geometry']['coordinates'];

    if(count($coordinates)<2)return null;

    $lng=(float)$coordinates[0];
    $lat=(float)$coordinates[1];

    if($lat===0||$lng===0||$lat<0||$lat>8||$lng<99||$lng>120)return null;

    $properties=$feature['properties']??[];
    $parts=[];

    foreach(
        ['name','housenumber','street','district','locality','city','postcode','state','country']
        as $key
    ){
        if(
            isset($properties[$key])&&
            trim((string)$properties[$key])!==''
        ){
            $parts[]=(string)$properties[$key];
        }
    }

    return [
        'lat'=>$lat,
        'lng'=>$lng,
        'display_name'=>implode(', ',$parts),
        'place_id'=>isset($properties['osm_id'])?(string)$properties['osm_id']:'',
        'source'=>'Photon'
    ];
}

function scoreLocationCandidate(array $candidate,array $data):int{
    $text=normalizeLocationText($candidate['display_name']??'');
    $score=0;

    $postal=normalizeLocationText($data['postal_code']??'');
    $city=normalizeLocationText($data['city']??'');
    $state=normalizeLocationText($data['state']??'');
    $address1=normalizeLocationText($data['address_line1']??'');

    if($postal!==''&&strpos($text,$postal)!==false)$score+=5;
    if($city!==''&&containsLocationPart($text,$city))$score+=3;
    if($state!==''&&containsLocationPart($text,$state))$score+=2;
    if($address1!==''&&containsLocationPart($text,$address1))$score+=4;

    if(
        preg_match(
            '/\b(\d+[a-z]?)[, ]/i',
            $address1,
            $m
        )
    ){
        if(
            strpos(
                $text,
                normalizeLocationText($m[1])
            )!==false
        ){
            $score+=3;
        }
    }

    return $score;
}

function chooseBestCandidate(array $candidates,array $data):?array{
    $best=null;
    $bestScore=-1;

    foreach($candidates as $candidate){
        $score=scoreLocationCandidate(
            $candidate,
            $data
        );

        if($score>$bestScore){
            $bestScore=$score;
            $best=$candidate;
        }
    }

    return $best&&$bestScore>=5?$best:null;
}

function geocodeClinicAddress(array $data):?array{
    $addressLine1=cleanLocationPart($data['address_line1']??'');
    $postalCode=cleanLocationPart($data['postal_code']??'');
    $city=cleanLocationPart($data['city']??'');
    $state=cleanLocationPart($data['state']??'');
    $country=cleanLocationPart($data['country']??'Malaysia');

    if(
        $addressLine1===''||
        $postalCode===''||
        $city===''||
        $state===''
    ){
        return null;
    }

    $queries=[];

    $fullAddress=$addressLine1;
    $fullAddress.=', '.$postalCode.' '.$city;
    $fullAddress.=', '.$state.', '.$country;

    $queries[]=$fullAddress;
    $queries[]=$addressLine1.', '.$postalCode.' '.$city.', '.$state.', '.$country;
    $queries[]=$addressLine1.' '.$postalCode.' '.$city.' '.$state.' '.$country;

    foreach($queries as $index=>$query){

        if($index>0){
            usleep(1100000);
        }

        $candidates=[];

        foreach(
            nominatimSearch($query)
            as $result
        ){
            $candidate=
                candidateFromNominatim($result);

            if($candidate){
                $candidates[]=$candidate;
            }
        }

        $best=
            chooseBestCandidate(
                $candidates,
                $data
            );

        if($best){
            return $best;
        }
    }

    usleep(1100000);

    foreach($queries as $index=>$query){

        if($index>0){
            usleep(1100000);
        }

        $candidates=[];

        foreach(
            photonSearch($query)
            as $feature
        ){
            $candidate=
                candidateFromPhoton($feature);

            if($candidate){
                $candidates[]=$candidate;
            }
        }

        $best=
            chooseBestCandidate(
                $candidates,
                $data
            );

        if($best){
            return $best;
        }
    }

    return null;
}

/* VERIFY LOCATION BEFORE REGISTRATION */
if(
    $_SERVER['REQUEST_METHOD']==='POST'&&
    ($_POST['action']??'')==='verify_location'
){
    $locationData=[
        'address_line1'=>$_POST['address_line1']??'',
        'postal_code'=>$_POST['postal_code']??'',
        'city'=>$_POST['city']??'',
        'state'=>$_POST['state']??'',
        'country'=>$_POST['country']??'Malaysia'
    ];

    $addressLine1=
        cleanLocationPart(
            $locationData['address_line1']
        );

    $postalCode=
        cleanLocationPart(
            $locationData['postal_code']
        );

    $city=
        cleanLocationPart(
            $locationData['city']
        );

    $state=
        cleanLocationPart(
            $locationData['state']
        );

    if(
        $addressLine1===''||
        $postalCode===''||
        $city===''||
        $state===''
    ){
        jsonResponse(
            false,
            'Please complete Clinic Address, Postal Code, City and State.'
        );
    }

    if(
        !preg_match(
            '/^\d{5}$/',
            $postalCode
        )
    ){
        jsonResponse(
            false,
            'Please enter a valid 5-digit postal code.'
        );
    }

    if(!function_exists('curl_init')){
        jsonResponse(
            false,
            'Location verification is unavailable because PHP cURL is not enabled.'
        );
    }

    $lastRequest=
        (float)(
            $_SESSION['last_geocode_request']??0
        );

    $wait=
        1.05-
        (
            microtime(true)-
            $lastRequest
        );

    if($wait>0){
        usleep(
            (int)(
                $wait*1000000
            )
        );
    }

    $result=
        geocodeClinicAddress(
            $locationData
        );

    $_SESSION['last_geocode_request']=
        microtime(true);

    if(!$result){
        unset(
            $_SESSION['verified_clinic_location'],
            $_SESSION['verified_clinic_kkm']
        );

        jsonResponse(
            false,
            'We could not verify this address. Please check the street address, postal code, city and state and try again.'
        );
    }

    $hash=
        locationHash(
            $locationData
        );

    $_SESSION['verified_clinic_location']=[
        'hash'=>$hash,
        'lat'=>$result['lat'],
        'lng'=>$result['lng'],
        'display_name'=>$result['display_name'],
        'place_id'=>$result['place_id']
    ];

    jsonResponse(
        true,
        'Location verified successfully.',
        [
            'lat'=>$result['lat'],
            'lng'=>$result['lng'],
            'display_name'=>$result['display_name']
        ]
    );
}

if($_SERVER['REQUEST_METHOD']==='POST'){

    $name=
        trim(
            $_POST['full_name']??''
        );

    $email=
        trim(
            $_POST['email']??''
        );

    $phone=
        trim(
            $_POST['phone']??''
        );

    $addressLine1=
        cleanLocationPart(
            $_POST['address_line1']??''
        );

    $postalCode=
        cleanLocationPart(
            $_POST['postal_code']??''
        );

    $city=
        cleanLocationPart(
            $_POST['city']??''
        );

    $state=
        cleanLocationPart(
            $_POST['state']??''
        );

    $country=
        cleanLocationPart(
            $_POST['country']??'Malaysia'
        );

    $openTime=
        trim(
            $_POST['open_time']??''
        );

    $closeTime=
        trim(
            $_POST['close_time']??''
        );

    $password=
        $_POST['password']??'';

    $selectedServices=
        $_POST['services']??[];

    if(!is_array($selectedServices)){
        $selectedServices=[];
    }

    $serviceDurations=[
        'Dental Crown(s) & Bridge(s)'=>120,
        'Acrylic & Flexible Denture(s)'=>120,
        'Composite Filling & Direct Veneers'=>90,
        'Braces'=>60,
        'Clear Aligner & Invisalign'=>60,
        'Consultation & Check-up'=>30,
        'Root Canal Treatment'=>120,
        'Dental Teeth Whitening'=>90,
        'Wisdom Tooth Removal'=>90,
        'Dental Implant'=>180,
        '3D Digital X-Rays'=>30,
        'Bruxism & Sport Mouth Guards'=>60
    ];

    $selectedServices=
        array_values(
            array_intersect(
                $selectedServices,
                array_keys(
                    $serviceDurations
                )
            )
        );

    $imageName=null;
    $mohAttachmentName=null;
    $operatingHours=null;

    /* Optional MOH document upload */
    if(
        isset($_FILES['moh_document'])&&
        isset($_FILES['moh_document']['name'])&&
        $_FILES['moh_document']['error']!==UPLOAD_ERR_NO_FILE
    ){
        $mohError=$_FILES['moh_document']['error'];

        if($mohError!==UPLOAD_ERR_OK){
            jsonResponse(
                false,
                'The MOH document could not be uploaded. Please try again.'
            );
        }

        if(($_FILES['moh_document']['size']??0)>5*1024*1024){
            jsonResponse(
                false,
                'The MOH document must be 5 MB or smaller.'
            );
        }

        $mohExtension=
            strtolower(
                pathinfo(
                    $_FILES['moh_document']['name'],
                    PATHINFO_EXTENSION
                )
            );

        $allowedMohExtensions=[
            'pdf',
            'jpg',
            'jpeg',
            'png'
        ];

        if(!in_array($mohExtension,$allowedMohExtensions,true)){
            jsonResponse(
                false,
                'Please upload a PDF, JPG or PNG MOH document.'
            );
        }
    }

    /* Collect clinic photos: 1–3 required, name="images[]" */
    $uploadedImages=[];

    if(
        isset($_FILES['images'])&&
        isset($_FILES['images']['name'])&&
        is_array($_FILES['images']['name'])
    ){
        foreach($_FILES['images']['name'] as $idx=>$fname){

            $err=$_FILES['images']['error'][$idx]??UPLOAD_ERR_NO_FILE;

            if($err===UPLOAD_ERR_NO_FILE){
                continue;
            }

            if($err!==UPLOAD_ERR_OK){
                jsonResponse(
                    false,
                    'One of the clinic photos failed to upload. Please try again.'
                );
            }

            $uploadedImages[]=[
                'name'=>$fname,
                'tmp_name'=>$_FILES['images']['tmp_name'][$idx]
            ];
        }
    }

    if(count($uploadedImages)<1){
        jsonResponse(
            false,
            'Please upload at least 1 clinic photo.'
        );
    }

    if(count($uploadedImages)>3){
        jsonResponse(
            false,
            'You can upload a maximum of 3 clinic photos.'
        );
    }

    $allowedImageExt=['jpg','jpeg','png','webp'];

    foreach($uploadedImages as $img){

        $ext=
            strtolower(
                pathinfo(
                    $img['name'],
                    PATHINFO_EXTENSION
                )
            );

        if(!in_array($ext,$allowedImageExt,true)){
            jsonResponse(
                false,
                'Please upload JPG, PNG or WEBP images only.'
            );
        }
    }

    $fullAddress=$addressLine1;
    $fullAddress.=', '.$postalCode.' '.$city;
    $fullAddress.=', '.$state.', '.$country;

    if($openTime&&$closeTime){
        $operatingHours=
            date(
                'g:i A',
                strtotime($openTime)
            ).
            ' - '.
            date(
                'g:i A',
                strtotime($closeTime)
            );
    }

    if(
        !$name||
        !$email||
        !$addressLine1||
        !$postalCode||
        !$city||
        !$state||
        !$password
    ){
        jsonResponse(
            false,
            'Please fill in all required fields.'
        );
    }

    if(
        !preg_match(
            '/^\d{5}$/',
            $postalCode
        )
    ){
        jsonResponse(
            false,
            'Please enter a valid 5-digit postal code.'
        );
    }

    if(
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ){
        jsonResponse(
            false,
            'Invalid email address.'
        );
    }

    if(strlen($password)<8){
        jsonResponse(
            false,
            'Password must be at least 8 characters.'
        );
    }

    $locationData=[
        'address_line1'=>$addressLine1,
        'postal_code'=>$postalCode,
        'city'=>$city,
        'state'=>$state,
        'country'=>$country
    ];

    $locationHash=
        locationHash(
            $locationData
        );

    $verifiedLocation=
        $_SESSION['verified_clinic_location']??null;

    if(
        !$verifiedLocation||
        !isset(
            $verifiedLocation['hash'],
            $verifiedLocation['lat'],
            $verifiedLocation['lng']
        )||
        !hash_equals(
            $verifiedLocation['hash'],
            $locationHash
        )
    ){
        jsonResponse(
            false,
            'Please verify your clinic address before creating the account.'
        );
    }

    $lat=
        (float)$verifiedLocation['lat'];

    $lng=
        (float)$verifiedLocation['lng'];

    try{

        $db=getDB();
        $db->beginTransaction();

        $check=
            $db->prepare(
                'SELECT id FROM clinics WHERE email=? LIMIT 1'
            );

        $check->execute([
            $email
        ]);

        if($check->fetch()){

            $db->rollBack();

            jsonResponse(
                false,
                'Email already exists.'
            );
        }

        $uploadDir=
            __DIR__.'/../uploads/clinics/';

        if(!is_dir($uploadDir)){
            mkdir(
                $uploadDir,
                0777,
                true
            );
        }

        $savedImageNames=[];

        foreach($uploadedImages as $img){

            $ext=
                strtolower(
                    pathinfo(
                        $img['name'],
                        PATHINFO_EXTENSION
                    )
                );

            $newImageName=
                time().
                '_'.
                uniqid().
                '.'.
                $ext;

            if(
                !move_uploaded_file(
                    $img['tmp_name'],
                    $uploadDir.$newImageName
                )
            ){

                $db->rollBack();

                jsonResponse(
                    false,
                    'One or more clinic photos could not be uploaded.'
                );
            }

            $savedImageNames[]=$newImageName;
        }

        if(
            isset($_FILES['moh_document'])&&
            isset($_FILES['moh_document']['name'])&&
            $_FILES['moh_document']['error']===UPLOAD_ERR_OK
        ){
            $mohExtension=
                strtolower(
                    pathinfo(
                        $_FILES['moh_document']['name'],
                        PATHINFO_EXTENSION
                    )
                );

            $mohAttachmentName=
                time().
                '_'.
                uniqid().
                '.'.
                $mohExtension;

            $mohUploadDir=
                __DIR__.'/../uploads/clinics/moh/';

            if(!is_dir($mohUploadDir)){
                mkdir(
                    $mohUploadDir,
                    0777,
                    true
                );
            }

            if(
                !move_uploaded_file(
                    $_FILES['moh_document']['tmp_name'],
                    $mohUploadDir.$mohAttachmentName
                )
            ){
                $db->rollBack();

                jsonResponse(
                    false,
                    'The MOH document could not be saved. Please try again.'
                );
            }
        }

        // First photo becomes the cover image shown on clinic cards / map pins
        $imageName=$savedImageNames[0];

        $hash=
            password_hash(
                $password,
                PASSWORD_DEFAULT
            );

        $specialty=
            implode(
                ', ',
                $selectedServices
            );

        $stmt=
            $db->prepare(
                'INSERT INTO clinics(name,email,phone,address,city,state,lat,lng,operating_hours,password_hash,image,specialty,moh_attachment) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );

        $stmt->execute([
            $name,
            $email,
            $phone?:null,
            $fullAddress,
            $city,
            $state,
            $lat,
            $lng,
            $operatingHours,
            $hash,
            $imageName,
            $specialty,
            $mohAttachmentName
        ]);

        $clinicId=
            (int)$db->lastInsertId();

        $imageInsertStmt=
            $db->prepare(
                'INSERT INTO clinic_images(clinic_id,image,sort_order) VALUES(?,?,?)'
            );

        foreach($savedImageNames as $sortOrder=>$savedImageName){

            $imageInsertStmt->execute([
                $clinicId,
                $savedImageName,
                $sortOrder
            ]);
        }

        if(!empty($selectedServices)){

            $serviceStmt=
                $db->prepare(
                    'INSERT INTO clinic_services(clinic_id,service_name,duration_minutes) VALUES(?,?,?)'
                );

            foreach(
                $selectedServices
                as $serviceName
            ){

                $serviceStmt->execute([
                    $clinicId,
                    $serviceName,
                    $serviceDurations[$serviceName]
                ]);
            }
        }

        $db->commit();

        unset(
            $_SESSION['verified_clinic_location']
        );

        jsonResponse(
            true,
            'Clinic account created successfully!'
        );

    }catch(Throwable $e){

        if(
            isset($db)&&
            $db instanceof PDO&&
            $db->inTransaction()
        ){
            $db->rollBack();
        }

        if(!empty($imageName)){

            $imagePath=
                __DIR__.
                '/../uploads/clinics/'.
                $imageName;

            if(is_file($imagePath)){
                @unlink($imagePath);
            }
        }

        if(!empty($mohAttachmentName)){

            $mohAttachmentPath=
                __DIR__.
                '/../uploads/clinics/moh/'.
                $mohAttachmentName;

            if(is_file($mohAttachmentPath)){
                @unlink($mohAttachmentPath);
            }
        }

        error_log(
            'clinicregister error: '.
            $e->getMessage()
        );

        jsonResponse(
            false,
            'Server error. Please try again.'
        );
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta
    name="viewport"
    content="width=device-width,initial-scale=1.0"
>
<title>Clinic Register - EasyDoc</title>

<style>
:root{
    --teal:#0A7B6C;
    --teal-mid:#0D9E8A;
    --teal-dark:#075E52;
    --teal-light:#E6F7F4;
    --teal-lighter:#F4FBF9;
    --ink:#0F172A;
    --muted:#64748B;
    --border:#DBE5E1;
    --white:#FFFFFF;
    --danger:#DC2626;
    --radius-lg:16px;
    --radius-md:12px;
    --radius-sm:9px;
    --shadow-card:0 20px 50px -12px rgba(15,23,42,.12);
    --shadow-soft:0 1px 2px rgba(15,23,42,.04);
}

*{
    box-sizing:border-box;
}

body{
    margin:0;
    min-height:100vh;
    font-family:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;
    color:var(--ink);
    background:
        radial-gradient(
            1000px 480px at 12% -8%,
            var(--teal-light) 0%,
            transparent 60%
        ),
        radial-gradient(
            900px 420px at 108% 8%,
            #EAF6F3 0%,
            transparent 55%
        ),
        #FAFCFB;
}

button,
input,
select,
textarea{
    font:inherit;
}

.clinic-reg-wrapper{
    min-height:100vh;
    padding:36px 20px 56px;
}

.clinic-reg-brand{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    margin-bottom:26px;
}

.clinic-reg-brand-icon{
    width:34px;
    height:34px;
    border-radius:10px;
    background:linear-gradient(
        135deg,
        var(--teal-mid),
        var(--teal-dark)
    );
    display:flex;
    align-items:center;
    justify-content:center;
    box-shadow:0 6px 16px rgba(10,123,108,.25);
}

.clinic-reg-brand-icon svg{
    width:17px;
    height:17px;
    fill:#fff;
}

.clinic-reg-brand-text{
    font-size:16px;
    font-weight:700;
    letter-spacing:-.01em;
}

.clinic-reg-brand-text span{
    margin-left:4px;
    font-size:9.5px;
    color:var(--teal-mid);
    font-weight:700;
    letter-spacing:.08em;
    text-transform:uppercase;
    vertical-align:super;
}

.clinic-reg-card{
    width:100%;
    max-width:680px;
    margin:0 auto;
    padding:40px 44px 32px;
    background:var(--white);
    border:1px solid var(--border);
    border-radius:var(--radius-lg);
    box-shadow:var(--shadow-card);
}

.clinic-reg-title{
    text-align:center;
    margin:0;
    font-size:24px;
    font-weight:700;
    letter-spacing:-.02em;
}

.clinic-reg-sub{
    margin:6px 0 32px;
    text-align:center;
    color:var(--muted);
    font-size:13.5px;
}

.register-content{
    display:flex;
    flex-direction:column;
    gap:30px;
}

.stepper{
    position:relative;
    display:flex;
    justify-content:space-between;
    padding:0 2px;
}

.stepper-line{
    position:absolute;
    left:34px;
    right:34px;
    top:17px;
    height:2px;
    background:var(--border);
    z-index:0;
}

.stepper-line-fill{
    position:absolute;
    left:34px;
    top:17px;
    height:2px;
    background:var(--teal);
    z-index:1;
    width:0%;
    transition:width .25s ease;
}

.step{
    position:relative;
    z-index:2;
    display:flex;
    flex-direction:column;
    align-items:center;
    gap:8px;
    flex:1;
    cursor:pointer;
}

.step-number{
    width:34px;
    height:34px;
    flex:0 0 34px;
    border-radius:50%;
    border:2px solid var(--border);
    background:#fff;
    color:#94A3A0;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:12.5px;
    font-weight:700;
    transition:.2s ease;
}

.step-name{
    font-size:11px;
    font-weight:600;
    color:#94A3A0;
    line-height:1.25;
    text-align:center;
    max-width:88px;
    transition:.2s ease;
}

.step.active .step-number{
    border-color:var(--teal);
    background:var(--teal);
    color:#fff;
    box-shadow:0 0 0 5px var(--teal-light);
}

.step.active .step-name{
    color:var(--ink);
}

.step.completed .step-number{
    border-color:var(--teal);
    background:var(--teal-light);
    color:transparent;
    position:relative;
}

.step.completed .step-number::after{
    content:'✓';
    position:absolute;
    inset:0;
    display:flex;
    align-items:center;
    justify-content:center;
    color:var(--teal);
    font-size:14px;
    font-weight:700;
}

.step.completed .step-name{
    color:var(--teal-dark);
}

.form-panel{
    min-height:360px;
}

.form-step{
    display:none;
}

.form-step.active{
    display:block;
    animation:step-in .25s ease;
}

@keyframes step-in{
    from{
        opacity:0;
        transform:translateY(6px);
    }
    to{
        opacity:1;
        transform:translateY(0);
    }
}

.form-step-title{
    margin:0 0 4px;
    font-size:18px;
    font-weight:700;
    letter-spacing:-.01em;
}

.form-step-sub{
    margin:0 0 24px;
    font-size:13px;
    color:var(--muted);
}

.fields{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:18px;
}

.field{
    min-width:0;
}

.field.full{
    grid-column:1/-1;
}

.field label{
    display:block;
    margin-bottom:7px;
    font-size:12.5px;
    font-weight:600;
    color:var(--ink);
}

.required{
    color:var(--teal);
}

.input,
.select,
.textarea{
    width:100%;
    border:1px solid var(--border);
    border-radius:var(--radius-sm);
    background:#fff;
    color:var(--ink);
    transition:.15s ease;
    box-shadow:var(--shadow-soft);
}

.input,
.select{
    height:42px;
    padding:0 13px;
}

.textarea{
    min-height:100px;
    padding:11px 13px;
    resize:vertical;
}

.input::placeholder,
.textarea::placeholder{
    color:#AEB9C4;
}

.input:hover,
.select:hover,
.textarea:hover{
    border-color:#C7D6D1;
}

.input:focus,
.select:focus,
.textarea:focus{
    outline:none;
    border-color:var(--teal);
    box-shadow:0 0 0 3px var(--teal-light);
}

.service-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:8px;
}

.service-item{
    display:flex;
    align-items:center;
    gap:9px;
    min-height:44px;
    padding:0 12px;
    border:1px solid var(--border);
    border-radius:var(--radius-sm);
    background:#fff;
    cursor:pointer;
    font-size:12.5px;
    font-weight:500;
    transition:.15s ease;
}

.service-item:hover{
    border-color:var(--teal-mid);
    background:var(--teal-lighter);
}

.service-item:has(input:checked){
    border-color:var(--teal);
    background:var(--teal-lighter);
    box-shadow:0 0 0 3px var(--teal-light);
    color:var(--teal-dark);
    font-weight:600;
}

.service-item input{
    accent-color:var(--teal);
    width:15px;
    height:15px;
    flex:0 0 15px;
}

.other-service{
    margin-top:12px;
}

.hours-row{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px;
}

.time-box label{
    display:block;
    margin-bottom:7px;
    font-size:12.5px;
    font-weight:600;
}

.time-input{
    width:100%;
    height:42px;
    padding:0 12px;
    border:1px solid var(--border);
    border-radius:var(--radius-sm);
    background:#fff;
    box-shadow:var(--shadow-soft);
    transition:.15s ease;
}

.time-input:hover{
    border-color:#C7D6D1;
}

.time-input:focus{
    outline:none;
    border-color:var(--teal);
    box-shadow:0 0 0 3px var(--teal-light);
}

.image-upload{
    margin-top:24px;
}

.clinic-upload-label{
    display:block;
    margin-bottom:7px;
    font-size:12.5px;
    font-weight:600;
    color:var(--ink);
}

.image-preview{
    width:100%;
    height:168px;
    border:1.5px dashed var(--border);
    border-radius:var(--radius-md);
    background:var(--teal-lighter);
    display:flex;
    align-items:center;
    justify-content:center;
    overflow:hidden;
    cursor:pointer;
    transition:.15s ease;
}

.image-preview:hover{
    border-color:var(--teal-mid);
    background:#EEFAF7;
}

#previewImage{
    width:100%;
    height:100%;
    object-fit:cover;
    display:none;
}

.upload-placeholder{
    text-align:center;
    padding:0 20px;
}

.upload-icon{
    width:38px;
    height:38px;
    margin:0 auto 10px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#fff;
    border:1px solid var(--border);
    color:var(--teal);
    font-size:19px;
    font-weight:400;
}

.upload-title{
    font-size:13px;
    font-weight:700;
}

.upload-sub{
    margin-top:4px;
    font-size:11px;
    color:var(--muted);
}

.clinic-photo-grid{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:12px;
}

.photo-slot{
    position:relative;
    width:100%;
    aspect-ratio:4/3;
    border:1.5px dashed var(--border);
    border-radius:var(--radius-md);
    background:var(--teal-lighter);
    display:flex;
    align-items:center;
    justify-content:center;
    overflow:hidden;
    cursor:pointer;
    transition:.15s ease;
}

.photo-slot:hover{
    border-color:var(--teal-mid);
    background:#EEFAF7;
}

.photo-slot img{
    width:100%;
    height:100%;
    object-fit:cover;
    display:none;
}

.photo-slot.has-image{
    border-style:solid;
    border-color:var(--teal-mid);
}

.photo-slot-placeholder{
    text-align:center;
    padding:0 8px;
}

.photo-remove{
    position:absolute;
    top:6px;
    right:6px;
    width:22px;
    height:22px;
    border-radius:50%;
    border:none;
    background:rgba(0,0,0,.55);
    color:#fff;
    font-size:14px;
    line-height:1;
    cursor:pointer;
    display:flex;
    align-items:center;
    justify-content:center;
}

.photo-remove:hover{
    background:rgba(0,0,0,.75);
}


.moh-box{
    margin-top:22px;
    padding:16px;
    border:1px solid var(--border);
    border-radius:12px;
    background:#FBFEFD;
}

.moh-label-row{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    margin-bottom:7px;
}

.moh-label-row label{
    font-size:12.5px;
    font-weight:600;
}

.moh-hint{
    color:var(--muted);
    font-size:11px;
}

.moh-input-row{
    width:100%;
}

.moh-file-input{
    display:flex;
    align-items:center;
    padding:7px 10px;
    height:42px;
    line-height:1;
    cursor:pointer;
}

.moh-file-input::file-selector-button{
    margin-right:10px;
    padding:7px 12px;
    height:100%;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    vertical-align:middle;
    border:1px solid var(--border);
    border-radius:7px;
    background:#fff;
    color:var(--ink);
    font:inherit;
    font-size:12px;
    line-height:1;
    cursor:pointer;
}

.moh-file-input::file-selector-button:hover{
    border-color:var(--teal);
}

.moh-status{
    display:flex;
    align-items:flex-start;
    gap:10px;
    margin-top:12px;
    padding:11px 12px;
    border:1px solid #DBE5E1;
    border-radius:10px;
    background:#F8FBFA;
}

.moh-status-icon{
    width:28px;
    height:28px;
    flex:0 0 28px;
    border-radius:8px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#E6F7F4;
    color:var(--teal-dark);
    font-weight:800;
}

.moh-status-title{
    font-size:12px;
    font-weight:700;
    color:var(--ink);
}

.moh-status-text{
    margin-top:3px;
    font-size:11px;
    line-height:1.45;
    color:var(--muted);
}

.moh-status.success{
    border-color:#BBF7D0;
    background:#F0FDF4;
}

.moh-status.success .moh-status-icon{
    background:#DCFCE7;
    color:#166534;
}

.moh-status.success .moh-status-title{
    color:#166534;
}

.moh-status.error{
    border-color:#FECACA;
    background:#FEF2F2;
}

.moh-status.error .moh-status-icon{
    background:#FEE2E2;
    color:#B91C1C;
}

.moh-status.error .moh-status-title{
    color:#B91C1C;
}

@media(max-width:640px){
    .clinic-photo-grid{grid-template-columns:1fr;}
}

.form-footer{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    margin-top:30px;
    padding-top:42px;
    border-top:1px solid var(--border);
}

.back-link{
    color:var(--muted);
    text-decoration:none;
    font-size:13px;
    font-weight:600;
    transition:.15s ease;
}

.back-link:hover{
    color:var(--teal-dark);
}

.step-buttons{
    display:flex;
    justify-content:flex-end;
    gap:10px;
}

.btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    height:42px;
    min-width:104px;
    padding:0 20px;
    border:none;
    border-radius:var(--radius-sm);
    cursor:pointer;
    font-size:13px;
    font-weight:700;
    line-height:1;
    transition:.15s ease;
}

.btn-secondary{
    border:1px solid var(--border);
    background:#fff;
    color:var(--ink);
}

.btn-secondary:hover{
    border-color:var(--teal);
    color:var(--teal);
}

.btn-primary{
    background:var(--teal);
    color:#fff;
    box-shadow:0 8px 20px -6px rgba(10,123,108,.45);
}

.btn-primary:hover{
    background:var(--teal-dark);
    transform:translateY(-1px);
}

.btn-primary:active{
    transform:translateY(0);
}

.btn-primary:disabled{
    opacity:.6;
    cursor:not-allowed;
    transform:none;
    box-shadow:none;
}

.form-message{
    min-height:20px;
    margin-top:14px;
    text-align:right;
    font-size:13px;
    font-weight:600;
}

.form-message.error{
    color:var(--danger);
}

.form-message.success{
    color:var(--teal-dark);
}

.location-status{
    display:flex;
    align-items:flex-start;
    gap:11px;
    margin-top:20px;
    padding:13px 14px;
    border:1px solid #DBE5E1;
    border-radius:12px;
    background:#F8FBFA;
}

.location-status-icon{
    width:32px;
    height:32px;
    flex:0 0 32px;
    border-radius:9px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#E6F7F4;
    color:#0A7B6C;
    font-weight:700;
}

.location-status-content{
    min-width:0;
}

.location-status-title{
    font-size:12.5px;
    font-weight:700;
    color:#0F172A;
}

.location-status-text{
    margin-top:3px;
    font-size:11.5px;
    line-height:1.5;
    color:#64748B;
}

.location-status.verifying{
    border-color:#BBD8D1;
    background:#F4FBF9;
}

.location-status.success{
    border-color:#BBF7D0;
    background:#F0FDF4;
}

.location-status.success .location-status-icon{
    background:#DCFCE7;
    color:#166534;
}

.location-status.success .location-status-title{
    color:#166534;
}

.location-status.error{
    border-color:#FECACA;
    background:#FEF2F2;
}

.location-status.error .location-status-icon{
    background:#FEE2E2;
    color:#B91C1C;
}

.location-status.error .location-status-title{
    color:#B91C1C;
}

.location-result{
    display:none;
    margin-top:10px;
    padding:12px 14px;
    border-radius:11px;
    background:#F0FDF4;
    border:1px solid #DCFCE7;
}

.location-result.show{
    display:block;
}

.location-result-title{
    font-size:11px;
    font-weight:800;
    color:#166534;
    text-transform:uppercase;
    letter-spacing:.03em;
}

.location-result-address{
    margin-top:4px;
    font-size:12px;
    line-height:1.5;
    color:#365B52;
}

@media(max-width:700px){

    .clinic-reg-wrapper{
        padding:20px 12px 32px;
    }

    .clinic-reg-card{
        padding:26px 18px 22px;
        border-radius:var(--radius-md);
    }

    .clinic-reg-title{
        font-size:20px;
    }

    .clinic-reg-sub{
        margin-bottom:24px;
    }

    .step-name{
        display:none;
    }

    .stepper-line,
    .stepper-line-fill{
        left:17px;
        right:17px;
    }

    .fields,
    .service-grid,
    .hours-row{
        grid-template-columns:1fr;
    }

    .field.full{
        grid-column:auto;
    }

    .form-footer{
        flex-direction:column;
        align-items:stretch;
        gap:14px;
    }

    .step-buttons{
        width:100%;
    }

    .btn{
        flex:1;
    }

    .form-message{
        text-align:center;
    }
}
</style>
</head>

<body>

<div class="clinic-reg-wrapper">

    <div class="clinic-reg-brand">

        <div class="clinic-reg-brand-icon">
            <svg viewBox="0 0 24 24">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14H9V8h2v8zm4 0h-2V8h2v8z"/>
            </svg>
        </div>

        <div class="clinic-reg-brand-text">
            EasyDoc <span>Dental</span>
        </div>

    </div>

    <div class="clinic-reg-card">

        <h1 class="clinic-reg-title">
            Register Clinic
        </h1>

        <p class="clinic-reg-sub">
            Create your EasyDoc clinic account
        </p>

        <form id="clinicForm">

            <div class="register-content">

                <!-- STEPPER -->

                <div class="stepper">

                    <div class="stepper-line"></div>

                    <div
                        class="stepper-line-fill"
                        id="stepperFill"
                    ></div>

                    <div
                        class="step active"
                        data-step="1"
                    >
                        <div class="step-number">
                            1
                        </div>

                        <div class="step-name">
                            Clinic Information
                        </div>
                    </div>

                    <div
                        class="step"
                        data-step="2"
                    >
                        <div class="step-number">
                            2
                        </div>

                        <div class="step-name">
                            Location
                        </div>
                    </div>

                    <div
                        class="step"
                        data-step="3"
                    >
                        <div class="step-number">
                            3
                        </div>

                        <div class="step-name">
                            Services
                        </div>
                    </div>

                    <div
                        class="step"
                        data-step="4"
                    >
                        <div class="step-number">
                            4
                        </div>

                        <div class="step-name">
                            Operating Hours
                        </div>
                    </div>

                    <div
                        class="step"
                        data-step="5"
                    >
                        <div class="step-number">
                            5
                        </div>

                        <div class="step-name">
                            Account
                        </div>
                    </div>

                </div>

                <!-- FORM PANEL -->

                <div class="form-panel">

                    <!-- STEP 1 -->

                    <div
                        class="form-step active"
                        data-step-content="1"
                    >

                        <h2 class="form-step-title">
                            Clinic Information
                        </h2>

                        <p class="form-step-sub">
                            Tell patients a little about your clinic.
                        </p>

                        <div class="fields">

                            <div class="field">

                                <label>
                                    Clinic Name
                                    <span class="required">*</span>
                                </label>

                                <input
                                    type="text"
                                    id="clinicName"
                                    class="input"
                                    placeholder=""
                                    required
                                >

                            </div>

                            <div class="field">

                                <label>
                                    Phone
                                </label>

                                <input
                                    type="text"
                                    id="clinicPhone"
                                    class="input"
                                    placeholder=""
                                >

                            </div>

                        </div>

                    <div class="moh-box">

                        <div class="moh-label-row">

                            <label>
                                MOH Document
                            </label>

                            <span class="moh-hint">
                                PDF, JPG or PNG · Max 5 MB
                            </span>

                        </div>

                        <div class="moh-input-row">

                            <input
                                type="file"
                                id="mohDocument"
                                name="moh_document"
                                class="input moh-file-input"
                                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                            >

                        </div>

                        <div class="moh-status" id="mohStatus" aria-live="polite">

                            <div class="moh-status-icon" id="mohStatusIcon">
                                i
                            </div>

                            <div>

                                <div class="moh-status-title" id="mohStatusTitle">
                                    No MOH document uploaded
                                </div>

                                <div class="moh-status-text" id="mohStatusText">
                                    You may upload the MOH document now, or continue without it.
                                </div>

                            </div>

                        </div>

                    </div>

                    </div>

                    <!-- STEP 2 -->

                    <div
                        class="form-step"
                        data-step-content="2"
                    >

                        <h2 class="form-step-title">
                            Clinic Location
                        </h2>

                        <p class="form-step-sub">
                            Enter the clinic's full street address so EasyDoc can verify its real map location.
                        </p>

                        <div class="fields">

                            <div class="field full">

                                <label>
                                    Clinic Address
                                    <span class="required">*</span>
                                </label>

                                <input
                                    type="text"
                                    id="addressLine1"
                                    class="input"
                                    placeholder=""
                                    required
                                >

                            </div>

                            <div class="field">

                                <label>
                                    Postal Code
                                    <span class="required">*</span>
                                </label>

                                <input
                                    type="text"
                                    id="postalCode"
                                    class="input"
                                    inputmode="numeric"
                                    maxlength="5"
                                    placeholder=""
                                    required
                                >

                            </div>

                            <div class="field">

                                <label>
                                    City
                                    <span class="required">*</span>
                                </label>

                                <input
                                    type="text"
                                    id="clinicCity"
                                    class="input"
                                    placeholder=""
                                    required
                                >

                            </div>

                            <div class="field">

                                <label>
                                    State
                                    <span class="required">*</span>
                                </label>

                                <select
                                    id="clinicState"
                                    class="select"
                                    required
                                >

                                    <option value="">
                                        Select State
                                    </option>

                                    <option value="Johor">
                                        Johor
                                    </option>

                                    <option value="Kedah">
                                        Kedah
                                    </option>

                                    <option value="Kelantan">
                                        Kelantan
                                    </option>

                                    <option value="Melaka">
                                        Melaka
                                    </option>

                                    <option value="Negeri Sembilan">
                                        Negeri Sembilan
                                    </option>

                                    <option value="Pahang">
                                        Pahang
                                    </option>

                                    <option value="Perak">
                                        Perak
                                    </option>

                                    <option value="Perlis">
                                        Perlis
                                    </option>

                                    <option value="Pulau Pinang">
                                        Pulau Pinang
                                    </option>

                                    <option value="Sabah">
                                        Sabah
                                    </option>

                                    <option value="Sarawak">
                                        Sarawak
                                    </option>

                                    <option value="Selangor">
                                        Selangor
                                    </option>

                                    <option value="Terengganu">
                                        Terengganu
                                    </option>

                                    <option value="Kuala Lumpur">
                                        Kuala Lumpur
                                    </option>

                                    <option value="Putrajaya">
                                        Putrajaya
                                    </option>

                                    <option value="Labuan">
                                        Labuan
                                    </option>

                                </select>

                            </div>

                            <div class="field">

                                <label>
                                    Country
                                </label>

                                <input
                                    type="text"
                                    id="country"
                                    class="input"
                                    value="Malaysia"
                                    readonly
                                >

                            </div>

                        </div>

                        <div
                            class="location-status"
                            id="locationStatus"
                            aria-live="polite"
                        >

                            <div
                                class="location-status-icon"
                                id="locationStatusIcon"
                            >
                                ⌖
                            </div>

                            <div class="location-status-content">

                                <div
                                    class="location-status-title"
                                    id="locationStatusTitle"
                                >
                                    Location not verified yet
                                </div>

                                <div
                                    class="location-status-text"
                                    id="locationStatusText"
                                >
                                    Click Next to verify this address before continuing.
                                </div>

                            </div>

                        </div>

                        <div
                            class="location-result"
                            id="locationResult"
                        >

                            <div class="location-result-title">
                                Verified location
                            </div>

                            <div
                                class="location-result-address"
                                id="locationResultAddress"
                            ></div>

                        </div>

                    </div>

                    <!-- STEP 3 -->

                    <div
                        class="form-step"
                        data-step-content="3"
                    >

                        <h2 class="form-step-title">
                            Clinic Services
                        </h2>

                        <p class="form-step-sub">
                            Select the services currently available at your clinic.
                        </p>

                        <div class="service-grid">

                            <label class="service-item">
                                <input
                                    type="checkbox"
                                    name="services[]"
                                    value="Dental Crown(s) & Bridge(s)"
                                >
                                <span>
                                    Dental Crown(s) & Bridge(s)
                                </span>
                            </label>

                            <label class="service-item">
                                <input
                                    type="checkbox"
                                    name="services[]"
                                    value="Acrylic & Flexible Denture(s)"
                                >
                                <span>
                                    Acrylic & Flexible Denture(s)
                                </span>
                            </label>

                            <label class="service-item">
                                <input
                                    type="checkbox"
                                    name="services[]"
                                    value="Composite Filling & Direct Veneers"
                                >
                                <span>
                                    Composite Filling & Direct Veneers
                                </span>
                            </label>

                            <label class="service-item">
                                <input
                                    type="checkbox"
                                    name="services[]"
                                    value="Braces"
                                >
                                <span>
                                    Braces
                                </span>
                            </label>

                            <label class="service-item">
                                <input
                                    type="checkbox"
                                    name="services[]"
                                    value="Clear Aligner & Invisalign"
                                >
                                <span>
                                    Clear Aligner & Invisalign
                                </span>
                            </label>

                            <label class="service-item">
                                <input
                                    type="checkbox"
                                    name="services[]"
                                    value="Consultation & Check-up"
                                >
                                <span>
                                    Consultation & Check-up
                                </span>
                            </label>

                            <label class="service-item">
                                <input
                                    type="checkbox"
                                    name="services[]"
                                    value="Root Canal Treatment"
                                >
                                <span>
                                    Root Canal Treatment
                                </span>
                            </label>

                            <label class="service-item">
                                <input
                                    type="checkbox"
                                    name="services[]"
                                    value="Dental Teeth Whitening"
                                >
                                <span>
                                    Dental Teeth Whitening
                                </span>
                            </label>

                            <label class="service-item">
                                <input
                                    type="checkbox"
                                    name="services[]"
                                    value="Wisdom Tooth Removal"
                                >
                                <span>
                                    Wisdom Tooth Removal
                                </span>
                            </label>

                            <label class="service-item">
                                <input
                                    type="checkbox"
                                    name="services[]"
                                    value="Dental Implant"
                                >
                                <span>
                                    Dental Implant
                                </span>
                            </label>

                            <label class="service-item">
                                <input
                                    type="checkbox"
                                    name="services[]"
                                    value="3D Digital X-Rays"
                                >
                                <span>
                                    3D Digital X-Rays
                                </span>
                            </label>

                            <label class="service-item">
                                <input
                                    type="checkbox"
                                    name="services[]"
                                    value="Bruxism & Sport Mouth Guards"
                                >
                                <span>
                                    Bruxism & Sport Mouth Guards
                                </span>
                            </label>

                        </div>

                    </div>

                    <!-- STEP 4 -->

                    <div
                        class="form-step"
                        data-step-content="4"
                    >

                        <h2 class="form-step-title">
                            Operating Hours & Clinic Photos
                        </h2>

                        <p class="form-step-sub">
                            Set your clinic's opening hours and upload up to 3 clinic photos (at least 1 required).
                        </p>

                        <div class="hours-row">

                            <div class="time-box">

                                <label>
                                    Opening Time
                                </label>

                                <input
                                    type="time"
                                    id="openTime"
                                    class="time-input"
                                >

                            </div>

                            <div class="time-box">

                                <label>
                                    Closing Time
                                </label>

                                <input
                                    type="time"
                                    id="closeTime"
                                    class="time-input"
                                >

                            </div>

                        </div>

                        <div class="image-upload">

                            <label class="clinic-upload-label">
                                Clinic Photos
                                <span class="required">*</span>
                                <span style="font-weight:400;color:#7c9195;font-size:12px;">
                                    (min 1, max 3 — first photo is used as the cover image)
                                </span>
                            </label>

                            <div class="clinic-photo-grid" id="clinicPhotoGrid">

                                <label for="clinicImage0" class="photo-slot" id="photoSlot0">
                                    <img id="previewImage0" src="" alt="Clinic photo 1">
                                    <div class="photo-slot-placeholder" id="uploadPlaceholder0">
                                        <div class="upload-icon">+</div>
                                        <div class="upload-title">Cover Photo</div>
                                        <div class="upload-sub">Required</div>
                                    </div>
                                    <button type="button" class="photo-remove" id="photoRemove0" onclick="event.preventDefault();event.stopPropagation();removeClinicPhoto(0)" style="display:none;">×</button>
                                </label>
                                <input type="file" id="clinicImage0" accept="image/jpeg,image/png,image/webp" hidden data-slot="0">

                                <label for="clinicImage1" class="photo-slot" id="photoSlot1">
                                    <img id="previewImage1" src="" alt="Clinic photo 2">
                                    <div class="photo-slot-placeholder" id="uploadPlaceholder1">
                                        <div class="upload-icon">+</div>
                                        <div class="upload-title">Photo 2</div>
                                        <div class="upload-sub">Optional</div>
                                    </div>
                                    <button type="button" class="photo-remove" id="photoRemove1" onclick="event.preventDefault();event.stopPropagation();removeClinicPhoto(1)" style="display:none;">×</button>
                                </label>
                                <input type="file" id="clinicImage1" accept="image/jpeg,image/png,image/webp" hidden data-slot="1">

                                <label for="clinicImage2" class="photo-slot" id="photoSlot2">
                                    <img id="previewImage2" src="" alt="Clinic photo 3">
                                    <div class="photo-slot-placeholder" id="uploadPlaceholder2">
                                        <div class="upload-icon">+</div>
                                        <div class="upload-title">Photo 3</div>
                                        <div class="upload-sub">Optional</div>
                                    </div>
                                    <button type="button" class="photo-remove" id="photoRemove2" onclick="event.preventDefault();event.stopPropagation();removeClinicPhoto(2)" style="display:none;">×</button>
                                </label>
                                <input type="file" id="clinicImage2" accept="image/jpeg,image/png,image/webp" hidden data-slot="2">

                            </div>

                            <div class="upload-sub" style="margin-top:8px;">
                                These photos will appear on the patient dashboard, including the clinic detail gallery.
                            </div>

                        </div>

                    </div>

                    <!-- STEP 5 -->

                    <div
                        class="form-step"
                        data-step-content="5"
                    >

                        <h2 class="form-step-title">
                            Account Information
                        </h2>

                        <p class="form-step-sub">
                            Create the login credentials for your EasyDoc clinic account.
                        </p>

                        <div class="fields">

                            <div class="field full">

                                <label>
                                    Clinic Email
                                    <span class="required">*</span>
                                </label>

                                <input
                                    type="email"
                                    id="clinicEmail"
                                    class="input"
                                    placeholder="clinic@example.com"
                                    required
                                >

                            </div>

                            <div class="field">

                                <label>
                                    Password
                                    <span class="required">*</span>
                                </label>

                                <input
                                    type="password"
                                    id="clinicPw"
                                    class="input"
                                    placeholder="Minimum 8 characters"
                                    required
                                >

                            </div>

                            <div class="field">

                                <label>
                                    Confirm Password
                                    <span class="required">*</span>
                                </label>

                                <input
                                    type="password"
                                    id="clinicConfirmPw"
                                    class="input"
                                    placeholder="Re-enter password"
                                    required
                                >

                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <!-- FOOTER -->

            <div class="form-footer">

                <a
                    href="../login.php"
                    class="back-link"
                >
                    ← Back to login
                </a>

                <div class="step-buttons">

                    <button
                        type="button"
                        id="prevBtn"
                        class="btn btn-secondary"
                        style="display:none;"
                        onclick="previousStep()"
                    >
                        ← Back
                    </button>

                    <button
                        type="button"
                        id="nextBtn"
                        class="btn btn-primary"
                        onclick="nextStep()"
                    >
                        Next →
                    </button>

                    <button
                        type="submit"
                        id="submitBtn"
                        class="btn btn-primary"
                        style="display:none;"
                    >
                        Create Clinic Account
                    </button>

                </div>

            </div>

            <div
                id="msg"
                class="form-message"
            ></div>

        </form>

    </div>

</div>

<script>
let currentStep=1;
const totalSteps=5;
let locationVerified=false;
let verifyingLocation=false;

const form=
    document.getElementById('clinicForm');

const prevBtn=
    document.getElementById('prevBtn');

const nextBtn=
    document.getElementById('nextBtn');

const submitBtn=
    document.getElementById('submitBtn');

const msg=
    document.getElementById('msg');

const mohDocument=
    document.getElementById('mohDocument');

const mohStatus=
    document.getElementById('mohStatus');

const mohStatusIcon=
    document.getElementById('mohStatusIcon');

const mohStatusTitle=
    document.getElementById('mohStatusTitle');

const mohStatusText=
    document.getElementById('mohStatusText');

const MAX_CLINIC_PHOTOS=3;
let clinicPhotos=[null,null,null];

const locationStatus=
    document.getElementById('locationStatus');

const locationStatusIcon=
    document.getElementById('locationStatusIcon');

const locationStatusTitle=
    document.getElementById('locationStatusTitle');

const locationStatusText=
    document.getElementById('locationStatusText');

const locationResult=
    document.getElementById('locationResult');

const locationResultAddress=
    document.getElementById('locationResultAddress');

const CLINIC_PHOTO_ALLOWED_TYPES=[
    'image/jpeg',
    'image/png',
    'image/webp'
];

function handleClinicPhotoChange(slot,file){

    const previewImg=
        document.getElementById('previewImage'+slot);

    const placeholder=
        document.getElementById('uploadPlaceholder'+slot);

    const removeBtn=
        document.getElementById('photoRemove'+slot);

    const slotEl=
        document.getElementById('photoSlot'+slot);

    if(!file){
        clinicPhotos[slot]=null;
        previewImg.style.display='none';
        placeholder.style.display='block';
        removeBtn.style.display='none';
        slotEl.classList.remove('has-image');
        return;
    }

    if(!CLINIC_PHOTO_ALLOWED_TYPES.includes(file.type)){

        document.getElementById('clinicImage'+slot).value='';

        showMessage(
            'Please upload a JPG, PNG or WEBP image.',
            true
        );

        return;
    }

    clinicPhotos[slot]=file;

    const reader=new FileReader();

    reader.onload=function(e){
        previewImg.src=e.target.result;
        previewImg.style.display='block';
        placeholder.style.display='none';
        removeBtn.style.display='flex';
        slotEl.classList.add('has-image');
    };

    reader.readAsDataURL(file);
}

function removeClinicPhoto(slot){

    clinicPhotos[slot]=null;

    const input=document.getElementById('clinicImage'+slot);
    input.value='';

    document.getElementById('previewImage'+slot).style.display='none';
    document.getElementById('uploadPlaceholder'+slot).style.display='block';
    document.getElementById('photoRemove'+slot).style.display='none';
    document.getElementById('photoSlot'+slot).classList.remove('has-image');
}

for(let slot=0;slot<MAX_CLINIC_PHOTOS;slot++){

    document
        .getElementById('clinicImage'+slot)
        .addEventListener('change',function(){
            handleClinicPhotoChange(slot,this.files[0]||null);
        });
}

mohDocument.addEventListener('change',function(){
    const file=this.files[0]||null;

    if(!file){
        mohStatus.className='moh-status';
        mohStatusIcon.textContent='i';
        mohStatusTitle.textContent='No MOH document uploaded';
        mohStatusText.textContent='You may upload the MOH document now, or continue without it.';
        return;
    }

    const allowedTypes=[
        'application/pdf',
        'image/jpeg',
        'image/png'
    ];

    if(
        !allowedTypes.includes(file.type)||
        file.size>5*1024*1024
    ){
        this.value='';
        mohStatus.className='moh-status error';
        mohStatusIcon.textContent='!';
        mohStatusTitle.textContent='Invalid MOH document';
        mohStatusText.textContent='Please upload a PDF, JPG or PNG file up to 5 MB.';
        showMessage('Please upload a PDF, JPG or PNG file up to 5 MB.',true);
        return;
    }

    mohStatus.className='moh-status success';
    mohStatusIcon.textContent='✓';
    mohStatusTitle.textContent='MOH document selected';
    mohStatusText.textContent=file.name;
    clearMessage();
});

[
    'addressLine1',
    'postalCode',
    'clinicCity',
    'clinicState'
].forEach(id=>{

    const field=
        document.getElementById(id);

    if(!field)return;

    field.addEventListener(
        'input',
        locationChanged
    );

    field.addEventListener(
        'change',
        locationChanged
    );
});

function locationChanged(){

    if(
        locationVerified||
        locationResult.classList.contains('show')
    ){

        locationVerified=false;

        locationResult.classList.remove(
            'show'
        );

        locationStatus.className=
            'location-status';

        locationStatusIcon.textContent='⌖';

        locationStatusTitle.textContent=
            'Location changed';

        locationStatusText.textContent=
            'Click Next to verify the updated address.';

        clearMessage();
    }
}

function getLocationData(){

    return {
        address_line1:
            document
                .getElementById('addressLine1')
                .value
                .trim(),

        postal_code:
            document
                .getElementById('postalCode')
                .value
                .trim(),

        city:
            document
                .getElementById('clinicCity')
                .value
                .trim(),

        state:
            document
                .getElementById('clinicState')
                .value
                .trim(),

        country:
            document
                .getElementById('country')
                .value
                .trim()
    };
}

function validateStep(step){

    clearMessage();

    if(step===1){

        const name=
            document
                .getElementById('clinicName')
                .value
                .trim();

        if(!name){

            showMessage(
                'Please enter your clinic name.',
                true
            );

            return false;
        }

    }

    if(step===2){

        const location=
            getLocationData();

        if(!location.address_line1){

            showMessage(
                'Please enter Clinic Address.',
                true
            );

            return false;
        }

        if(
            !/^\d{5}$/.test(
                location.postal_code
            )
        ){

            showMessage(
                'Please enter a valid 5-digit postal code.',
                true
            );

            return false;
        }

        if(!location.city){

            showMessage(
                'Please enter your city.',
                true
            );

            return false;
        }

        if(!location.state){

            showMessage(
                'Please select your state.',
                true
            );

            return false;
        }
    }

    if(step===4){

        const openTime=
            document
                .getElementById('openTime')
                .value;

        const closeTime=
            document
                .getElementById('closeTime')
                .value;

        if(
            (openTime&&!closeTime)||
            (!openTime&&closeTime)
        ){

            showMessage(
                'Please select both opening and closing time.',
                true
            );

            return false;
        }

        if(
            openTime&&
            closeTime&&
            openTime>=closeTime
        ){

            showMessage(
                'Closing time must be later than opening time.',
                true
            );

            return false;
        }

        if(!clinicPhotos.some(f=>f)){

            showMessage(
                'Please upload at least 1 clinic photo (up to 3).',
                true
            );

            return false;
        }
    }

    if(step===5){

        const email=
            document
                .getElementById('clinicEmail')
                .value
                .trim();

        const password=
            document
                .getElementById('clinicPw')
                .value;

        const confirmPassword=
            document
                .getElementById('clinicConfirmPw')
                .value;

        if(!email){

            showMessage(
                'Please enter your clinic email.',
                true
            );

            return false;
        }

        if(
            !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(
                email
            )
        ){

            showMessage(
                'Please enter a valid email address.',
                true
            );

            return false;
        }

        if(!password){

            showMessage(
                'Please create a password.',
                true
            );

            return false;
        }

        if(password.length<8){

            showMessage(
                'Password must be at least 8 characters.',
                true
            );

            return false;
        }

        if(password!==confirmPassword){

            showMessage(
                'Passwords do not match.',
                true
            );

            return false;
        }

        if(!locationVerified){

            showMessage(
                'Please go back and verify your clinic address.',
                true
            );

            return false;
        }
    }

    return true;
}

async function verifyLocation(){

    if(verifyingLocation){
        return false;
    }

    const location=
        getLocationData();

    if(!validateStep(2)){
        return false;
    }

    verifyingLocation=true;

    locationStatus.className=
        'location-status verifying';

    locationStatusIcon.textContent=
        '…';

    locationStatusTitle.textContent=
        'Verifying location...';

    locationStatusText.textContent=
        'Checking this address on the map. Please wait.';

    locationResult.classList.remove(
        'show'
    );

    nextBtn.disabled=true;

    nextBtn.textContent=
        'Checking...';

    const fd=
        new FormData();

    fd.append(
        'action',
        'verify_location'
    );

    Object.entries(location).forEach(
        ([key,value])=>
            fd.append(
                key,
                value
            )
    );

    try{

        const response=
            await fetch(
                'clinicregister.php',
                {
                    method:'POST',
                    body:fd
                }
            );

        const data=
            await response.json();

        if(!data.success){

            locationVerified=false;

            locationStatus.className=
                'location-status error';

            locationStatusIcon.textContent=
                '!';

            locationStatusTitle.textContent=
                'Location could not be verified';

            locationStatusText.textContent=
                data.message||
                'Please check the address and try again.';

            showMessage(
                data.message||
                'Please check the address and try again.',
                true
            );

            return false;
        }

        locationVerified=true;

        locationStatus.className=
            'location-status success';

        locationStatusIcon.textContent=
            '✓';

        locationStatusTitle.textContent=
            'Location verified';

        locationStatusText.textContent=
            'This address has been successfully matched to a map location.';

        locationResultAddress.textContent=
            data.display_name||'';

        locationResult.classList.add(
            'show'
        );

        clearMessage();

        return true;

    }catch(error){

        locationVerified=false;

        locationStatus.className=
            'location-status error';

        locationStatusIcon.textContent=
            '!';

        locationStatusTitle.textContent=
            'Verification failed';

        locationStatusText.textContent=
            'Please check your internet connection and try again.';

        showMessage(
            'Unable to verify the address right now.',
            true
        );

        return false;

    }finally{

        verifyingLocation=false;

        nextBtn.disabled=false;

        nextBtn.textContent=
            'Next →';
    }
}

function positionStepperLine(){

    const track=
        document.querySelector(
            '.stepper-line'
        );

    const fill=
        document.getElementById(
            'stepperFill'
        );

    const numbers=
        document.querySelectorAll(
            '.step-number'
        );

    if(!track||numbers.length<2){
        return null;
    }

    const containerRect=
        track.parentElement
            .getBoundingClientRect();

    const firstRect=
        numbers[0]
            .getBoundingClientRect();

    const lastRect=
        numbers[numbers.length-1]
            .getBoundingClientRect();

    const firstCenter=
        firstRect.left+
        firstRect.width/2-
        containerRect.left;

    const lastCenter=
        lastRect.left+
        lastRect.width/2-
        containerRect.left;

    const trackWidth=
        lastCenter-firstCenter;

    track.style.left=
        firstCenter+'px';

    track.style.right='auto';

    track.style.width=
        trackWidth+'px';

    if(fill){

        fill.style.left=
            firstCenter+'px';

        fill.style.right='auto';
    }

    return {
        firstCenter,
        trackWidth
    };
}

function updateStepperFill(step){

    const position=
        positionStepperLine();

    const stepperFill=
        document.getElementById(
            'stepperFill'
        );

    if(stepperFill&&position){

        stepperFill.style.width=
            (
                position.trackWidth*
                (step-1)/
                (totalSteps-1)
            )+'px';
    }
}

function showStep(step){

    currentStep=step;

    document
        .querySelectorAll('.form-step')
        .forEach(item=>{

            item.classList.toggle(
                'active',
                Number(
                    item.dataset.stepContent
                )===step
            );
        });

    document
        .querySelectorAll('.step')
        .forEach(item=>{

            const number=
                Number(
                    item.dataset.step
                );

            item.classList.toggle(
                'active',
                number===step
            );

            item.classList.toggle(
                'completed',
                number<step
            );
        });

    updateStepperFill(step);

    prevBtn.style.display=
        step===1
        ?'none'
        :'inline-flex';

    nextBtn.style.display=
        step===totalSteps
        ?'none'
        :'inline-flex';

    submitBtn.style.display=
        step===totalSteps
        ?'inline-flex'
        :'none';

    clearMessage();

    window.scrollTo({
        top:0,
        behavior:'smooth'
    });
}

async function nextStep(){

    if(currentStep===2){

        const verified=
            await verifyLocation();

        if(!verified){
            return;
        }

    }else if(
        !validateStep(
            currentStep
        )
    ){
        return;
    }

    if(currentStep<totalSteps){

        showStep(
            currentStep+1
        );
    }
}

function previousStep(){

    if(currentStep>1){

        showStep(
            currentStep-1
        );
    }
}

document
    .querySelectorAll('.step')
    .forEach(step=>{

        step.addEventListener(
            'click',
            ()=>{

                const target=
                    Number(
                        step.dataset.step
                    );

                if(target<currentStep){

                    showStep(target);
                }
            }
        );
    });

function showMessage(
    text,
    error=false
){

    msg.innerText=text;

    msg.className=
        'form-message '+
        (
            error
            ?'error'
            :'success'
        );
}

function clearMessage(){

    msg.innerText='';

    msg.className=
        'form-message';
}

form.addEventListener(
    'submit',
    async function(e){

        e.preventDefault();

        if(!validateStep(5)){
            return;
        }

        clearMessage();

        submitBtn.disabled=true;

        submitBtn.innerText=
            'Creating Account...';

        const name=
            document
                .getElementById('clinicName')
                .value
                .trim();

        const email=
            document
                .getElementById('clinicEmail')
                .value
                .trim();

        const phone=
            document
                .getElementById('clinicPhone')
                .value
                .trim();

        const location=
            getLocationData();

        const openTime=
            document
                .getElementById('openTime')
                .value;

        const closeTime=
            document
                .getElementById('closeTime')
                .value;

        const password=
            document
                .getElementById('clinicPw')
                .value;

        const selectedServices=[];

        document
            .querySelectorAll(
                '.service-item input:checked'
            )
            .forEach(item=>
                selectedServices.push(
                    item.value
                )
            );

        const fd=
            new FormData();

        fd.append(
            'full_name',
            name
        );

        fd.append(
            'email',
            email
        );

        fd.append(
            'phone',
            phone
        );

        fd.append(
            'address_line1',
            location.address_line1
        );

        fd.append(
            'postal_code',
            location.postal_code
        );

        fd.append(
            'city',
            location.city
        );

        fd.append(
            'state',
            location.state
        );

        fd.append(
            'country',
            location.country
        );

        fd.append(
            'open_time',
            openTime
        );

        fd.append(
            'close_time',
            closeTime
        );

        fd.append(
            'password',
            password
        );

        selectedServices.forEach(
            service=>
                fd.append(
                    'services[]',
                    service
                )
        );

        clinicPhotos.forEach(file=>{
            if(file){
                fd.append('images[]',file);
            }
        });

        if(mohDocument.files[0]){
            fd.append(
                'moh_document',
                mohDocument.files[0]
            );
        }

        try{

            const response=
                await fetch(
                    'clinicregister.php',
                    {
                        method:'POST',
                        body:fd
                    }
                );

            const data=
                await response.json();

            showMessage(
                data.message,
                !data.success
            );

            if(data.success){

                submitBtn.innerText=
                    'Account Created ✓';

                setTimeout(
                    ()=>
                        window.location.href=
                            '../login.php',
                    1500
                );

                return;
            }

        }catch(error){

            showMessage(
                'Server error. Please try again.',
                true
            );
        }

        submitBtn.disabled=false;

        submitBtn.innerText=
            'Create Clinic Account';
    }
);

showStep(1);

window.addEventListener(
    'resize',
    ()=>updateStepperFill(currentStep)
);
</script>

</body>
</html>