<?php
$title = 'Me';
$acc = one("SELECT * FROM prt_accounts WHERE id = ?", [$me['account_id']]);
?>
<div class="grid grid-cols-1 lg:grid-cols-[1fr_360px] gap-5 items-start">
  <form data-ajax="<?= e(url('api.php', ['r' => 'profile'])) ?>" class="ny-panel p-5 space-y-4" data-stay>
    <div class="flex items-center gap-4"><?= ui_avatar($me['display_name'], 'h-14 w-14 !text-base') ?><div><p class="font-bold text-lg"><?= e($me['display_name']) ?></p><p class="text-sm text-muted">@<?= e($acc['username']) ?> · <?= e($me['party_no']) ?></p></div></div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <?= ui_field('Email', ui_input('email', $me['email'], 'email')) ?><?= ui_field('Phone', ui_input('phone', $me['phone'], 'tel')) ?><?= ui_field('Alternative phone', ui_input('alt_phone', $me['alt_phone'])) ?>
      <?= ui_field('Send me updates by', ui_select('preferred_channel', ui_kv_options(['email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'portal' => 'App only'], $me['preferred_channel']))) ?>
      <?= ui_field('Postal address', ui_input('postal_address', $me['postal_address'])) ?><?= ui_field('Occupation', ui_input('occupation', $me['occupation'])) ?><?= ui_field('Employer', ui_input('employer', $me['employer'])) ?>
      <?= ui_field('Next of kin', ui_input('next_of_kin_name', $me['next_of_kin_name'])) ?><?= ui_field('Next of kin phone', ui_input('next_of_kin_phone', $me['next_of_kin_phone'])) ?><?= ui_field('Relationship', ui_input('next_of_kin_relation', $me['next_of_kin_relation'])) ?>
    </div>
    <p class="text-xs text-muted">Name, ID and KRA PIN changes need verification — raise a request with a copy of your document.</p>
    <button class="ny-btn-accent"><i class="fa-solid fa-floppy-disk"></i>Save</button>
  </form>
  <div class="space-y-4">
    <div class="ny-panel p-5"><h3 class="font-bold mb-2"><i class="fa-solid fa-mobile-screen text-accent mr-2"></i>App</h3>
      <?php if ($acc['app_installed_at']): ?><p class="text-sm"><i class="fa-solid fa-circle-check text-emerald-500"></i> Installed on <?= fdate($acc['app_installed_at']) ?></p>
      <?php else: ?><p class="text-sm text-muted mb-3">Install Asset IQ on your phone's home screen for one-tap access.</p><button class="ny-btn-dark w-full justify-center" data-install><i class="fa-solid fa-download"></i>Install app</button><?php endif; ?></div>
    <div class="ny-panel p-5"><div class="r-section"><h3>Appearance</h3></div><div class="flex gap-2"><?php foreach (['system' => 'Auto', 'light' => 'Light', 'dark' => 'Dark'] as $k => $l): ?><button class="ny-chip theme-set <?= $acc['theme'] === $k ? '!border-accent !bg-accent/10' : '' ?>" data-theme="<?= $k ?>"><?= $l ?></button><?php endforeach; ?></div></div>
    <form data-ajax="<?= e(url('api.php', ['r' => 'password'])) ?>" class="ny-panel p-5 space-y-3" data-stay><h3 class="font-bold">Change password</h3>
      <?= ui_field('Current password', '<input type="password" name="current" class="ny-input" autocomplete="current-password">') ?><?= ui_field('New password', '<input type="password" name="password" class="ny-input" autocomplete="new-password">') ?><?= ui_field('Confirm', '<input type="password" name="password2" class="ny-input" autocomplete="new-password">') ?>
      <button class="ny-btn-dark w-full justify-center">Update password</button></form>
    <a href="<?= e(url('logout.php')) ?>" class="ny-btn-ghost w-full justify-center !text-rose-600"><i class="fa-solid fa-right-from-bracket"></i>Sign out</a>
  </div>
</div>
<?php page_script('<script>$(".theme-set").on("click",function(){const t=$(this).data("theme");try{localStorage.setItem("ny-theme",t)}catch(e){}NY.api("dashboard/theme",{theme:t},{silent:true});document.documentElement.classList.toggle("dark",t==="dark"||(t==="system"&&matchMedia("(prefers-color-scheme: dark)").matches));$(".theme-set").removeClass("!border-accent !bg-accent/10");$(this).addClass("!border-accent !bg-accent/10")})</script>');
