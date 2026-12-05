<?php
echo <<<TXT
Paiement reçu

Votre demande pour la campagne "{$campaignName}" a bien été payée.

Merci pour votre paiement. Vous pouvez maintenant profiter de votre adhésion.

Télécharger ma facture : {$invoiceUrl}

Si vous avez des questions, n'hésitez pas à nous contacter : {$contactUrl}

L'équipe Roller Les Loups
TXT;
