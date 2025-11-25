<?php
header("Content-Type: application/json");
include "../../config.php";

$input = json_decode(file_get_contents("php://input"), true);

$user_id = $input["user_id"];
$evento_id = $input["event_id"];

// Buscar dados do evento
$evento = supabaseRequest("rest/v1/eventos?id=eq.$evento_id&select=*", "GET");
$evento = $evento[0];

if($evento["vagas_ocupadas"] >= $evento["vagas_total"]){
    echo json_encode(["erro" => "Não há vagas disponíveis"]);
    exit;
}

// Inscrever
$inscricao = supabaseRequest("rest/v1/inscricoes", "POST", [
    "user_id" => $user_id,
    "evento_id" => $evento_id
], true);

// Atualizar contagem
supabaseRequest("rest/v1/eventos?id=eq.$evento_id", "PATCH", [
    "vagas_ocupadas" => $evento["vagas_ocupadas"] + 1
], true);

echo json_encode(["success" => true]);


