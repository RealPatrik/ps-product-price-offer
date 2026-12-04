{extends file='page.tpl'}

{block name='page_title'}
  {if !$ppo_available}
    {l s='Price offer unavailable' d='Modules.Productpriceoffer.Shop'}
  {elseif $ppo_received}
    {l s='We received your request' d='Modules.Productpriceoffer.Shop'}
  {else}
    {$ppo_offer.settings.title|escape:'html':'UTF-8'}
  {/if}
{/block}

{block name='page_content'}
  <div class="ppo-page">
    {if !$ppo_available}
      <p>{l s='You cannot request a better price for this product at the moment.' d='Modules.Productpriceoffer.Shop'}</p>
    {else}
      <p><a href="{$ppo_offer.url|escape:'html':'UTF-8'}">{$ppo_offer.name|escape:'html':'UTF-8'}</a></p>
      {if $ppo_received}
        <p>{l s='Thank you. We will check the offer and reply to the email address you provided.' d='Modules.Productpriceoffer.Shop'}</p>
        <a class="btn btn-primary" href="{$ppo_offer.url|escape:'html':'UTF-8'}">{l s='Back to the product' d='Modules.Productpriceoffer.Shop'}</a>
      {else}
        {if $ppo_errors}
          <div class="alert alert-danger" role="alert">
            <ul>
              {foreach $ppo_errors as $error}
                <li>{$error|escape:'html':'UTF-8'}</li>
              {/foreach}
            </ul>
          </div>
        {/if}
        <p class="ppo-message">{$ppo_offer.settings.message|escape:'html':'UTF-8'}</p>
        {include file='module:productpriceoffer/views/templates/front/form.tpl' ppo_show_note=true}
      {/if}
    {/if}
  </div>
{/block}
