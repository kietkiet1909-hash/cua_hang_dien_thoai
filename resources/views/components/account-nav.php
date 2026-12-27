<nav class="tabs" aria-label="<?= e(t('account.menu')) ?>">
    <a href="<?= e(url('/account/orders')) ?>"<?= $active === 'orders' ? ' aria-current="page"' : '' ?>><?= e(t('account.my_orders')) ?></a>
    <a href="<?= e(url('/account')) ?>"<?= $active === 'profile' ? ' aria-current="page"' : '' ?>><?= e(t('account.profile')) ?></a>
</nav>
