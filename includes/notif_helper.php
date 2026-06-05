<?php

function creer_notif(PDO $pdo, int $user_id, string $type, string $message, string $lien = null): void {
    $pdo->prepare("INSERT INTO notifications_app (user_id, message, lu, created_at) VALUES (?, ?, 0, NOW())")
        ->execute([$user_id, $message]);
}

function get_user_id_etudiant(PDO $pdo, int $etudiant_id): ?int {
    $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE etudiant_id = ? LIMIT 1");
    $stmt->execute([$etudiant_id]);
    $row = $stmt->fetch();
    return $row ? (int)$row['id'] : null;
}


function compter_notifs_non_lues(PDO $pdo, int $user_id): int {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications_app WHERE user_id = ? AND lu = 0");
    $stmt->execute([$user_id]);
    return (int)$stmt->fetchColumn();
}