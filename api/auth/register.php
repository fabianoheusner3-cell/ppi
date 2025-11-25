<?php
header("Content-Type: application/json");
include "../config.php";   // AJUSTADO!

$raw = file_get_contents("php://input");
$input = json_decode($raw, true);

// DEBUG PARA SABER O QUE ESTÁ CHEGANDO
file_put_contents("debug_register_input.json", $raw);

if(!$input){
    echo json_encode(["error" => "Erro ao obter dados enviados", "raw" => $raw]);
    exit;
}

$email = $input["email"] ?? "";
$password = $input["password"] ?? "";
$name = $input["full_name"] ?? "";

if(!$email || !$password || !$name){
    echo json_encode(["error" => "Campos obrigatórios ausentes"]);
    exit;
}

// 1) Criar usuário no Supabase Auth
$signup = supabaseRequest("auth/v1/signup", "POST", [
    "email" => $email,
    "password" => $password
], true);

file_put_contents("debug_signup.json", json_encode($signup, JSON_PRETTY_PRINT));

if(!$signup || isset($signup["error"])){
    echo json_encode(["error" => "Erro ao criar usuário", "details" => $signup]);
    exit;
}

$user_id = $signup["user"]["id"] ?? null;

if(!$user_id){
    echo json_encode(["error" => "Supabase não retornou ID do usuário", "response" => $signup]);
    exit;
}

// 2) Criar perfil
$profile = supabaseRequest("rest/v1/profiles", "POST", [
    "id" => $user_id,
    "full_name" => $name,
    "email" => $email
], true);

// 3) Sucesso
echo json_encode([
    "success" => true,
    "user_id" => $user_id
]);

