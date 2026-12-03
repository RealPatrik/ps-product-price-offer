<div class="ppo-admin">
  <nav class="ppo-nav" aria-label="{l s='Price offer on copy' d='Modules.Productpriceoffer.Admin'}">
    <a href="{$ppo_base_url|escape:'html':'UTF-8'}&amp;ppo_section=settings"{if $ppo_section === 'settings'} aria-current="page"{/if}>{l s='Settings' d='Modules.Productpriceoffer.Admin'}</a>
    <a href="{$ppo_base_url|escape:'html':'UTF-8'}&amp;ppo_section=competitors"{if $ppo_section === 'competitors'} aria-current="page"{/if}>{l s='Competitor stores' d='Modules.Productpriceoffer.Admin'}</a>
    <a href="{$ppo_base_url|escape:'html':'UTF-8'}&amp;ppo_section=statistics"{if $ppo_section === 'statistics'} aria-current="page"{/if}>{l s='Statistics' d='Modules.Productpriceoffer.Admin'}</a>
    <a href="{$ppo_base_url|escape:'html':'UTF-8'}&amp;ppo_section=requests"{if $ppo_section === 'requests'} aria-current="page"{/if}>{l s='Saved requests' d='Modules.Productpriceoffer.Admin'}</a>
  </nav>

  {include file="module:productpriceoffer/views/templates/admin/{$ppo_section}.tpl"}
</div>
