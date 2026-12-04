{capture name='ppo_price_hint'}{l s='E.g. 99.90' d='Modules.Productpriceoffer.Shop'}{/capture}
<form class="ppo-form" data-ppo-form method="post" action="{$ppo_form_url|escape:'html':'UTF-8'}">
  <input type="hidden" name="ppo_action" value="submit">
  <input type="hidden" name="ppo_ticket" value="{$ppo_ticket|escape:'html':'UTF-8'}">
  <input type="hidden" name="ppo_currency" value="{$ppo_offer.currency|escape:'html':'UTF-8'}">
  <div hidden>
    <label for="{$ppo_field_id|escape:'html':'UTF-8'}-website">{l s='Website' d='Modules.Productpriceoffer.Shop'}</label>
    <input id="{$ppo_field_id|escape:'html':'UTF-8'}-website" type="text" name="ppo_website" autocomplete="off" tabindex="-1">
  </div>
  <div>
    <label for="{$ppo_field_id|escape:'html':'UTF-8'}-competitor">{l s='Competitor store' d='Modules.Productpriceoffer.Shop'}</label>
    <select class="form-control form-select" name="ppo_competitor" id="{$ppo_field_id|escape:'html':'UTF-8'}-competitor" required>
      <option value="">{l s='Choose a store' d='Modules.Productpriceoffer.Shop'}</option>
      {foreach $ppo_offer.competitors as $competitor}
        <option value="{$competitor.id_competitor|intval}"{if $ppo_values.competitor == $competitor.id_competitor} selected{/if}>{$competitor.name|escape:'html':'UTF-8'}</option>
      {/foreach}
    </select>
  </div>
  <div>
    <label for="{$ppo_field_id|escape:'html':'UTF-8'}-url">{l s='Link to the product on the competitor site' d='Modules.Productpriceoffer.Shop'}</label>
    <input class="form-control" id="{$ppo_field_id|escape:'html':'UTF-8'}-url" type="url" name="ppo_url"
           value="{$ppo_values.url|escape:'html':'UTF-8'}" maxlength="2000" placeholder="https://" required>
  </div>
  <div>
    <label for="{$ppo_field_id|escape:'html':'UTF-8'}-price">{l s='Competitor price (%currency%)' d='Modules.Productpriceoffer.Shop' sprintf=['%currency%' => $ppo_offer.currency|escape:'html':'UTF-8']}</label>
    <input class="form-control" id="{$ppo_field_id|escape:'html':'UTF-8'}-price" type="text" name="ppo_price" inputmode="decimal"
           pattern="{literal}[0-9]{1,10}([.,][0-9]{1,2})?{/literal}" aria-describedby="{$ppo_field_id|escape:'html':'UTF-8'}-price-note"
           value="{$ppo_values.price|escape:'html':'UTF-8'}" maxlength="15" placeholder="{$smarty.capture.ppo_price_hint|escape:'html':'UTF-8'}" required>
    <small id="{$ppo_field_id|escape:'html':'UTF-8'}-price-note">{l s='Enter the price for one item including tax. For products with variants, use the default variant.' d='Modules.Productpriceoffer.Shop'}</small>
  </div>
  <div>
    <label for="{$ppo_field_id|escape:'html':'UTF-8'}-email">{l s='Your email' d='Modules.Productpriceoffer.Shop'}</label>
    <input class="form-control" id="{$ppo_field_id|escape:'html':'UTF-8'}-email" type="email" name="ppo_email"
           value="{$ppo_values.email|escape:'html':'UTF-8'}" autocomplete="email" maxlength="254" required>
  </div>
  {if $ppo_show_note}
    <div>
      <label for="{$ppo_field_id|escape:'html':'UTF-8'}-note">{l s='Note (optional)' d='Modules.Productpriceoffer.Shop'}</label>
      <textarea class="form-control" id="{$ppo_field_id|escape:'html':'UTF-8'}-note" name="ppo_note" rows="2" maxlength="1000">{$ppo_values.note|escape:'html':'UTF-8'}</textarea>
    </div>
  {/if}
  <p class="ppo-privacy">
    {l s='We will use your email address to respond to your request.' d='Modules.Productpriceoffer.Shop'}
    {if $ppo_offer.settings.privacy_url}
      <a href="{$ppo_offer.settings.privacy_url|escape:'html':'UTF-8'}">{l s='Privacy policy' d='Modules.Productpriceoffer.Shop'}</a>
    {/if}
  </p>
  <div><button class="btn btn-primary" type="submit">{l s='Ask for a better price' d='Modules.Productpriceoffer.Shop'}</button></div>
</form>
