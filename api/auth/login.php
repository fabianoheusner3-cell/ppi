<?php
header("Content-Type: application/json");
include "../../config.php";

$input = json_decode(file_get_contents("php://input"), true);

$email = $input["email"] ?? "";
$password = $input["password"] ?? "";

if(!$email || !$password){
    echo json_encode(["error" => "Email e senha obrigatórios"]);
    exit;
}

$login = supabaseRequest("auth/v1/token?grant_type=password", "POST", [
    "email" => $email,
    "password" => $password
], true);

if(isset($login["error"])){
    echo json_encode(["error" => "Credenciais inválidas"]);
    exit;
}

echo json_encode([
    "access_token" => $login["access_token"],
    "user" => $login["user"]
]);


