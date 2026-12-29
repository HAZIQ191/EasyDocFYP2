<?php
/**
 * Local Natural Language Intent Matcher for EasyDoc AI
 * Maps patient queries to Dialogflow intents and parameters when Google ADC is not configured.
 */

function matchLocalIntent(string $text, ?float $latitude = null, ?float $longitude = null): array {
    $q = trim(strtolower($text));
    // Clean up punctuation
    $qClean = trim(preg_replace('/[?!.,]/', ' ', $q));
    
    // 1. Cancel Appointment Help (must be checked before CheckAppointment because "cancel my appointment" contains "my appointment")
    if (
        preg_match('/\b(cancel|cancellation)\b.*\bappointment\b/i', $qClean) ||
        preg_match('/\bhow to cancel\b/i', $qClean)
    ) {
        return [
            'intent' => 'CancelAppointmentHelp',
            'parameters' => []
        ];
    }

    // 2. Reschedule Help
    if (
        preg_match('/\b(reschedule|change date|change time|postpone)\b/i', $qClean)
    ) {
        return [
            'intent' => 'RescheduleHelp',
            'parameters' => []
        ];
    }

    // 3. Booking Help
    if (
        preg_match('/\b(how to book|how do i book|book an appointment|booking help|make an appointment|schedule an appointment)\b/i', $qClean) ||
        $qClean === 'booking help' ||
        $qClean === 'book' ||
        $qClean === 'booking'
    ) {
        return [
            'intent' => 'BookingHelp',
            'parameters' => []
        ];
    }

    // 4. AppointmentStatus
    if (
        preg_match('/\b(status|confirmed|approved|pending|cancelled|canceled)\b/i', $qClean) &&
        preg_match('/\bappointment\b/i', $qClean) ||
        preg_match('/\bis my appointment\b/i', $qClean) ||
        $qClean === 'appointment status' ||
        $qClean === 'check appointment status'
    ) {
        return [
            'intent' => 'AppointmentStatus',
            'parameters' => []
        ];
    }

    // 5. CheckAppointment
    if (
        preg_match('/\b(when|what time|where)\b.*\b(next|my|upcoming)?\s*appointment\b/i', $qClean) ||
        preg_match('/\b(my appointment|next appointment|check appointment|view appointment|my next appointment|upcoming appointment)\b/i', $qClean) ||
        $qClean === 'my appointment' ||
        $qClean === 'when is my next appointment' ||
        $qClean === 'check appointment'
    ) {
        return [
            'intent' => 'CheckAppointment',
            'parameters' => []
        ];
    }

    // 6. Location / Distance / Closest Clinic
    if (
        preg_match('/\b(closest|nearest)\s+clinic\b/i', $qClean) ||
        preg_match('/\bclosest\b/i', $qClean)
    ) {
        return [
            'intent' => 'ClosestClinic',
            'parameters' => []
        ];
    }

    if (
        preg_match('/\b(near me|nearby|around me|close to me)\b/i', $qClean) ||
        $qClean === 'near me' ||
        $qClean === 'nearby'
    ) {
        return [
            'intent' => 'FindClinic',
            'parameters' => ['location' => 'near me']
        ];
    }

    if (preg_match('/\b(how far|distance|km|kilometers?)\b/i', $qClean)) {
        return [
            'intent' => 'ClinicDistance',
            'parameters' => []
        ];
    }

    // 7. Find Service / Services
    if (
        preg_match('/\b(what services|list services|available services|show services|treatment list|service list|services)\b/i', $qClean) ||
        $qClean === 'services' ||
        $qClean === 'service'
    ) {
        return [
            'intent' => 'FindService',
            'parameters' => []
        ];
    }

    // 8. Find Clinics
    if (
        preg_match('/\b(find clinic|find clinics|list clinics|show clinics|all clinics|what clinics|clinic list)\b/i', $qClean) ||
        $qClean === 'clinics' ||
        $qClean === 'clinic'
    ) {
        return [
            'intent' => 'FindClinic',
            'parameters' => []
        ];
    }

    // 9. Clinic Count
    if (preg_match('/\b(how many clinics|total clinics|number of clinics)\b/i', $qClean)) {
        return [
            'intent' => 'ClinicCount',
            'parameters' => []
        ];
    }

    // 10. Health Records
    if (preg_match('/\b(health record|medical record|treatment history|record)\b/i', $qClean)) {
        return [
            'intent' => 'HealthRecordHelp',
            'parameters' => []
        ];
    }

    // 11. Profile
    if (preg_match('/\b(edit profile|update profile|change password|profile)\b/i', $qClean)) {
        return [
            'intent' => 'EditProfileHelp',
            'parameters' => []
        ];
    }

    // 12. Reviews
    if (preg_match('/\b(review|rating|feedback|rate a clinic)\b/i', $qClean)) {
        return [
            'intent' => 'ReviewHelp',
            'parameters' => []
        ];
    }

    // 13. Notifications
    if (preg_match('/\b(notification|notifications|reminders?)\b/i', $qClean)) {
        return [
            'intent' => 'NotificationHelp',
            'parameters' => []
        ];
    }

    // 14. Small talk / Greetings
    if (
        preg_match('/^(hi|hello|hey|good morning|good afternoon|good evening|howdy|hi there)(\s|$)/i', $qClean) ||
        preg_match('/\b(who are you|what can you do|help me|what do you do)\b/i', $qClean)
    ) {
        if (preg_match('/\b(what can you do|help me|what do you do)\b/i', $qClean)) {
            return [
                'intent' => 'GeneralEasyDoc',
                'parameters' => []
            ];
        }
        return [
            'intent' => 'SmallTalk',
            'parameters' => []
        ];
    }

    // Default fallback
    return [
        'intent' => 'GeneralEasyDoc',
        'parameters' => []
    ];
}
