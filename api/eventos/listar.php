<?php
header("Content-Type: application/json");
include "../../config.php";

$eventos = supabaseRequest("rest/v1/eventos_com_inscritos?select=*", "GET");

echo json_encode($eventos);

