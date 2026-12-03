<?php
$escapeHeaderUrl = static function (string $url): string {
    return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
};
?>
<header class="pp-container pp-header">
    <a class="pp-brand" href="<?php echo $escapeHeaderUrl($headerLinks['home']); ?>" aria-label="ProxiProf, accueil">
        Proxi<span>Prof</span>
    </a>
    <nav class="pp-header-nav" aria-label="Navigation principale">
        <a class="pp-nav-link" href="<?php echo $escapeHeaderUrl($headerLinks['resources']); ?>">Ressources</a>
        <a class="pp-nav-link" href="<?php echo $escapeHeaderUrl($headerLinks['login']); ?>">Connexion</a>
        <a class="pp-nav-signup" href="<?php echo $escapeHeaderUrl($headerLinks['signup']); ?>">Inscription</a>
    </nav>
</header>