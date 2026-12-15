<?php
// Mode simulation : l'e-mail est écrit dans un fichier au lieu d'être envoyé
function envoyerEmail(string $destinataire, string $sujet, string $message): void {
    $texte = "---- " . date('d/m/Y H:i') . " ----\nÀ : $destinataire\nSujet : $sujet\n$message\n\n";
    file_put_contents(__DIR__ . '/../stockage/emails.log', $texte, FILE_APPEND | LOCK_EX);
}