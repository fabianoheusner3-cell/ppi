<?php
// CONFIG DO BANCO LOCAL (se estiver usando)
$dsn = "mysql:host=localhost;dbname=evento_app;charset=utf8";
$db_user = "root";
$db_pass = "";

// CONFIG DO SUPABASE
$supabase_url = "https://kxbomncfoqkppxwhcnqa.supabase.co";
$supabase_key = "sb_publishable_MkyZlpH6QPGmLwYvLt_C-Q_hC9Z9juR"; // use a publishable key no front e servidor leve
$supabase_service_role = "sb_secret_pfV4m7I1kxJMLjrccNsvMQ_lGpkNZG2"; // use ESTA nos inserts do backend

// ==== FUNÇÃO DE REQUISIÇÃO AO SUPABASE (ÚNICA!) ====
function supabaseRequest($endpoint, $method = "GET", $data = null, $useServiceKey = false) {
    global $supabase_url, $supabase_key, $supabase_service_role;

    $headers = [
        "Content-Type: application/json",
        "apikey: " . ($useServiceKey ? $supabase_service_role : $supabase_key),
        "Authorization: Bearer " . ($useServiceKey ? $supabase_service_role : $supabase_key)
    ];

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => "$supabase_url/$endpoint",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => $data ? json_encode($data) : null
    ]);

    $resp = curl_exec($curl);
    $http = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $err = curl_error($curl);
    curl_close($curl);

    return [
        "http" => $http,
        "error" => $err,
        "response" => json_decode($resp, true)
    ];
}



