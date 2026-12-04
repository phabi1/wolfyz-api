<?php $this->layout()->extend('mail'); ?>
<?php $this->layout()->startBlock('title'); ?>Inscription annulée<?php $this->layout()->endBlock('title'); ?>
<?php $this->layout()->startBlock('content'); ?>
<?php $e = fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<p style="margin: 0 0 18px; font-size: 18px; line-height: 1.6; color: #1f2937;">
    Votre demande d'inscription<?php if ($campaignName ?? null): ?> pour <strong>"<?php echo $e($campaignName); ?>"</strong><?php endif; ?> a été annulée.
</p>
<?php if ($contactEmail ?? null): ?>
<p style="margin: 0; font-size: 14px; line-height: 1.6; color: #475569;">Si vous pensez qu'il s'agit d'une erreur, contactez le club à <a href="mailto:<?php echo $e($contactEmail); ?>" style="color: #9e1c1c;"><?php echo $e($contactEmail); ?></a>.</p>
<?php endif; ?>
<?php $this->layout()->endBlock('content'); ?>
