<?php $this->layout()->extend('mail'); ?>
<?php $this->layout()->startBlock('title'); ?>Bienvenue !<?php $this->layout()->endBlock('title'); ?>
<?php $this->layout()->startBlock('content'); ?>
<?php $e = fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<p style="margin: 0 0 18px; font-size: 18px; line-height: 1.6; color: #1f2937;">
    Merci pour votre inscription. Vous pouvez modifier votre dossier à tout moment avant la validation en cliquant sur le bouton ci-dessous.
</p>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin: 28px auto;"><tr><td align="center" bgcolor="#9e1c1c" style="border-radius: 10px;">
    <a href="<?php echo $e($editUrl); ?>" style="display: inline-block; padding: 14px 28px; font-size: 16px; font-weight: bold; color: #ffffff; text-decoration: none; border-radius: 10px;">Modifier mon inscription</a>
</td></tr></table>
<p style="margin: 0 0 12px; font-size: 14px; line-height: 1.6; color: #475569;">Si le bouton ne fonctionne pas, vous pouvez copier et coller ce lien dans votre navigateur :</p>
<p style="margin: 0; font-size: 14px; line-height: 1.6; word-break: break-all;"><a href="<?php echo $e($editUrl); ?>" style="color: #9e1c1c;"><?php echo $e($editUrl); ?></a></p>
<?php if ($contactEmail ?? null): ?>
<p style="margin: 18px 0 0; font-size: 14px; line-height: 1.6; color: #475569;">Si vous avez des questions, contactez le club à <a href="mailto:<?php echo $e($contactEmail); ?>" style="color: #9e1c1c;"><?php echo $e($contactEmail); ?></a>.</p>
<?php endif; ?>
<?php $this->layout()->endBlock('content'); ?>
