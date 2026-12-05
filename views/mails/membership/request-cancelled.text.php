<?php
$campaign = ($campaignName ?? null) ? " pour \"{$campaignName}\"" : '';
$contact = ($contactEmail ?? null) ? "\n\nSi vous pensez qu'il s'agit d'une erreur, contactez le club à {$contactEmail}." : '';
echo <<<TXT
Inscription annulée

Votre demande d'inscription{$campaign} a été annulée.{$contact}

L'équipe Roller Les Loups
TXT;
