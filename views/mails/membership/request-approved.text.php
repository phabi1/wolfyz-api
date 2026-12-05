<?php
echo <<<TXT
Demande approuvée

Votre demande pour la campagne "{$campaignName}" a bien été approuvée.

Vous pouvez finaliser votre paiement en ouvrant ce lien :
{$paymentUrl}

L'équipe Roller Les Loups
TXT;
