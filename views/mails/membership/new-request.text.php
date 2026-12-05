<?php
$link = ($adminUrl ?? null) ? "\n\nVoir la demande : {$adminUrl}" : '';
echo <<<TXT
Nouvelle demande

Une nouvelle demande a été soumise pour la campagne "{$campaignName}".

Membre : {$memberName} ({$memberEmail})
ID de la demande : {$requestId}{$link}

L'équipe Roller Les Loups
TXT;
