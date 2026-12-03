<section class="panel ppo-panel" id="ppo-settings">
  <h3>{l s='Price offer settings' d='Modules.Productpriceoffer.Admin'}</h3>
  <form class="ppo-form" method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}">
    <input type="hidden" name="ppo_admin_action" value="settings">
    <div class="form-group">
      <label for="ppo-mode">{l s='Request handling' d='Modules.Productpriceoffer.Admin'}</label>
      <select class="form-control" id="ppo-mode" name="ppo_mode">
        <option value="store"{if $ppo_settings.mode === 'store'} selected{/if}>{l s='Save in the back office' d='Modules.Productpriceoffer.Admin'}</option>
        <option value="mail"{if $ppo_settings.mode === 'mail'} selected{/if}>{l s='Send by email' d='Modules.Productpriceoffer.Admin'}</option>
        <option value="both"{if $ppo_settings.mode === 'both'} selected{/if}>{l s='Save and send by email' d='Modules.Productpriceoffer.Admin'}</option>
      </select>
    </div>
    <div class="form-group" id="ppo-recipient-field"{if $ppo_settings.mode === 'store'} hidden{/if}>
      <label for="ppo-recipient">{l s='Recipient email' d='Modules.Productpriceoffer.Admin'}</label>
      <input class="form-control" id="ppo-recipient" type="email" name="ppo_email" maxlength="254"
             value="{$ppo_settings.email|escape:'html':'UTF-8'}"{if $ppo_settings.mode === 'store'} disabled{else} required{/if}>
      <p class="help-block" id="ppo-email-only-note"{if $ppo_settings.mode !== 'mail'} hidden{/if}>{l s='In email-only mode, the module stores statistics without the customer email or note.' d='Modules.Productpriceoffer.Admin'}</p>
    </div>
    <div class="form-group">
      <label class="ppo-choice"><input type="checkbox" name="ppo_track" value="1"{if $ppo_settings.track} checked{/if}> {l s='Track product name copying' d='Modules.Productpriceoffer.Admin'}</label>
    </div>

    <details class="ppo-disclosure">
      <summary>{l s='Offer text by language' d='Modules.Productpriceoffer.Admin'}</summary>
      <div class="ppo-disclosure-content">
        <p class="help-block">{l s='Leave a field empty to use the standard translation for that language.' d='Modules.Productpriceoffer.Admin'}</p>
        {foreach $ppo_languages as $language}
          {assign var=ppo_lang_id value=$language.id_lang|intval}
          <details class="ppo-language">
            <summary>{$language.name|escape:'html':'UTF-8'} <span class="text-muted">{$language.locale|escape:'html':'UTF-8'}</span></summary>
            <div class="ppo-disclosure-content">
              <div class="form-group">
                <label for="ppo-title-{$ppo_lang_id}">{l s='Offer title' d='Modules.Productpriceoffer.Admin'}</label>
                <input class="form-control" id="ppo-title-{$ppo_lang_id}" name="ppo_texts[{$ppo_lang_id}][title]" maxlength="120" value="{if isset($ppo_settings.texts[$ppo_lang_id].title)}{$ppo_settings.texts[$ppo_lang_id].title|escape:'html':'UTF-8'}{/if}">
              </div>
              <div class="form-group">
                <label for="ppo-message-{$ppo_lang_id}">{l s='Offer text' d='Modules.Productpriceoffer.Admin'}</label>
                <textarea class="form-control" id="ppo-message-{$ppo_lang_id}" name="ppo_texts[{$ppo_lang_id}][message]" rows="3" maxlength="900">{if isset($ppo_settings.texts[$ppo_lang_id].message)}{$ppo_settings.texts[$ppo_lang_id].message|escape:'html':'UTF-8'}{/if}</textarea>
              </div>
            </div>
          </details>
        {/foreach}
      </div>
    </details>

    <details class="ppo-disclosure">
      <summary>{l s='Privacy and theme' d='Modules.Productpriceoffer.Admin'}</summary>
      <div class="ppo-disclosure-content">
        <div class="form-group">
          <label for="ppo-privacy-url">{l s='Privacy policy URL (optional)' d='Modules.Productpriceoffer.Admin'}</label>
          <input class="form-control" id="ppo-privacy-url" type="url" name="ppo_privacy_url" maxlength="2000" value="{$ppo_settings.privacy_url|escape:'html':'UTF-8'}">
        </div>
        <div class="form-group">
          <label for="ppo-selector">{l s='Product name CSS selector (optional)' d='Modules.Productpriceoffer.Admin'}</label>
          <input class="form-control" id="ppo-selector" name="ppo_selector" maxlength="250" value="{$ppo_settings.selector|escape:'html':'UTF-8'}">
          <p class="help-block">{l s='If left empty, the module uses the H1 heading with the product name. For a custom theme, you can enter a selector such as .product__name.' d='Modules.Productpriceoffer.Admin'}</p>
        </div>
      </div>
    </details>
    <div class="ppo-actions">
      <button class="btn btn-primary" type="submit">{l s='Save settings' d='Modules.Productpriceoffer.Admin'}</button>
    </div>
  </form>
</section>
