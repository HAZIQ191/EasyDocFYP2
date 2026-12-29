<?php
session_start();
$_SESSION['patient_id'] = 8;
$_SESSION['role'] = 'patient';
require_once __DIR__ . '/api/aiassistant.php';
