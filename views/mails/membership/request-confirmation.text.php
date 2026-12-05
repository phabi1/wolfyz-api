<?php
$contact = ($contactEmail ?? null) ? "\n\nSi vous avez des questions, contactez le club à {$contactEmail}." : '';
echo <<<TXT
Bienvenue !

Merci pour votre inscription. Vous pouvez modifier votre dossier à tout moment avant la validation en ouvrant ce lien :
{$editUrl}{$contact}

L'équipe Roller Les Loups
TXT;
