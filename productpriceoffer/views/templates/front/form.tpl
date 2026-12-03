<form class="ppo-form" data-ppo-form method="post" action="{$ppo_form_url|escape:'html':'UTF-8'}">
  <input type="hidden" name="ppo_action" value="submit">
  <input type="hidden" name="ppo_ticket" value="{$ppo_ticket|escape:'html':'UTF-8'}">
  <div hidden>
    <label for="{$ppo_field_id|escape:'html':'UTF-8'}-website">Webová stránka</label>
    <input id="{$ppo_field_id|escape:'html':'UTF-8'}-website" type="text" name="ppo_website" autocomplete="off" tabindex="-1">
  </div>
  <div>
    <label for="{$ppo_field_id|escape:'html':'UTF-8'}-competitor">Konkurenčný e-shop</label>
    <select class="form-control form-select" name="ppo_competitor" id="{$ppo_field_id|escape:'html':'UTF-8'}-competitor" required>
      <option value="">Vyberte e-shop</option>
      {foreach $ppo_offer.competitors as $competitor}
        <option value="{$competitor.id_competitor|intval}"{if $ppo_values.competitor == $competitor.id_competitor} selected{/if}>{$competitor.name|escape:'html':'UTF-8'}</option>
      {/foreach}
    </select>
  </div>
  <div>
    <label for="{$ppo_field_id|escape:'html':'UTF-8'}-url">Odkaz na produkt u konkurencie</label>
    <input class="form-control" id="{$ppo_field_id|escape:'html':'UTF-8'}-url" type="url" name="ppo_url"
           value="{$ppo_values.url|escape:'html':'UTF-8'}" maxlength="2000" placeholder="https://" required>
  </div>
  <div>
    <label for="{$ppo_field_id|escape:'html':'UTF-8'}-price">Cena u konkurencie ({$ppo_offer.currency|escape:'html':'UTF-8'})</label>
    <input class="form-control" id="{$ppo_field_id|escape:'html':'UTF-8'}-price" type="text" name="ppo_price" inputmode="decimal"
           value="{$ppo_values.price|escape:'html':'UTF-8'}" maxlength="15" placeholder="Napr. 99,90" required>
  </div>
  <div>
    <label for="{$ppo_field_id|escape:'html':'UTF-8'}-email">Váš e-mail</label>
    <input class="form-control" id="{$ppo_field_id|escape:'html':'UTF-8'}-email" type="email" name="ppo_email"
           value="{$ppo_values.email|escape:'html':'UTF-8'}" autocomplete="email" maxlength="254" required>
  </div>
  <div>
    <label for="{$ppo_field_id|escape:'html':'UTF-8'}-note">Poznámka (nepovinná)</label>
    <textarea class="form-control" id="{$ppo_field_id|escape:'html':'UTF-8'}-note" name="ppo_note" rows="2" maxlength="1000">{$ppo_values.note|escape:'html':'UTF-8'}</textarea>
  </div>
  <p class="ppo-privacy">
    E-mail použijeme na odpoveď na vašu žiadosť.
    {if $ppo_offer.settings.privacy_url}
      <a href="{$ppo_offer.settings.privacy_url|escape:'html':'UTF-8'}">Ochrana osobných údajov</a>
    {/if}
  </p>
  <div><button class="btn btn-primary" type="submit">Požiadať o lepšiu cenu</button></div>
</form>
