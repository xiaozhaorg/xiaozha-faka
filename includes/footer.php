<?php if (!defined('IN_FAKA')) exit; ?>
<footer class="site-footer">
  <div class="wrap">
    <p class="foot-kf">
      <?php if (cfg('kfqq','')): ?><span>客服QQ：<?= h(cfg('kfqq')) ?></span><?php endif; ?>
      <?php if (cfg('kfwx','')): ?><span>客服微信：<?= h(cfg('kfwx')) ?></span><?php endif; ?>
    </p>
    <p class="foot-copy"><?= cfg('footer') ?: ('© ' . date('Y') . ' ' . h(cfg('site_name','小吒发卡'))) ?></p>
  </div>
</footer>
<script src="/assets/app.js?v=20261216e"></script>
</body>
</html>
