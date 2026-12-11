<?php
function base64urlDecode($data){
    $data = strtr($data, '-_', '+/');
    $padding = strlen($data) % 4;
    if ($padding) {
        $data .= str_repeat('=', 4 - $padding);
    }
    return base64_decode($data, true);
}
function verif_token(){
    session_start();

    if (!isset($_COOKIE['tokenJWT'])) {
        header('Location: ../login/page_connexion.php');
        exit;
    }

    $tokenJWT = $_COOKIE['tokenJWT'];

    // Séparation du JWT
    $part = explode(".", $tokenJWT);

    if (count($part) !== 3) {
        header('Location: ../login/page_connexion.php');
        exit;
    }

    $headerJSON = base64urlDecode($part[0]);
    $payloadJSON = base64urlDecode($part[1]);

    if ($headerJSON === false || $payloadJSON === false) {
        header('Location: ../login/page_connexion.php');
        exit;
    }

    $header = json_decode($headerJSON, true);
    $payload = json_decode($payloadJSON, true);

    if (!is_array($header) || !is_array($payload)) {
        header('Location: ../login/page_connexion.php');
        exit;
    }

    $sel = "FEeh4zi1YhsZ3jr5hc7fq899bc2";

    $signature = hash_hmac('sha256', $part[0] . "." . $part[1], $sel, true);

    // Encodage Base64 URL
    $signature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

    // Comparaison des signatures
    
    if (!hash_equals($signature, $part[2])) {
        setcookie("bruh", "bruh", time() + 3600 + 900, "/wishcord");
        header('Location: ../login/page_connexion.php');
        exit;
    }

    return $payload;
}
