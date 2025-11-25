<?php
header("Content-Type: application/json");
include "../../config.php";

$input = json_decode(file_get_contents("php://input"), true);
$id = $input["id"];

$result = supabaseRequest("rest/v1/eventos?id=eq.$id", "DELETE", null, true);

echo json_encode(["success" => true]);

