<?php
echo <<<TXT
Demande rejetée

Votre demande pour la campagne "{$campaignName}" a bien été rejetée.

Malheureusement, votre demande pour cette campagne a été rejetée.

Raison du rejet : {$reason}

Vous pouvez modifier votre demande en ouvrant ce lien :
{$editUrl}

L'équipe Roller Les Loups
TXT;
