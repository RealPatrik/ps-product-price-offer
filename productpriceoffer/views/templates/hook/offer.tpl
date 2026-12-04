{capture name='ppo_close_label'}{l s='Close dialog' d='Modules.Productpriceoffer.Shop'}{/capture}
{if $ppo_link_url}
  {include file='module:productpriceoffer/views/templates/hook/link.tpl'}
{/if}
{if $ppo_inert}<template data-ppo-dialog-template>{/if}
<dialog class="ppo-dialog" id="ppo-dialog" hidden aria-labelledby="ppo-popup-heading"
        data-ppo-offer data-product-name="{$ppo_offer.name|escape:'html':'UTF-8'}"
        data-title-selector="{$ppo_offer.settings.selector|escape:'html':'UTF-8'}"
        data-track="{if $ppo_offer.settings.track}1{else}0{/if}">
  <div class="ppo-dialog-inner">
    <button class="ppo-close" type="button" aria-label="{$smarty.capture.ppo_close_label|escape:'html':'UTF-8'}" autofocus data-ppo-close>&times;</button>
    <h2 id="ppo-popup-heading">{$ppo_offer.settings.title|escape:'html':'UTF-8'}</h2>
    <p class="ppo-message">{$ppo_offer.settings.message|escape:'html':'UTF-8'}</p>
    {include file='module:productpriceoffer/views/templates/front/form.tpl' ppo_show_note=false}
  </div>
</dialog>
{if $ppo_inert}</template>{/if}
