<?php
header("Content-Type: application/json");
include "../../config.php";

$input = json_decode(file_get_contents("php://input"), true);

$title = $input["title"];
$date = $input["start_at"];
$capacity = $input["capacity"];
$description = $input["description"];

$event = supabaseRequest("rest/v1/eventos", "POST", [
    "titulo" => $title,
    "descricao" => $description,
    "data_evento" => $date,
    "horario" => "10:00",
    "vagas_total" => $capacity,
    "vagas_ocupadas" => 0
], true);

echo json_encode($event);


