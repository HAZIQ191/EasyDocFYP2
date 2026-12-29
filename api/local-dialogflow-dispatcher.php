<?php
/**
 * Local Dialogflow Dispatcher
 * Dispatches simulated Dialogflow requests to dialogflow-webhook.php locally via internal curl
 */

function dispatchLocalDialogflow(int $patientId, string $message, ?float $latitude = null, ?float $longitude = null, ?string $forcedIntent = null, array $extraParameters = []): array {
    require_once __DIR__ . '/local-intent-matcher.php';

    if ($forcedIntent) {
        $intent = $forcedIntent;
        $parameters = $extraParameters;
    } else {
        $matched = matchLocalIntent($message, $latitude, $longitude);
        $intent = $matched['intent'];
        $parameters = array_merge($matched['parameters'], $extraParameters);
    }

    $payload = [
        'responseId' => 'local-' . bin2hex(random_bytes(6)),
        'queryResult' => [
            'queryText' => $message,
            'intent' => [
                'name' => 'projects/easydocai-bkeh/agent/intents/' . $intent,
                'displayName' => $intent
            ],
            'parameters' => $parameters,
            'outputContexts' => []
        ],
        'originalDetectIntentRequest' => [
            'source' => 'easydoc_web',
            'payload' => [
                'patient_id' => $patientId,
                'role' => 'patient',
                'source' => 'easydoc_web',
                'latitude' => $latitude,
                'longitude' => $longitude,
                'easydoc' => [
                    'patient_id' => $patientId,
                    'latitude' => $latitude,
                    'longitude' => $longitude
                ]
            ]
        ]
    ];

    // Call dialogflow-webhook.php locally via cURL
    $webhookUrl = 'http://127.0.0.1/EasyDoc_FYP2-mainnn/api/dialogflow-webhook.php';
    
    $ch = curl_init($webhookUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($response && $httpCode === 200) {
        $data = json_decode($response, true);
        if (is_array($data) && !empty($data['fulfillmentText'])) {
            return [
                'success' => true,
                'message' => $data['fulfillmentText'],
                'intent' => $intent,
                'payload' => $data['payload'] ?? null
            ];
        }
    }

    // Direct database fallback if cURL fails (e.g. server port / loopback restriction)
    return executeDirectFallback($patientId, $intent, $message, $latitude, $longitude);
}

function executeDirectFallback(int $patientId, string $intent, string $message, ?float $latitude, ?float $longitude): array {
    $db = getDB();

    if ($intent === 'CheckAppointment') {
        if ($patientId <= 0) {
            return ['success' => true, 'message' => 'I need your EasyDoc account information to check your appointment.', 'intent' => 'CheckAppointment'];
        }

        $stmt = $db->prepare("
            SELECT a.id, a.appointment_date, a.appointment_time, a.end_time, a.service, a.status,
                   d.full_name AS doctor_name, c.name AS clinic_name
            FROM appointments a
            LEFT JOIN doctors d ON a.doctor_id=d.id
            LEFT JOIN clinics c ON a.clinic_id=c.id
            WHERE a.patient_id=? AND a.appointment_date>=CURDATE()
            AND a.status IN('pending','approved')
            ORDER BY a.appointment_date ASC, a.appointment_time ASC, a.id ASC
            LIMIT 1
        ");
        $stmt->execute([$patientId]);
        $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$appointment) {
            return ['success' => true, 'message' => 'You do not have any upcoming appointments in EasyDoc.', 'intent' => 'CheckAppointment'];
        }

        $date = date('d M Y', strtotime($appointment['appointment_date']));
        $time = date('g:i A', strtotime($appointment['appointment_time']));
        $msg = 'Your next appointment is on ' . $date . ' at ' . $time;
        if (!empty($appointment['doctor_name'])) $msg .= ' with ' . $appointment['doctor_name'];
        if (!empty($appointment['clinic_name'])) $msg .= ' at ' . $appointment['clinic_name'];
        if (!empty($appointment['service'])) $msg .= ' for ' . $appointment['service'];
        $msg .= '.';

        return ['success' => true, 'message' => $msg, 'intent' => 'CheckAppointment'];
    }

    if ($intent === 'AppointmentStatus') {
        if ($patientId <= 0) {
            return ['success' => true, 'message' => 'I need your EasyDoc account information to check your appointment status.', 'intent' => 'AppointmentStatus'];
        }

        $stmt = $db->prepare("
            SELECT a.id, a.appointment_date, a.appointment_time, a.status, a.service,
                   d.full_name AS doctor_name, c.name AS clinic_name
            FROM appointments a
            LEFT JOIN doctors d ON a.doctor_id=d.id
            LEFT JOIN clinics c ON a.clinic_id=c.id
            WHERE a.patient_id=?
            ORDER BY a.appointment_date DESC, a.appointment_time DESC, a.id DESC
            LIMIT 1
        ");
        $stmt->execute([$patientId]);
        $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$appointment) {
            return ['success' => true, 'message' => 'You do not have any appointment records in EasyDoc.', 'intent' => 'AppointmentStatus'];
        }

        $status = ucfirst(strtolower(trim((string)$appointment['status'])));
        $msg = 'Your latest appointment status is ' . $status . '.';
        if (!empty($appointment['appointment_date'])) {
            $msg .= ' It is scheduled for ' . date('d M Y', strtotime($appointment['appointment_date']));
            if (!empty($appointment['appointment_time'])) {
                $msg .= ' at ' . date('g:i A', strtotime($appointment['appointment_time']));
            }
        }
        if (!empty($appointment['doctor_name'])) $msg .= ' with ' . $appointment['doctor_name'];
        if (!empty($appointment['clinic_name'])) $msg .= ' at ' . $appointment['clinic_name'];
        $msg .= '.';

        return ['success' => true, 'message' => $msg, 'intent' => 'AppointmentStatus'];
    }

    if ($intent === 'BookingHelp') {
        return [
            'success' => true,
            'message' => 'To book an appointment, go to Find Clinics, choose a clinic and service, then select an available date and time. EasyDoc will assign the appropriate doctor based on availability, and the clinic will review your appointment request.',
            'intent' => 'BookingHelp'
        ];
    }

    if ($intent === 'RescheduleHelp') {
        return [
            'success' => true,
            'message' => 'To reschedule an appointment, open My Appointments and select the appointment you want to change. You can update the appointment details while the appointment is eligible for editing.',
            'intent' => 'RescheduleHelp'
        ];
    }

    if ($intent === 'CancelAppointmentHelp') {
        return [
            'success' => true,
            'message' => 'I can help you with cancelling your appointment. Go to My Appointments, select the appointment you want to cancel, and choose the cancel option while it is still pending or approved.',
            'intent' => 'CancelAppointmentHelp'
        ];
    }

    if ($intent === 'SmallTalk') {
        return [
            'success' => true,
            'message' => 'Hi! 👋 How can I help you with EasyDoc today?',
            'intent' => 'SmallTalk'
        ];
    }

    return [
        'success' => true,
        'message' => 'I can help you with appointments, clinics, services, price comparisons, booking and rescheduling. What would you like to know?',
        'intent' => $intent
    ];
}
