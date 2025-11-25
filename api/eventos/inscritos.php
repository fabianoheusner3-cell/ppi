<?php
header("Content-Type: application/json");
include "../../config.php";

$evento = $_GET["event_id"];

$lista = supabaseRequest("rest/v1/inscricoes?evento_id=eq.$evento&select=user_id,status,presenca", "GET");

echo json_encode($lista);

