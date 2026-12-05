<?php
$name = trim(($firstname ?? '') . ' ' . ($lastname ?? ''));
$amount = number_format(((int) ($invoiceAmount ?? 0)) / 100, 2, ',', ' ') . ' ' . ($invoiceCurrency ?? 'EUR');
$reference = $requestId ?? '';
echo <<<TXT
Votre facture

Bonjour {$name},

Votre facture pour la campagne "{$campaignName}" est disponible via le lien sécurisé ci-dessous.

Montant : {$amount}
Référence facture : #{$reference}

Télécharger ma facture : {$invoiceDownloadUrl}

L'équipe Roller Les Loups
TXT;
