{extends file='page.tpl'}

{block name='page_title'}
  {if !$ppo_available}
    Cenová ponuka je nedostupná
  {elseif $ppo_received}
    Žiadosť sme prijali
  {else}
    {$ppo_offer.settings.title|escape:'html':'UTF-8'}
  {/if}
{/block}

{block name='page_content'}
  <div class="ppo-page">
    {if !$ppo_available}
      <p>Pre tento produkt teraz žiadosť o lepšiu cenu nie je dostupná.</p>
    {else}
      <p><a href="{$ppo_offer.url|escape:'html':'UTF-8'}">{$ppo_offer.name|escape:'html':'UTF-8'}</a></p>
      {if $ppo_received}
        <p>Ďakujeme. Ponuku preveríme a ozveme sa vám na uvedený e-mail.</p>
        <a class="btn btn-primary" href="{$ppo_offer.url|escape:'html':'UTF-8'}">Späť na produkt</a>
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
        {include file='module:productpriceoffer/views/templates/front/form.tpl'}
      {/if}
    {/if}
  </div>
{/block}
