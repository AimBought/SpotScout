<?php

declare(strict_types=1);

// Szablon e-maila, wypełniany przez App\View\EmailTemplate. Programy pocztowe pomijają arkusze stylów
// i zmienne CSS, dlatego układ to tabela, a style są w atrybutach (kolory jak w css/tokens.css).
/** @var string $locale */
/** @var string $subject */
/** @var string $greeting */
/** @var list<string> $paragraphs */
/** @var string $actionLabel */
/** @var string $actionUrl */
/** @var list<string> $signature */
/** @var string $footer */

$cardStyle = 'max-width: 560px; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;'
    . ' font-family: Inter, Segoe UI, Arial, sans-serif; font-size: 16px; line-height: 1.5; color: #182230;';
$buttonStyle = 'display: inline-block; padding: 12px 24px; background-color: #2563eb; border-radius: 8px;'
    . ' color: #ffffff; font-weight: 600; text-decoration: none;';
$footerStyle = 'padding: 16px 24px; border-top: 1px solid #e2e8f0; font-size: 14px; color: #667085;';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f7fb;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f4f7fb;">
        <tr>
            <td align="center" style="padding: 24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="<?= htmlspecialchars($cardStyle, ENT_QUOTES, 'UTF-8') ?>">
                    <tr>
                        <td style="padding: 32px 24px;">
                            <p style="margin: 0 0 24px; font-size: 20px; font-weight: 700; color: #2563eb;">SpotScout</p>
                            <p style="margin: 0 0 16px;"><?= htmlspecialchars($greeting, ENT_QUOTES, 'UTF-8') ?></p>
<?php foreach ($paragraphs as $paragraph): ?>
                            <p style="margin: 0 0 16px;"><?= htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8') ?></p>
<?php endforeach; ?>
                            <p style="margin: 24px 0;">
                                <a href="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" style="<?= htmlspecialchars($buttonStyle, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') ?>

                                </a>
                            </p>
                            <p style="margin: 0;">
<?php foreach ($signature as $line): ?>
                                <?= htmlspecialchars($line, ENT_QUOTES, 'UTF-8') ?><br>
<?php endforeach; ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="<?= htmlspecialchars($footerStyle, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($footer, ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
