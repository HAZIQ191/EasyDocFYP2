<?php
require_once __DIR__.'/../config/db.php';
header('Content-Type: application/json; charset=utf-8');

function webhookResponse(string $text,array $payload=[]):void{
    $response=['fulfillmentText'=>$text];
    if($payload)$response['payload']=['easydoc'=>$payload];
    echo json_encode($response,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}

function cleanText($value):string{
    return trim((string)$value);
}

function timeToMinutes($time):int{
    if(!$time)return 0;
    $parts=explode(':',substr((string)$time,0,5));
    if(count($parts)<2)return 0;
    return ((int)$parts[0]*60)+(int)$parts[1];
}

function minutesToTime(int $minutes):string{
    $hours=intdiv($minutes,60);
    $mins=$minutes%60;
    $suffix=$hours>=12?'PM':'AM';
    $displayHour=$hours%12;
    if($displayHour===0)$displayHour=12;
    return sprintf('%d:%02d %s',$displayHour,$mins,$suffix);
}

function getScalarParameter(array $parameters,array $keys):string{
    foreach($keys as $key){
        if(isset($parameters[$key])&&is_scalar($parameters[$key])){
            $value=trim((string)$parameters[$key]);
            if($value!=='')return $value;
        }
    }
    return '';
}

function getContextParameter(array $outputContexts,string $contextName,array $keys):string{
    foreach($outputContexts as $context){

        $name=(string)($context['name']??'');

        if(
            stripos($name,'/'.$contextName)!==false ||
            stripos($name,$contextName)!==false
        ){
            $contextParameters=$context['parameters']??[];

            return getScalarParameter(
                $contextParameters,
                $keys
            );
        }
    }

    return '';
}

function getContextParameterList(array $outputContexts,string $contextName,string $key):array{
    foreach($outputContexts as $context){

        $name=(string)($context['name']??'');

        if(
            stripos($name,'/'.$contextName)!==false ||
            stripos($name,$contextName)!==false
        ){

            $contextParameters=$context['parameters']??[];

            if(!isset($contextParameters[$key])){
                return [];
            }

            $value=$contextParameters[$key];

            if(is_array($value)){
                $values=$value;
            }else{
                $values=[$value];
            }

            $result=[];

            foreach($values as $item){

                if(!is_scalar($item))continue;

                $item=trim((string)$item);

                if($item!==''){
                    $result[]=$item;
                }
            }

            return array_values(array_unique($result));
        }
    }

    return [];
}

function getParameterList(array $parameters,string $key):array{
    if(!isset($parameters[$key]))return [];

    $value=$parameters[$key];

    if(is_array($value)){
        $values=$value;
    }else{
        $values=[$value];
    }

    $result=[];

    foreach($values as $item){
        if(!is_scalar($item))continue;

        $item=trim((string)$item);

        if($item==='')continue;

        $result[]=$item;
    }

    return array_values(array_unique($result));
}

function detectServiceFromText(string $text):string{
    $text=strtolower(trim($text));
    $services=[
        'root canal treatment',
        'clear aligner & invisalign',
        'dental teeth whitening',
        'wisdom tooth removal',
        'dental implant',
        'dental crown',
        'composite filling & direct veneers',
        'acrylic & flexible denture(s)',
        'bruxism & sport mouth guards',
        '3d digital x-rays',
        'consultation & check-up',
        'braces'
    ];
    foreach($services as $service){
        if(strpos($text,strtolower($service))!==false)return $service;
    }
    return '';
}

function formatPrice(float $min,?float $max,string $type,string $unit,string $variant):string{
    if($type==='range'&&$max!==null){
        $price='RM '.number_format($min,2).' - RM '.number_format($max,2);
    }else{
        $price='RM '.number_format($min,2);
    }
    if($unit!=='')$price.=' '.$unit;
    if($variant!=='')$price=$variant.': '.$price;
    return $price;
}

function calculateDistanceKm(float $lat1,float $lng1,float $lat2,float $lng2):float{
    $earthRadius=6371;
    $dLat=deg2rad($lat2-$lat1);
    $dLng=deg2rad($lng2-$lng1);
    $a=sin($dLat/2)*sin($dLat/2)+cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLng/2)*sin($dLng/2);
    return $earthRadius*(2*atan2(sqrt($a),sqrt(1-$a)));
}

try{
    if($_SERVER['REQUEST_METHOD']!=='POST'){
        webhookResponse('Invalid webhook request.');
    }

    $request=json_decode(file_get_contents('php://input'),true);
    if(!is_array($request)){
        webhookResponse('Invalid webhook request.');
    }

    $queryResult=$request['queryResult']??[];
    $intent=trim((string)($queryResult['intent']['displayName']??''));
    $parameters=$queryResult['parameters']??[];
    $outputContexts=$queryResult['outputContexts']??[];
    $queryText=trim((string)($queryResult['queryText']??''));

    $payload=$request['originalDetectIntentRequest']['payload']??[];
    $patientId=0;

    if(isset($payload['patient_id'])&&is_numeric($payload['patient_id'])){
        $patientId=(int)$payload['patient_id'];
    }
    if(!$patientId&&isset($payload['easydoc']['patient_id'])&&is_numeric($payload['easydoc']['patient_id'])){
        $patientId=(int)$payload['easydoc']['patient_id'];
    }

    $patientLat=null;
    $patientLng=null;
    if(isset($payload['latitude'])&&is_numeric($payload['latitude']))$patientLat=(float)$payload['latitude'];
    if(isset($payload['longitude'])&&is_numeric($payload['longitude']))$patientLng=(float)$payload['longitude'];
    if($patientLat===null&&isset($payload['easydoc']['latitude'])&&is_numeric($payload['easydoc']['latitude']))$patientLat=(float)$payload['easydoc']['latitude'];
    if($patientLng===null&&isset($payload['easydoc']['longitude'])&&is_numeric($payload['easydoc']['longitude']))$patientLng=(float)$payload['easydoc']['longitude'];

    $doctorParameter=getScalarParameter($parameters,['doctor','doctor-name','doctor_name','doctorName','name']);
    $db=getDB();

    /* CHECK APPOINTMENT */
    if($intent==='CheckAppointment'){
        if($patientId<=0)webhookResponse('I need your EasyDoc account information to check your appointment.');

        $stmt=$db->prepare("
            SELECT a.id,a.appointment_date,a.appointment_time,a.end_time,a.service,a.status,
                   d.full_name AS doctor_name,c.name AS clinic_name
            FROM appointments a
            LEFT JOIN doctors d ON a.doctor_id=d.id
            LEFT JOIN clinics c ON a.clinic_id=c.id
            WHERE a.patient_id=? AND a.appointment_date>=CURDATE()
            AND a.status IN('pending','approved')
            ORDER BY a.appointment_date ASC,a.appointment_time ASC,a.id ASC
            LIMIT 1
        ");
        $stmt->execute([$patientId]);
        $appointment=$stmt->fetch(PDO::FETCH_ASSOC);

        if(!$appointment)webhookResponse('You do not have any upcoming appointments in EasyDoc.');

        $date=date('d M Y',strtotime($appointment['appointment_date']));
        $time=date('g:i A',strtotime($appointment['appointment_time']));
        $message='Your next appointment is on '.$date.' at '.$time;
        if(!empty($appointment['doctor_name']))$message.=' with '.$appointment['doctor_name'];
        if(!empty($appointment['clinic_name']))$message.=' at '.$appointment['clinic_name'];
        if(!empty($appointment['service']))$message.=' for '.$appointment['service'];
        $message.='.';

        webhookResponse($message,[
            'intent'=>'CheckAppointment',
            'appointment_id'=>(int)$appointment['id']
        ]);
    }

    /* APPOINTMENT STATUS */
    if($intent==='AppointmentStatus'){
        if($patientId<=0)webhookResponse('I need your EasyDoc account information to check your appointment status.');

        $stmt=$db->prepare("
            SELECT a.id,a.appointment_date,a.appointment_time,a.status,a.service,
                   d.full_name AS doctor_name,c.name AS clinic_name
            FROM appointments a
            LEFT JOIN doctors d ON a.doctor_id=d.id
            LEFT JOIN clinics c ON a.clinic_id=c.id
            WHERE a.patient_id=?
            ORDER BY a.appointment_date DESC,a.appointment_time DESC,a.id DESC
            LIMIT 1
        ");
        $stmt->execute([$patientId]);
        $appointment=$stmt->fetch(PDO::FETCH_ASSOC);

        if(!$appointment)webhookResponse('You do not have any appointment records in EasyDoc.');

        $status=ucfirst(strtolower(trim((string)$appointment['status'])));
        $message='Your latest appointment status is '.$status.'.';
        if(!empty($appointment['appointment_date'])){
            $message.=' It is scheduled for '.date('d M Y',strtotime($appointment['appointment_date']));
            if(!empty($appointment['appointment_time'])){
                $message.=' at '.date('g:i A',strtotime($appointment['appointment_time']));
            }
        }
        if(!empty($appointment['doctor_name']))$message.=' with '.$appointment['doctor_name'];
        if(!empty($appointment['clinic_name']))$message.=' at '.$appointment['clinic_name'];
        $message.='.';

        webhookResponse($message,[
            'intent'=>'AppointmentStatus',
            'appointment_id'=>(int)$appointment['id'],
            'status'=>strtolower($status)
        ]);
    }

    /* FIND CLINIC */
if($intent==='FindClinic'){

    $locationQuestion =
        stripos($queryText,'near me')!==false ||
        stripos($queryText,'nearby')!==false ||
        stripos($queryText,'closest')!==false ||
        stripos($queryText,'nearest')!==false ||
        stripos($queryText,'around me')!==false;

    if($locationQuestion){

        if($patientLat===null||$patientLng===null){
            webhookResponse(
                'Please allow location access so I can find clinics near you.',
                [
                    'intent'=>'FindClinic',
                    'location_required'=>true
                ]
            );
        }

        $stmt=$db->query("
            SELECT id,name,lat,lng
            FROM clinics
            WHERE is_active=1
              AND lat IS NOT NULL
              AND lng IS NOT NULL
        ");

        $clinics=$stmt->fetchAll(PDO::FETCH_ASSOC);

        if(!$clinics){
            webhookResponse(
                'There are currently no clinics with available location information in EasyDoc.',
                ['intent'=>'FindClinic']
            );
        }

        $nearby=[];

        foreach($clinics as $clinic){

            $distance=calculateDistanceKm(
                $patientLat,
                $patientLng,
                (float)$clinic['lat'],
                (float)$clinic['lng']
            );

            $nearby[]=[
                'id'=>(int)$clinic['id'],
                'name'=>cleanText($clinic['name']??''),
                'distance'=>$distance
            ];
        }

        usort(
            $nearby,
            function($a,$b){
                return $a['distance']<=>$b['distance'];
            }
        );

        $shown=array_slice($nearby,0,5);

        $message='The nearest clinics to you are:';

        $rank=1;

        foreach($shown as $clinic){

            $distanceText=
                $clinic['distance']<1
                ?number_format($clinic['distance']*1000,0).' m'
                :number_format($clinic['distance'],1).' km';

            $message.=
                ' '.$rank.'. '.
                $clinic['name'].
                ' — '.
                $distanceText.'.';

            $rank++;
        }

        webhookResponse(
            $message,
            [
                'intent'=>'FindClinic',
                'location_used'=>true,
                'result_count'=>count($shown)
            ]
        );
    }

    $stmt=$db->query("
        SELECT id,name
        FROM clinics
        WHERE is_active=1
        ORDER BY name ASC
        LIMIT 10
    ");

    $clinics=$stmt->fetchAll(PDO::FETCH_ASSOC);

    if(!$clinics){
        webhookResponse(
            'There are currently no clinics available in EasyDoc.',
            ['intent'=>'FindClinic']
        );
    }

    $names=[];

    foreach($clinics as $clinic){
        if(!empty($clinic['name'])){
            $names[]=$clinic['name'];
        }
    }

    webhookResponse(
        'Here are some clinics available in EasyDoc: '.
        implode(', ',array_slice($names,0,5)).
        '.',
        ['intent'=>'FindClinic']
    );
}

    /* CLOSEST CLINIC */
    if($intent==='ClosestClinic'){
            if($patientLat===null||$patientLng===null){
                webhookResponse(
                    'Please allow location access so I can find the closest clinic.',
            [
                        'intent'=>'ClosestClinic',
                'location_required'=>true
            ]
        );
    }
    $stmt=$db->query("
        SELECT id,name,lat,lng
        FROM clinics
        WHERE is_active=1
          AND lat IS NOT NULL
          AND lng IS NOT NULL
    ");
    $clinics=$stmt->fetchAll(PDO::FETCH_ASSOC);
    if(!$clinics){
                webhookResponse(
                    'There are currently no clinics with available location information in EasyDoc.',
            ['intent'=>'ClosestClinic']
        );
    }
    $closestClinic=null;
    $closestDistance=null;
    foreach($clinics as $clinic){
                $distance=calculateDistanceKm(
                    $patientLat,
            $patientLng,
            (float)$clinic['lat'],
            (float)$clinic['lng']
        );
        if(
                    $closestDistance===null||
            $distance<$closestDistance
        ){
                    $closestDistance=$distance;
            $closestClinic=[
                        'id'=>(int)$clinic['id'],
                'name'=>cleanText($clinic['name']??''),
                'distance'=>$distance
            ];
        }
    }
    if(!$closestClinic){
                webhookResponse(
                    'I could not determine the closest clinic to your current location.',
            ['intent'=>'ClosestClinic']
        );
    }
    $distanceText=
        $closestClinic['distance']<1
        ?number_format($closestClinic['distance']*1000,0).' m'
        :number_format($closestClinic['distance'],1).' km';
    webhookResponse(
                $closestClinic['name'].
        ' is the closest clinic to you at '.
        $distanceText.'.',
        [
                    'intent'=>'ClosestClinic',
            'clinic'=>$closestClinic['name'],
            'clinic_id'=>$closestClinic['id'],
            'distance_km'=>round($closestClinic['distance'],2)
        ]
    );
}

    /* CLINIC DISTANCE */
    if($intent==='ClinicDistance'){
        $clinicParameter=getScalarParameter($parameters,['clinic','clinic-name','clinic_name']);
        if($clinicParameter===''){
            webhookResponse('Which clinic would you like me to check?',['intent'=>'ClinicDistance']);
        }
        if($patientLat===null||$patientLng===null){
            webhookResponse('Please allow location access so I can calculate the distance from you to the clinic.',[
                'intent'=>'ClinicDistance',
                'clinic'=>$clinicParameter,
                'location_required'=>true
            ]);
        }

        $clinicStmt=$db->prepare("
            SELECT id,name,lat,lng
            FROM clinics
            WHERE is_active=1
            AND LOWER(name)=LOWER(?)
            LIMIT 1
        ");
        $clinicStmt->execute([$clinicParameter]);
        $clinic=$clinicStmt->fetch(PDO::FETCH_ASSOC);

        if(!$clinic){
            $clinicStmt=$db->prepare("
                SELECT id,name,lat,lng
                FROM clinics
                WHERE is_active=1
                AND LOWER(name) LIKE LOWER(?)
                ORDER BY name ASC
                LIMIT 1
            ");
            $clinicStmt->execute(['%'.$clinicParameter.'%']);
            $clinic=$clinicStmt->fetch(PDO::FETCH_ASSOC);
        }

        if(!$clinic){
            webhookResponse('I could not find an active clinic named "'.$clinicParameter.'" in EasyDoc.');
        }

        if($clinic['lat']===null||$clinic['lng']===null){
            webhookResponse('The location for '.$clinic['name'].' is not available yet.');
        }

        $distance=calculateDistanceKm(
            $patientLat,
            $patientLng,
            (float)$clinic['lat'],
            (float)$clinic['lng']
        );
        $distanceText=$distance<1
            ?number_format($distance*1000,0).' m'
            :number_format($distance,1).' km';

        webhookResponse(
            $clinic['name'].' is approximately '.$distanceText.' from your current location.',
            [
                'intent'=>'ClinicDistance',
                'clinic'=>$clinic['name'],
                'distance_km'=>round($distance,2)
            ]
        );
    }

    /* FIND SERVICE */
    if($intent==='FindService'){
            $serviceParameter=getScalarParameter(
                $parameters,
            ['service','service-name','service_name','treatment','treatment_name']
        );

        if($serviceParameter!==''){
                $stmt=$db->prepare("
                SELECT DISTINCT
                    cs.service_name,
                    c.name AS clinic_name
                FROM clinic_services cs
                INNER JOIN clinics c ON c.id=cs.clinic_id
                WHERE c.is_active=1
                  AND LOWER(cs.service_name) LIKE LOWER(?)
                ORDER BY
                    CASE
                        WHEN LOWER(cs.service_name)=LOWER(?) THEN 0
                        ELSE 1
                    END,
                    c.name ASC
                LIMIT 20
            ");
            $searchLike='%'.$serviceParameter.'%';
            $stmt->execute([
                    $searchLike,
                $serviceParameter
            ]);
            $results=$stmt->fetchAll(PDO::FETCH_ASSOC);
            if(!$results){
                    webhookResponse(
                        'I could not find any active clinic offering '.$serviceParameter.' in EasyDoc.',
                    [
                            'intent'=>'FindService',
                        'service'=>$serviceParameter,
                        'result_count'=>0
                    ]
                );
            }
            $serviceName=cleanText(
                    $results[0]['service_name']??$serviceParameter
            );
            $clinicNames=[];
            foreach($results as $result){
                    $clinicName=cleanText($result['clinic_name']??'');
                if($clinicName!==''){
                        $clinicNames[]=$clinicName;
                }
            }
            $clinicNames=array_values(
                    array_unique($clinicNames)
            );
            $message=
                'The following clinics offer '.$serviceName.': '.
                implode(', ',array_slice($clinicNames,0,10)).
                '.';
            webhookResponse(
                    $message,
                [
                        'intent'=>'FindService',
                    'service'=>$serviceName,
                    'result_count'=>count($clinicNames),
                    'clinics'=>array_slice($clinicNames,0,10)
                ]
            );
        }

        $stmt=$db->query("
            SELECT DISTINCT
                cs.service_name
            FROM clinic_services cs
            INNER JOIN clinics c ON c.id=cs.clinic_id
            WHERE c.is_active=1
            ORDER BY cs.service_name ASC
            LIMIT 30
        ");
        $services=$stmt->fetchAll(PDO::FETCH_COLUMN);
        $services=array_values(
                array_filter(
                    array_map('cleanText',$services)
            )
        );
        if(!$services){
                webhookResponse(
                    'There are currently no services available in EasyDoc.',
                [
                        'intent'=>'FindService',
                    'result_count'=>0
                ]
            );
        }
    
        webhookResponse(
                'Some available services are: '.
            implode(', ',array_slice($services,0,12)).
            '.',
            [
                    'intent'=>'FindService',
                'result_count'=>count($services),
                'services'=>array_slice($services,0,12)
            ]
        );
    }

    /* CLINIC SERVICE AVAILABILITY */
    if($intent==='ClinicServiceAvailability'){
        $clinicParameter=getScalarParameter($parameters,['clinic','clinic-name','clinic_name']);
        $serviceParameter=getScalarParameter($parameters,['service','service-name','service_name','treatment','treatment_name']);

        if($clinicParameter===''){
            webhookResponse('Which clinic would you like me to check?',[
                'intent'=>'ClinicServiceAvailability'
            ]);
        }

        $clinicStmt=$db->prepare("\n            SELECT id,name\n            FROM clinics\n            WHERE is_active=1\n            AND LOWER(name)=LOWER(?)\n            LIMIT 1\n        ");
        $clinicStmt->execute([$clinicParameter]);
        $clinic=$clinicStmt->fetch(PDO::FETCH_ASSOC);

        if(!$clinic){
            $clinicStmt=$db->prepare("\n                SELECT id,name\n                FROM clinics\n                WHERE is_active=1\n                AND LOWER(name) LIKE LOWER(?)\n                ORDER BY name ASC\n                LIMIT 1\n            ");
            $clinicStmt->execute(['%'.$clinicParameter.'%']);
            $clinic=$clinicStmt->fetch(PDO::FETCH_ASSOC);
        }

        if(!$clinic){
            webhookResponse('I could not find an active clinic named "'.$clinicParameter.'" in EasyDoc.');
        }

        $clinicId=(int)$clinic['id'];
        $clinicName=cleanText($clinic['name']??$clinicParameter);

        if($serviceParameter!==''){
            $serviceStmt=$db->prepare("\n                SELECT service_name\n                FROM clinic_services\n                WHERE clinic_id=?\n                AND LOWER(service_name) LIKE LOWER(?)\n                ORDER BY\n                    CASE WHEN LOWER(service_name)=LOWER(?) THEN 0 ELSE 1 END,\n                    service_name ASC\n                LIMIT 1\n            ");
            $serviceLike='%'.$serviceParameter.'%';
            $serviceStmt->execute([$clinicId,$serviceLike,$serviceParameter]);
            $service=$serviceStmt->fetch(PDO::FETCH_ASSOC);

            if($service){
                webhookResponse(
                    'Yes, '.$clinicName.' offers '.$service['service_name'].'.',
                    ['intent'=>'ClinicServiceAvailability','clinic'=>$clinicName,'service'=>$service['service_name'],'available'=>true]
                );
            }

            webhookResponse(
                'No, '.$clinicName.' does not currently list '.$serviceParameter.' as an available service.',
                ['intent'=>'ClinicServiceAvailability','clinic'=>$clinicName,'service'=>$serviceParameter,'available'=>false]
            );
        }

        $serviceStmt=$db->prepare("\n            SELECT DISTINCT service_name\n            FROM clinic_services\n            WHERE clinic_id=?\n            ORDER BY service_name ASC\n        ");
        $serviceStmt->execute([$clinicId]);
        $services=$serviceStmt->fetchAll(PDO::FETCH_COLUMN);
        $services=array_values(array_filter(array_map('cleanText',$services)));

        if(!$services){
            webhookResponse($clinicName.' does not currently have any services listed in EasyDoc.',[
                'intent'=>'ClinicServiceAvailability','clinic'=>$clinicName,'result_count'=>0
            ]);
        }

        webhookResponse(
            $clinicName.' offers the following services: '.implode(', ',array_slice($services,0,20)).'.',
            ['intent'=>'ClinicServiceAvailability','clinic'=>$clinicName,'result_count'=>count($services),'services'=>array_slice($services,0,20)]
        );
    }

    /* COMPARE PRICE */
    if($intent==='ComparePrice'){
            $serviceParameter=getScalarParameter(
                $parameters,
            ['service','service-name','service_name','treatment','treatment_name']
        );
        $clinicParameters=getParameterList(
                $parameters,
            'clinic'
        );
        $detectedService=detectServiceFromText($queryText);

        if(
                $serviceParameter===''||
            strtolower($serviceParameter)==='service'||
            strtolower($serviceParameter)==='which'||
            strtolower($serviceParameter)==='what'
        ){
                $serviceParameter=$detectedService;
        }
        if($serviceParameter===''){
                webhookResponse(
                    'Which dental service would you like me to compare?'
            );
        }

        $serviceSearch='%'.$serviceParameter.'%';
        $stmt=$db->prepare("
            SELECT
                cs.id AS service_id,
                cs.service_name,
                cs.clinic_id,
                c.name AS clinic_name
            FROM clinic_services cs
            INNER JOIN clinics c ON c.id=cs.clinic_id
            WHERE c.is_active=1
              AND LOWER(cs.service_name) LIKE LOWER(?)
            ORDER BY
                CASE
                    WHEN LOWER(cs.service_name)=LOWER(?) THEN 0
                    ELSE 1
                END,
                c.name ASC
            LIMIT 50
        ");
        $stmt->execute([
                $serviceSearch,
            $serviceParameter
        ]);
        $services=$stmt->fetchAll(PDO::FETCH_ASSOC);
        if(!$services){
                webhookResponse(
                    'I could not find "'.$serviceParameter.'" as an available service in EasyDoc.'
            );
        }

        if($clinicParameters){
                $filteredServices=[];
            foreach($clinicParameters as $requestedClinic){
                    foreach($services as $service){
                        $clinicName=trim(
                            (string)$service['clinic_name']
                    );
         
                    if(
                            strcasecmp($clinicName,$requestedClinic)===0||
                        stripos($clinicName,$requestedClinic)!==false||
                        stripos($requestedClinic,$clinicName)!==false
                    ){
                            $filteredServices[]=$service;
                    }
                }
            }
           
            $unique=[];
            foreach($filteredServices as $service){
                    $key=
                    (int)$service['service_id'].
                    '|'.
                    strtolower(trim((string)$service['clinic_name']));
                $unique[$key]=$service;
            }
            $services=array_values($unique);
            if(!$services){
                    webhookResponse(
                        'I could not find '.$serviceParameter.
                    ' at the clinic or clinics you mentioned in EasyDoc.'
                );
            }
        }
        
        $priceStmt=$db->prepare("
            SELECT
                variant_name,
                price_type,
                price_min,
                price_max,
                price_unit
            FROM clinic_service_prices
            WHERE clinic_service_id=?
            ORDER BY sort_order ASC,id ASC
        ");
        $results=[];
        foreach($services as $service){
                $priceStmt->execute([
                    (int)$service['service_id']
            ]);
            $prices=$priceStmt->fetchAll(PDO::FETCH_ASSOC);
            if(!$prices)continue;
            $clinicPrices=[];
            foreach($prices as $price){
                    $min=(float)$price['price_min'];
                $max=
                    $price['price_max']!==null
                    ?(float)$price['price_max']
                    :null;
                $type=$price['price_type']??'fixed';
                $variant=cleanText(
                        $price['variant_name']??''
                );
                $unit=cleanText(
                        $price['price_unit']??''
                );
                $clinicPrices[]=[
                        'text'=>formatPrice(
                            $min,
                        $max,
                        $type,
                        $unit,
                        $variant
                    ),
                    'min'=>$min
                ];
            }
            if(!$clinicPrices)continue;
            $results[]=[
                    'clinic_name'=>cleanText(
                        $service['clinic_name']??''
                ),
                'prices'=>$clinicPrices,
                'lowest'=>min(
                        array_column($clinicPrices,'min')
                )
            ];
        }
        if(!$results){
                webhookResponse(
                    'I found '.$serviceParameter.
                ', but there are no prices listed yet.'
            );
        }
       
        $uniqueResults=[];
        foreach($results as $result){
                $key=strtolower($result['clinic_name']);
            $uniqueResults[$key]=$result;
        }
        $results=array_values($uniqueResults);
       
        if(count($clinicParameters)>=2){
           
            $orderedResults=[];
            foreach($clinicParameters as $requestedClinic){
                    foreach($results as $result){
                        if(
                            strcasecmp(
                                $result['clinic_name'],
                            $requestedClinic
                        )===0||
                        stripos(
                                $result['clinic_name'],
                            $requestedClinic
                        )!==false||
                        stripos(
                                $requestedClinic,
                            $result['clinic_name']
                        )!==false
                    ){
                            $orderedResults[]=$result;
                        break;
                    }
                }
            }
            if(count($orderedResults)<2){
                    webhookResponse(
                        'I could only find price information for '.
                    count($orderedResults).
                    ' of the clinics you mentioned.'
                );
            }
            $results=$orderedResults;
            $message=
                'Here is the price comparison for '.
                $serviceParameter.':';
            $lowestPrice=null;
            $cheapestClinic='';
            foreach($results as $result){
                    $priceParts=[];
                foreach($result['prices'] as $price){
                        $priceParts[]=$price['text'];
                }
                $message.=
                    ' '.
                    $result['clinic_name'].
                    ' — '.
                    implode(', ',$priceParts).
                    '.';
                if(
                        $lowestPrice===null||
                    $result['lowest']<$lowestPrice
                ){
                        $lowestPrice=$result['lowest'];
                    $cheapestClinic=$result['clinic_name'];
                }
            }
            $message.=
                ' '.$cheapestClinic.
                ' has the lowest listed starting price.';
            webhookResponse(
                    $message,
                [
                        'intent'=>'ComparePrice',
                    'service'=>$serviceParameter,
                    'clinic_count'=>count($results),
                    'cheapest_clinic'=>$cheapestClinic
                ]
            );
        }
        
        usort(
                $results,
            function($a,$b){
                    return $a['lowest']<=>$b['lowest'];
            }
        );
        $total=count($results);
        $isCheapestQuestion=
            stripos($queryText,'cheapest')!==false||
            stripos($queryText,'cheaper')!==false||
            stripos($queryText,'lowest price')!==false;
        if($isCheapestQuestion){
                $cheapest=$results[0];
            $priceParts=[];
            foreach($cheapest['prices'] as $price){
                    $priceParts[]=$price['text'];
            }
            $message=
                'The lowest listed price for '.
                $serviceParameter.
                ' is at '.
                $cheapest['clinic_name'].
                ' — '.
                implode(', ',$priceParts).
                '.';
            webhookResponse(
                    $message,
                [
                        'intent'=>'ComparePrice',
                    'service'=>$serviceParameter,
                    'result_count'=>$total,
                    'cheapest_clinic'=>$cheapest['clinic_name']
                ]
            );
        }
        $shown=array_slice($results,0,5);
        $message=
            'Top '.
            count($shown).
            ' lowest listed prices for '.
            $serviceParameter.':';
        $rank=1;
        foreach($shown as $result){
                $priceParts=[];
            foreach($result['prices'] as $price){
                    $priceParts[]=$price['text'];
            }
            $message.=
                ' '.
                $rank.
                '. '.
                $result['clinic_name'].
                ' — '.
                implode(', ',$priceParts).
                '.';
            $rank++;
        }
        $message.=
            ' Showing '.
            count($shown).
            ' of '.
            $total.
            ' clinics with listed prices.';
        webhookResponse(
                $message,
            [
                    'intent'=>'ComparePrice',
                'service'=>$serviceParameter,
                'result_count'=>$total
            ]
        );
    }

    /* CHEAPER CLINIC */
if($intent==='CheaperClinic'){

    /*
     * Get service from previous ComparePrice context.
     */
    $serviceParameter=getContextParameter(
        $outputContexts,
        'compareprice',
        ['service','service-name','service_name','treatment','treatment_name']
    );

    /*
     * Get the clinic list from previous ComparePrice context.
     */
    $clinicParameters=getContextParameterList(
        $outputContexts,
        'compareprice',
        'clinic'
    );

    if($serviceParameter===''){
        webhookResponse(
            'Which dental service would you like me to compare?'
        );
    }

    /*
     * Find the service at the requested clinics.
     */
    $serviceStmt=$db->prepare("
        SELECT
            cs.id AS service_id,
            cs.service_name,
            c.id AS clinic_id,
            c.name AS clinic_name
        FROM clinic_services cs
        INNER JOIN clinics c ON c.id=cs.clinic_id
        WHERE c.is_active=1
          AND LOWER(cs.service_name) LIKE LOWER(?)
        ORDER BY
            CASE
                WHEN LOWER(cs.service_name)=LOWER(?) THEN 0
                ELSE 1
            END,
            c.name ASC
        LIMIT 50
    ");

    $serviceStmt->execute([
        '%'.$serviceParameter.'%',
        $serviceParameter
    ]);

    $services=$serviceStmt->fetchAll(PDO::FETCH_ASSOC);

    if(!$services){
        webhookResponse(
            'I could not find "'.$serviceParameter.'" as an available service in EasyDoc.'
        );
    }

    /*
     * If the previous comparison included specific clinics,
     * only use those clinics.
     */
    if($clinicParameters){

        $filtered=[];

        foreach($clinicParameters as $requestedClinic){

            foreach($services as $service){

                $clinicName=trim(
                    (string)$service['clinic_name']
                );

                if(
                    strcasecmp($clinicName,$requestedClinic)===0||
                    stripos($clinicName,$requestedClinic)!==false||
                    stripos($requestedClinic,$clinicName)!==false
                ){
                    $filtered[]=$service;
                    break;
                }
            }
        }

        $services=$filtered;
    }

    if(count($services)<2){

        webhookResponse(
            'I need at least two clinics with listed prices to compare them.'
        );
    }

    /*
     * Get prices for each matched clinic.
     */
    $priceStmt=$db->prepare("
        SELECT
            variant_name,
            price_type,
            price_min,
            price_max,
            price_unit
        FROM clinic_service_prices
        WHERE clinic_service_id=?
        ORDER BY sort_order ASC,id ASC
    ");

    $results=[];

    foreach($services as $service){

        $priceStmt->execute([
            (int)$service['service_id']
        ]);

        $prices=$priceStmt->fetchAll(PDO::FETCH_ASSOC);

        if(!$prices){
            continue;
        }

        $lowestPrice=null;

        foreach($prices as $price){

            $min=(float)$price['price_min'];

            if(
                $lowestPrice===null||
                $min<$lowestPrice
            ){
                $lowestPrice=$min;
            }
        }

        if($lowestPrice===null){
            continue;
        }

        $results[]=[
            'clinic_name'=>cleanText(
                $service['clinic_name']
            ),
            'lowest'=>$lowestPrice
        ];
    }

    if(count($results)<2){

        webhookResponse(
            'I could not find enough listed prices to determine which clinic is cheaper for '.
            $serviceParameter.'.'
        );
    }

    /*
     * Cheapest first.
     */
    usort(
        $results,
        function($a,$b){
            return $a['lowest']<=>$b['lowest'];
        }
    );

    $cheapest=$results[0];

    /*
     * Handle a tie.
     */
    $samePrice=[];

    foreach($results as $result){

        if(
            (float)$result['lowest']===
            (float)$cheapest['lowest']
        ){
            $samePrice[]=$result['clinic_name'];
        }
    }

    if(count($samePrice)>1){

        webhookResponse(
            'The lowest listed starting price for '.
            $serviceParameter.
            ' is RM '.
            number_format($cheapest['lowest'],2).
            ' at '.
            implode(' and ',$samePrice).
            '.',
            [
                'intent'=>'CheaperClinic',
                'service'=>$serviceParameter,
                'cheapest_clinics'=>$samePrice,
                'price'=>$cheapest['lowest']
            ]
        );
    }

    $message=
        $cheapest['clinic_name'].
        ' is cheaper for '.
        $serviceParameter.
        ' with a lowest listed starting price of RM '.
        number_format($cheapest['lowest'],2).
        '.';

    webhookResponse(
        $message,
        [
            'intent'=>'CheaperClinic',
            'service'=>$serviceParameter,
            'cheapest_clinic'=>$cheapest['clinic_name'],
            'price'=>$cheapest['lowest']
        ]
    );
}

    /* CHECK AVAILABLE TIME */
if($intent==='CheckAvailableTime'){

    /*
     * Try current parameters first.
     * If they are not available, retrieve them
     * from the previous checkavailability context.
     */
    $clinicParameter=getScalarParameter(
        $parameters,
        ['clinic','clinic-name','clinic_name']
    );

    if($clinicParameter===''){
        $clinicParameter=getContextParameter(
            $outputContexts,
            'checkavailability',
            ['clinic','clinic-name','clinic_name']
        );
    }

    $dateParameter=getScalarParameter(
        $parameters,
        ['date-time','date_time','datetime','date']
    );

    if($dateParameter===''){
        $dateParameter=getContextParameter(
            $outputContexts,
            'checkavailability',
            ['date-time','date_time','datetime','date']
        );
    }

    if($clinicParameter===''){
        webhookResponse(
            'Which clinic would you like me to check?'
        );
    }

    /*
     * Use requested date when available.
     * Otherwise use today.
     */
    $timezone=new DateTimeZone('Asia/Hong_Kong');

    if($dateParameter!==''){

        try{
            $requestedDate=new DateTime(
                $dateParameter,
                $timezone
            );
        }catch(Throwable $e){
            $requestedDate=new DateTime(
                'now',
                $timezone
            );
        }

    }else{

        $requestedDate=new DateTime(
            'now',
            $timezone
        );
    }

    $dateValue=$requestedDate->format('Y-m-d');
    $dayName=$requestedDate->format('l');

    /*
     * Find the requested active clinic.
     */
    $clinicStmt=$db->prepare("
        SELECT id,name
        FROM clinics
        WHERE is_active=1
          AND LOWER(name)=LOWER(?)
        LIMIT 1
    ");

    $clinicStmt->execute([
        $clinicParameter
    ]);

    $clinic=$clinicStmt->fetch(PDO::FETCH_ASSOC);

    if(!$clinic){

        $clinicStmt=$db->prepare("
            SELECT id,name
            FROM clinics
            WHERE is_active=1
              AND LOWER(name) LIKE LOWER(?)
            ORDER BY name ASC
            LIMIT 1
        ");

        $clinicStmt->execute([
            '%'.$clinicParameter.'%'
        ]);

        $clinic=$clinicStmt->fetch(PDO::FETCH_ASSOC);
    }

    if(!$clinic){

        webhookResponse(
            'I could not find an active clinic named "'.
            $clinicParameter.
            '" in EasyDoc.'
        );
    }

    $clinicId=(int)$clinic['id'];
    $clinicName=cleanText($clinic['name']);

    /*
     * Get active doctors at this clinic.
     */
    $doctorStmt=$db->prepare("
        SELECT
            d.id AS doctor_id,
            d.full_name AS doctor_name
        FROM doctors d
        WHERE d.clinic_id=?
          AND d.is_active=1
        ORDER BY d.full_name ASC
    ");

    $doctorStmt->execute([
        $clinicId
    ]);

    $doctors=$doctorStmt->fetchAll(PDO::FETCH_ASSOC);

    if(!$doctors){

        webhookResponse(
            'There are currently no active doctors at '.
            $clinicName.'.'
        );
    }

    $availableTimes=[];

    foreach($doctors as $doctor){

        $doctorId=(int)$doctor['doctor_id'];

        /*
         * Skip doctor if on leave.
         */
        $leaveStmt=$db->prepare("
            SELECT id
            FROM doctor_leaves
            WHERE doctor_id=?
              AND clinic_id=?
              AND leave_date=?
            LIMIT 1
        ");

        $leaveStmt->execute([
            $doctorId,
            $clinicId,
            $dateValue
        ]);

        if($leaveStmt->fetch(PDO::FETCH_ASSOC)){
            continue;
        }

        /*
         * Get doctor's schedule.
         */
        $scheduleStmt=$db->prepare("
            SELECT start_time,end_time
            FROM doctor_schedules
            WHERE doctor_id=?
              AND clinic_id=?
              AND day_of_week=?
            ORDER BY start_time ASC
        ");

        $scheduleStmt->execute([
            $doctorId,
            $clinicId,
            $dayName
        ]);

        $schedules=$scheduleStmt->fetchAll(PDO::FETCH_ASSOC);

        if(!$schedules){
            continue;
        }

        /*
         * Get appointments blocking the doctor.
         */
        $appointmentStmt=$db->prepare("
            SELECT appointment_time,end_time
            FROM appointments
            WHERE doctor_id=?
              AND clinic_id=?
              AND appointment_date=?
              AND status IN('pending','approved')
            ORDER BY appointment_time ASC
        ");

        $appointmentStmt->execute([
            $doctorId,
            $clinicId,
            $dateValue
        ]);

        $appointments=$appointmentStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach($schedules as $schedule){

            $scheduleStart=timeToMinutes(
                $schedule['start_time']
            );

            $scheduleEnd=timeToMinutes(
                $schedule['end_time']
            );

            if($scheduleStart>=$scheduleEnd){
                continue;
            }

            $currentStart=$scheduleStart;

            foreach($appointments as $appointment){

                $appointmentStart=timeToMinutes(
                    $appointment['appointment_time']
                );

                $appointmentEnd=timeToMinutes(
                    $appointment['end_time']
                );

                if(
                    $appointmentEnd<=$scheduleStart ||
                    $appointmentStart>=$scheduleEnd
                ){
                    continue;
                }

                $appointmentStart=max(
                    $appointmentStart,
                    $scheduleStart
                );

                $appointmentEnd=min(
                    $appointmentEnd,
                    $scheduleEnd
                );

                if($currentStart<$appointmentStart){

                    $slotStart=$currentStart;

                    if($dateValue===date('Y-m-d')){

                        $currentTime=
                            ((int)date('H')*60)+
                            (int)date('i');

                        if($slotStart<$currentTime){
                            $slotStart=$currentTime;
                        }

                        if($slotStart%30!==0){
                            $slotStart+=
                                30-($slotStart%30);
                        }
                    }

                    if(
                        $slotStart+30<=$appointmentStart
                    ){
                        $availableTimes[]=$slotStart;
                    }
                }

                if($appointmentEnd>$currentStart){
                    $currentStart=$appointmentEnd;
                }
            }

            /*
             * Free time after final appointment.
             */
            if($currentStart<$scheduleEnd){

                $slotStart=$currentStart;

                if($dateValue===date('Y-m-d')){

                    $currentTime=
                        ((int)date('H')*60)+
                        (int)date('i');

                    if($slotStart<$currentTime){
                        $slotStart=$currentTime;
                    }

                    if($slotStart%30!==0){
                        $slotStart+=
                            30-($slotStart%30);
                    }
                }

                if($slotStart+30<=$scheduleEnd){
                    $availableTimes[]=$slotStart;
                }
            }
        }
    }

    $availableTimes=array_values(
        array_unique($availableTimes)
    );

    sort($availableTimes);

    if(!$availableTimes){

        webhookResponse(
            'There are no available appointment times at '.
            $clinicName.
            ' on '.
            $requestedDate->format('d M Y').
            '.'
        );
    }

    /*
     * Show available times.
     */
    $shown=array_slice(
        $availableTimes,
        0,
        10
    );

    $formattedTimes=[];

    foreach($shown as $time){
        $formattedTimes[]=minutesToTime($time);
    }

    $message=
        'The available appointment times at '.
        $clinicName.
        ' on '.
        $requestedDate->format('d M Y').
        ' are: '.
        implode(', ',$formattedTimes).
        '.';

    webhookResponse(
        $message,
        [
            'intent'=>'CheckAvailableTime',
            'clinic'=>$clinicName,
            'date'=>$dateValue,
            'available_times'=>$formattedTimes
        ]
    );
}

    /* CHECK DOCTOR AVAILABILITY */
    if($intent==='CheckDoctorAvailability'){
       
        $clinicParameter=getScalarParameter(
                $parameters,
            ['clinic','clinic-name','clinic_name']
        );
        $dateParameter=getScalarParameter(
                $parameters,
            ['date-time','date_time','datetime','date']
        );
      
        $timezone=new DateTimeZone('Asia/Hong_Kong');
        $now=new DateTime('now',$timezone);
        if($dateParameter!==''){
                try{
                    $requestedDate=new DateTime(
                        $dateParameter,
                    $timezone
                );
                $requestedDate->setTimezone($timezone);
                $requestedDate->setTime(0,0,0);
            }catch(Throwable $e){
                    $requestedDate=clone $now;
                $requestedDate->setTime(0,0,0);
            }
        }else{
                $requestedDate=clone $now;
            $requestedDate->setTime(0,0,0);
        }

        $daysToCheck=$dateParameter!=='' ? 1 : 14;
        $bestSlots=[];
        for($dayOffset=0;$dayOffset<$daysToCheck;$dayOffset++){
                $date=clone $requestedDate;
            if($dayOffset>0){
                    $date->modify('+'.$dayOffset.' day');
            }
            $dateValue=$date->format('Y-m-d');
            $dayName=$date->format('l');
     
            if($clinicParameter!==''){
                    $clinicStmt=$db->prepare("
                    SELECT id,name
                    FROM clinics
                    WHERE is_active=1
                      AND LOWER(name)=LOWER(?)
                    LIMIT 1
                ");
                $clinicStmt->execute([
                        $clinicParameter
                ]);
                $clinic=$clinicStmt->fetch(PDO::FETCH_ASSOC);
                if(!$clinic){
                        $clinicStmt=$db->prepare("
                        SELECT id,name
                        FROM clinics
                        WHERE is_active=1
                          AND LOWER(name) LIKE LOWER(?)
                        ORDER BY name ASC
                        LIMIT 1
                    ");
                    $clinicStmt->execute([
                            '%'.$clinicParameter.'%'
                    ]);
                    $clinic=$clinicStmt->fetch(PDO::FETCH_ASSOC);
                }
                if(!$clinic){
                        webhookResponse(
                            'I could not find an active clinic named "'.
                        $clinicParameter.
                        '" in EasyDoc.'
                    );
                }
                $doctorStmt=$db->prepare("
                    SELECT
                        d.id AS doctor_id,
                        d.full_name AS doctor_name,
                        d.clinic_id,
                        c.name AS clinic_name
                    FROM doctors d
                    INNER JOIN clinics c ON c.id=d.clinic_id
                    WHERE d.is_active=1
                      AND c.is_active=1
                      AND d.clinic_id=?
                    ORDER BY d.full_name ASC
                ");
                $doctorStmt->execute([
                        (int)$clinic['id']
                ]);
            }else{
              
                $doctorStmt=$db->query("
                    SELECT
                        d.id AS doctor_id,
                        d.full_name AS doctor_name,
                        d.clinic_id,
                        c.name AS clinic_name
                    FROM doctors d
                    INNER JOIN clinics c ON c.id=d.clinic_id
                    WHERE d.is_active=1
                      AND c.is_active=1
                    ORDER BY c.name ASC,d.full_name ASC
                ");
            }
            $doctors=$doctorStmt->fetchAll(PDO::FETCH_ASSOC);
            if(!$doctors){
                    continue;
            }
            foreach($doctors as $doctor){
                    $doctorId=(int)$doctor['doctor_id'];
                $clinicId=(int)$doctor['clinic_id'];
        
                $leaveStmt=$db->prepare("
                    SELECT id
                    FROM doctor_leaves
                    WHERE doctor_id=?
                      AND clinic_id=?
                      AND leave_date=?
                    LIMIT 1
                ");
                $leaveStmt->execute([
                        $doctorId,
                    $clinicId,
                    $dateValue
                ]);
                if($leaveStmt->fetch(PDO::FETCH_ASSOC)){
                        continue;
                }
              
                $scheduleStmt=$db->prepare("
                    SELECT start_time,end_time
                    FROM doctor_schedules
                    WHERE doctor_id=?
                      AND clinic_id=?
                      AND day_of_week=?
                    ORDER BY start_time ASC
                ");
                $scheduleStmt->execute([
                        $doctorId,
                    $clinicId,
                    $dayName
                ]);
                $schedules=$scheduleStmt->fetchAll(PDO::FETCH_ASSOC);
                if(!$schedules){
                        continue;
                }
              
                $appointmentStmt=$db->prepare("
                    SELECT
                        appointment_time,
                        end_time,
                        duration_minutes
                    FROM appointments
                    WHERE doctor_id=?
                      AND clinic_id=?
                      AND appointment_date=?
                      AND status IN('pending','approved')
                    ORDER BY appointment_time ASC
                ");
                $appointmentStmt->execute([
                        $doctorId,
                    $clinicId,
                    $dateValue
                ]);
                $appointments=$appointmentStmt->fetchAll(PDO::FETCH_ASSOC);
                foreach($schedules as $schedule){
                        $scheduleStart=timeToMinutes(
                            $schedule['start_time']
                    );
                    $scheduleEnd=timeToMinutes(
                            $schedule['end_time']
                    );
                    if($scheduleStart>=$scheduleEnd){
                            continue;
                    }
                   
                    $occupied=[];
                    foreach($appointments as $appointment){
                            $appointmentStart=timeToMinutes(
                                $appointment['appointment_time']
                        );
                        if(!empty($appointment['end_time'])){
                                $appointmentEnd=timeToMinutes(
                                    $appointment['end_time']
                            );
                        }else{
                                $duration=(int)(
                                    $appointment['duration_minutes']??30
                            );
                            if($duration<=0){
                                    $duration=30;
                            }
                            $appointmentEnd=
                                $appointmentStart+$duration;
                        }
                        if(
                                $appointmentEnd<=$scheduleStart ||
                            $appointmentStart>=$scheduleEnd
                        ){
                                continue;
                        }
                        $occupied[]=[
                                'start'=>max(
                                    $appointmentStart,
                                $scheduleStart
                            ),
                            'end'=>min(
                                    $appointmentEnd,
                                $scheduleEnd
                            )
                        ];
                    }
                    
                    usort(
                            $occupied,
                        function($a,$b){
                                return $a['start']<=>$b['start'];
                        }
                    );
                  
                    $merged=[];
                    foreach($occupied as $busy){
                            if(!$merged){
                                $merged[]=$busy;
                            continue;
                        }
                        $last=count($merged)-1;
                        if(
                                $busy['start']<=$merged[$last]['end']
                        ){
                                $merged[$last]['end']=max(
                                    $merged[$last]['end'],
                                $busy['end']
                            );
                        }else{
                                $merged[]=$busy;
                        }
                    }
                   
                    $freeStart=$scheduleStart;
                    foreach($merged as $busy){
                            if($freeStart<$busy['start']){
                                $candidate=$freeStart;
                            
                            if($dateValue===$now->format('Y-m-d')){
                                    $currentMinutes=
                                    ((int)$now->format('H')*60)+
                                    (int)$now->format('i');
                                if($candidate<$currentMinutes){
                                        $candidate=$currentMinutes;
                                }
                               
                                if($candidate%30!==0){
                                        $candidate+=
                                        30-($candidate%30);
                                }
                            }
                            
                            if(
                                    $candidate+30<=$busy['start'] &&
                                $candidate+30<=$scheduleEnd
                            ){
                                    $bestSlots[]=[
                                        'date'=>$dateValue,
                                    'formatted_date'=>$date->format('d M Y'),
                                    'time'=>$candidate,
                                    'clinic_id'=>$clinicId,
                                    'clinic_name'=>$doctor['clinic_name'],
                                    'doctor_id'=>$doctorId,
                                    'doctor_name'=>$doctor['doctor_name']
                                ];
                            }
                        }
                        if($busy['end']>$freeStart){
                                $freeStart=$busy['end'];
                        }
                    }
                    
                    if($freeStart<$scheduleEnd){
                            $candidate=$freeStart;
                        if($dateValue===$now->format('Y-m-d')){
                                $currentMinutes=
                                ((int)$now->format('H')*60)+
                                (int)$now->format('i');
                            if($candidate<$currentMinutes){
                                    $candidate=$currentMinutes;
                            }
                            if($candidate%30!==0){
                                    $candidate+=
                                    30-($candidate%30);
                            }
                        }
                        if(
                                $candidate+30<=$scheduleEnd
                        ){
                                $bestSlots[]=[
                                    'date'=>$dateValue,
                                'formatted_date'=>$date->format('d M Y'),
                                'time'=>$candidate,
                                'clinic_id'=>$clinicId,
                                'clinic_name'=>$doctor['clinic_name'],
                                'doctor_id'=>$doctorId,
                                'doctor_name'=>$doctor['doctor_name']
                            ];
                        }
                    }
                }
            }
           
            if($dateParameter!=='' && $bestSlots){
                    break;
            }
            if($dateParameter==='' && $bestSlots){
                    break;
            }
        }
        
        if(!$bestSlots){
                if($clinicParameter!=='' && $dateParameter!==''){
                    webhookResponse(
                        'There are no available appointment slots at '.
                    $clinicParameter.
                    ' on '.
                    $requestedDate->format('d M Y').
                    '.'
                );
            }
            if($dateParameter!==''){
                    webhookResponse(
                        'There are no available appointment slots on '.
                    $requestedDate->format('d M Y').
                    '.'
                );
            }
            if($clinicParameter!==''){
                    webhookResponse(
                        'I could not find any available appointment slots at '.
                    $clinicParameter.
                    ' in the next 14 days.'
                );
            }
            webhookResponse(
                    'I could not find any available appointment slots in the next 14 days.'
            );
        }
        
        usort(
                $bestSlots,
            function($a,$b){
                    $dateCompare=
                    strcmp($a['date'],$b['date']);
                if($dateCompare!==0){
                        return $dateCompare;
                }
                if($a['time']!==$b['time']){
                        return $a['time']<=>$b['time'];
                }
                return strcmp(
                        $a['clinic_name'],
                    $b['clinic_name']
                );
            }
        );
        
        $uniqueSlots=[];
        foreach($bestSlots as $slot){
                $key=
                $slot['date'].'|'.
                $slot['time'].'|'.
                $slot['clinic_id'].'|'.
                $slot['doctor_id'];
            $uniqueSlots[$key]=$slot;
        }
        $bestSlots=array_values($uniqueSlots);
        $first=$bestSlots[0];
        
        if($dateParameter!==''){
                $message=
                $first['clinic_name'].
                ' has available appointment slots on '.
                $first['formatted_date'].
                '.';
        }else{
                $message=
                'The next available appointment is on '.
                $first['formatted_date'].
                ' at '.
                minutesToTime($first['time']).
                ' at '.
                $first['clinic_name'].
                '.';
        }
        if(!empty($first['doctor_name'])){
                $message.=' An available doctor is '.$first['doctor_name'].'.';
        }
       
        $shown=0;
        foreach($bestSlots as $slot){
                if(
                    $slot['date']===$first['date'] &&
                $slot['time']===$first['time'] &&
                $slot['clinic_id']===$first['clinic_id'] &&
                $slot['doctor_id']===$first['doctor_id']
            ){
                    continue;
            }
            $message.=
                ' Another available time is '.
                minutesToTime($slot['time']).
                ' at '.
                $slot['clinic_name'].
                '.';
            $shown++;
            if($shown>=2){
                    break;
            }
        }
        webhookResponse(
                $message,
            [
                    'intent'=>'CheckDoctorAvailability',
                'clinic'=>$first['clinic_name'],
                'clinic_id'=>$first['clinic_id'],
                'date'=>$first['date'],
                'time'=>minutesToTime($first['time']),
                'doctor'=>$first['doctor_name'],
                'doctor_id'=>$first['doctor_id'],
                'requested_date'=>$dateParameter
            ]
        );
    }

    /* CLINIC COUNT */
    if($intent==='ClinicCount'){
            $stmt=$db->query("SELECT COUNT(*) FROM clinics WHERE is_active=1");
        $clinicCount=(int)$stmt->fetchColumn();
        if($clinicCount===0){
                webhookResponse('There are currently no active clinics available in EasyDoc.',['intent'=>'ClinicCount','count'=>0]);
        }
        webhookResponse(
                'There are currently '.$clinicCount.' active clinics available in EasyDoc.',
            ['intent'=>'ClinicCount','count'=>$clinicCount]
        );
    }

    
    /* BOOKING HELP */
    if($intent==='BookingHelp'){
        webhookResponse(
            'To book an appointment, go to Find Clinics, choose a clinic and service, then select an available date and time. EasyDoc will assign the appropriate doctor based on availability, and the clinic will review your appointment request.'
        );
    }

    /* RESCHEDULE HELP */
    if($intent==='RescheduleHelp'){
        webhookResponse(
            'To reschedule an appointment, open My Appointments and select the appointment you want to change. You can update the appointment details while the appointment is eligible for editing.'
        );
    }

    /* GENERAL EASYDOC */
    if($intent==='GeneralEasyDoc'){
        webhookResponse(
            'I can help you with appointments, appointment status, clinics, services, price comparisons, booking and rescheduling.'
        );
    }

    /* APPOINTMENT REQUEST HELP */
    if($intent==='AppointmentRequestHelp'){
        webhookResponse(
            'Appointments are submitted as requests so the clinic can review the selected time and confirm availability before approving the appointment.'
        );
    }

    /* CANCEL APPOINTMENT HELP */
    if($intent==='CancelAppointmentHelp'){
        webhookResponse(
            'I can help you with cancelling your appointment. Go to My Appointments, select the appointment you want to cancel, and choose the cancel option while it is still pending or approved.'
        );
    }

    /* EDIT PROFILE HELP */
    if($intent==='EditProfileHelp'){
        webhookResponse(
            'I can help you with editing your profile. Go to your Profile page to update your personal information.'
        );
    }

    /* HEALTH RECORD HELP */
    if($intent==='HealthRecordHelp'){
        webhookResponse(
            'Health records keep a record of your completed appointments and related treatment information in EasyDoc. You can view them from the Health Records section.'
        );
    }

    /* NOTIFICATION HELP */
    if($intent==='NotificationHelp'){
        webhookResponse(
            'Notifications keep you updated about important appointment and system updates in EasyDoc.'
        );
    }

    /* REVIEW HELP */
    if($intent==='ReviewHelp'){
        webhookResponse(
            'I can help you understand how to rate and review a clinic on EasyDoc. Once your appointment is completed, you can leave a rating and review from that appointment in My Appointments or Health Records.'
        );
    }

    /* SEARCH HELP */
    if($intent==='SearchHelp'){
        webhookResponse(
            'The search feature helps you find clinics and dental services available on EasyDoc.'
        );
    }

    /* SERVICE PRICE HELP */
    if($intent==='ServicePriceHelp'){
        webhookResponse(
            'You can view available treatments and their prices from the clinic\'s service section on EasyDoc.'
        );
    }

    /* TIMESLOT UNAVAILABLE */
    if($intent==='TimeslotUnavailable'){
        webhookResponse(
            'The timeslot may no longer be available because another patient has already selected it. Please choose a different available time.'
        );
    }

    /* SMALL TALK */
    if($intent==='SmallTalk'){
        webhookResponse(
            'Hi! 👋 How can I help you with EasyDoc today?'
        );
    }

    webhookResponse(
        'I can help with appointments, clinics, services, price comparisons, booking and rescheduling. What would you like to know?'
    );

}catch(Throwable $e){
    error_log(
        '[EasyDoc Dialogflow Webhook] '.
        date('Y-m-d H:i:s').
        ' | '.
        $e->getFile().':'.
        $e->getLine().
        ' | '.
        $e->getMessage()
    );

    webhookResponse('Sorry, I could not process your request right now.');
}
?>