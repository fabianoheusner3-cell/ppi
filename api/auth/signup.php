<?php
include "../config.php";
;

header("Content-Type: application/json");

// RECEBE O JSON DO FETCH
$input = json_decode(file_get_contents("php://input"), true);

if (!$input || !isset($input["id"]) || !isset($input["email"])) {
    echo json_encode(["error" => "Erro ao obter dados enviados"]);
    exit;
}

$user_id = $input["id"];
$name    = $input["name"] ?? "";
$email   = $input["email"];

// SALVA DEBUG PARA ANALISAR
file_put_contents("debug_signup.json", json_encode($input, JSON_PRETTY_PRINT));

// SALVAR NO BANCO
try {
    $pdo = new PDO($dsn, $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sql = "INSERT INTO usuarios (id, nome, email, criado_em)
            VALUES (:id, :nome, :email, NOW())";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ":id"    => $user_id,
        ":nome"  => $name,
        ":email" => $email
    ]);

    echo json_encode(["success" => true]);

} catch (Exception $e) {
    echo json_encode([
        "error"   => "Erro ao salvar no banco",
        "detalhe" => $e->getMessage()
    ]);
}
?>

