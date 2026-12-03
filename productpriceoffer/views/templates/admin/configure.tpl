<div class="panel">
  <h3>{l s='Price offer settings' d='Modules.Productpriceoffer.Admin'}</h3>
  <form method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}">
    <input type="hidden" name="ppo_admin_action" value="settings">
    <div class="form-group">
      <label for="ppo-mode">{l s='Request handling' d='Modules.Productpriceoffer.Admin'}</label>
      <select class="form-control" id="ppo-mode" name="ppo_mode" onchange="document.getElementById('ppo-recipient-field').hidden = this.value === 'store'; document.getElementById('ppo-recipient').disabled = this.value === 'store'">
        <option value="store"{if $ppo_settings.mode === 'store'} selected{/if}>{l s='Save in the back office' d='Modules.Productpriceoffer.Admin'}</option>
        <option value="mail"{if $ppo_settings.mode === 'mail'} selected{/if}>{l s='Send by email' d='Modules.Productpriceoffer.Admin'}</option>
        <option value="both"{if $ppo_settings.mode === 'both'} selected{/if}>{l s='Save and send by email' d='Modules.Productpriceoffer.Admin'}</option>
      </select>
      <p class="help-block">{l s='In email-only mode, the module stores statistics without the customer email or note.' d='Modules.Productpriceoffer.Admin'}</p>
    </div>
    <div class="form-group" id="ppo-recipient-field"{if $ppo_settings.mode === 'store'} hidden{/if}>
      <label for="ppo-recipient">{l s='Recipient email' d='Modules.Productpriceoffer.Admin'}</label>
      <input class="form-control" id="ppo-recipient" type="email" name="ppo_email" maxlength="254" value="{$ppo_settings.email|escape:'html':'UTF-8'}"{if $ppo_settings.mode === 'store'} disabled{/if}>
    </div>
    <p class="help-block">{l s='Leave a field empty to use the standard translation for that language.' d='Modules.Productpriceoffer.Admin'}</p>
    {foreach $ppo_languages as $language}
      {assign var=ppo_lang_id value=$language.id_lang|intval}
      <details class="form-group">
        <summary>{$language.name|escape:'html':'UTF-8'} ({$language.locale|escape:'html':'UTF-8'})</summary>
        <label for="ppo-title-{$ppo_lang_id}">{l s='Offer title' d='Modules.Productpriceoffer.Admin'}</label>
        <input class="form-control" id="ppo-title-{$ppo_lang_id}" name="ppo_texts[{$ppo_lang_id}][title]" maxlength="120" value="{if isset($ppo_settings.texts[$ppo_lang_id].title)}{$ppo_settings.texts[$ppo_lang_id].title|escape:'html':'UTF-8'}{/if}">
        <label for="ppo-message-{$ppo_lang_id}">{l s='Offer text' d='Modules.Productpriceoffer.Admin'}</label>
        <textarea class="form-control" id="ppo-message-{$ppo_lang_id}" name="ppo_texts[{$ppo_lang_id}][message]" rows="3" maxlength="900">{if isset($ppo_settings.texts[$ppo_lang_id].message)}{$ppo_settings.texts[$ppo_lang_id].message|escape:'html':'UTF-8'}{/if}</textarea>
      </details>
    {/foreach}
    <div class="form-group">
      <label for="ppo-privacy-url">{l s='Privacy policy URL (optional)' d='Modules.Productpriceoffer.Admin'}</label>
      <input class="form-control" id="ppo-privacy-url" type="url" name="ppo_privacy_url" maxlength="2000" value="{$ppo_settings.privacy_url|escape:'html':'UTF-8'}">
    </div>
    <div class="form-group">
      <label for="ppo-selector">{l s='Product name CSS selector (optional)' d='Modules.Productpriceoffer.Admin'}</label>
      <input class="form-control" id="ppo-selector" name="ppo_selector" maxlength="250" value="{$ppo_settings.selector|escape:'html':'UTF-8'}">
      <p class="help-block">{l s='If left empty, the module uses the H1 heading with the product name. For a custom theme, you can enter a selector such as .product__name.' d='Modules.Productpriceoffer.Admin'}</p>
    </div>
    <div class="checkbox">
      <label><input type="checkbox" name="ppo_track" value="1"{if $ppo_settings.track} checked{/if}> {l s='Track product name copying' d='Modules.Productpriceoffer.Admin'}</label>
    </div>
    <button class="btn btn-primary" type="submit">{l s='Save settings' d='Modules.Productpriceoffer.Admin'}</button>
  </form>
</div>

<div class="panel" id="ppo-competitors">
  <h3>{l s='Competitor stores' d='Modules.Productpriceoffer.Admin'}</h3>
  <div class="well">
    <h4>{l s='CSV import and export' d='Modules.Productpriceoffer.Admin'}</h4>
    <p>{l s='Use the export as a template. Separate category IDs with | and use 1 for active or 0 for disabled.' d='Modules.Productpriceoffer.Admin'}</p>
    <p>{l s='An ID updates that store. Leave it empty to match by domain or add a new store. Imported rows replace the category assignments for those stores.' d='Modules.Productpriceoffer.Admin'}</p>
    <form method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}#ppo-competitors" class="form-inline">
      <button class="btn btn-default" type="submit" name="ppo_admin_action" value="export_competitors">{l s='Export CSV' d='Modules.Productpriceoffer.Admin'}</button>
    </form>
    <form method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}#ppo-competitors" enctype="multipart/form-data" class="form-inline">
      <input type="hidden" name="ppo_admin_action" value="import_competitors">
      <label for="ppo-competitor-csv">{l s='CSV file' d='Modules.Productpriceoffer.Admin'}</label>
      <input id="ppo-competitor-csv" type="file" name="ppo_competitor_csv" accept=".csv,text/csv" required>
      <button class="btn btn-primary" type="submit">{l s='Import CSV' d='Modules.Productpriceoffer.Admin'}</button>
    </form>
  </div>
  {if $ppo_competitors}
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>{l s='Store' d='Modules.Productpriceoffer.Admin'}</th><th>{l s='Domain' d='Modules.Productpriceoffer.Admin'}</th><th>{l s='Number of categories' d='Modules.Productpriceoffer.Admin'}</th><th>{l s='Status' d='Modules.Productpriceoffer.Admin'}</th><th></th></tr></thead>
        <tbody>
        {foreach $ppo_competitors as $entry}
          <tr>
            <td>{$entry.name|escape:'html':'UTF-8'}</td>
            <td>{$entry.domain|escape:'html':'UTF-8'}</td>
            <td>{if isset($ppo_assigned[$entry.id_competitor])}{$ppo_assigned[$entry.id_competitor]|sizeof}{else}0{/if}</td>
            <td>{if $entry.active}{l s='Active' d='Modules.Productpriceoffer.Admin'}{else}{l s='Disabled' d='Modules.Productpriceoffer.Admin'}{/if}</td>
            <td><a class="btn btn-default" href="{$ppo_admin_url|escape:'html':'UTF-8'}&amp;ppo_edit={$entry.id_competitor|intval}#ppo-edit">{l s='Edit' d='Modules.Productpriceoffer.Admin'}</a></td>
          </tr>
        {/foreach}
        </tbody>
      </table>
    </div>
  {else}
    <p>{l s='Add your first store and select its categories. The offer appears on products with at least one matching store.' d='Modules.Productpriceoffer.Admin'}</p>
  {/if}

  <h4 id="ppo-edit">{if $ppo_selected.id_competitor}{l s='Edit store' d='Modules.Productpriceoffer.Admin'}{else}{l s='Add store' d='Modules.Productpriceoffer.Admin'}{/if}</h4>
  <form method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}&amp;ppo_edit={$ppo_selected.id_competitor|intval}#ppo-edit">
    <input type="hidden" name="ppo_admin_action" value="competitor">
    <input type="hidden" name="ppo_competitor_id" value="{$ppo_selected.id_competitor|intval}">
    <div class="form-group">
      <label for="ppo-competitor-name">{l s='Store name' d='Modules.Productpriceoffer.Admin'}</label>
      <input class="form-control" id="ppo-competitor-name" name="ppo_competitor_name" maxlength="120" value="{$ppo_selected.name|escape:'html':'UTF-8'}" required>
    </div>
    <div class="form-group">
      <label for="ppo-competitor-domain">{l s='Store domain' d='Modules.Productpriceoffer.Admin'}</label>
      <input class="form-control" id="ppo-competitor-domain" name="ppo_competitor_domain" maxlength="253"
             value="{$ppo_selected.domain|escape:'html':'UTF-8'}" placeholder="example.com" required>
      <p class="help-block">{l s='Enter the domain without protocol or path. The domain example.com also accepts links from www.example.com.' d='Modules.Productpriceoffer.Admin'}</p>
    </div>
    <div class="form-group">
      <label for="ppo-categories">{l s='Product categories' d='Modules.Productpriceoffer.Admin'}</label>
      <select class="form-control" id="ppo-categories" name="ppo_category_ids[]" multiple size="12" aria-describedby="ppo-categories-help">
        {foreach $ppo_categories as $category}
          <option value="{$category.id_category|intval}"{if $category.selected} selected{/if}>
            {$category.indent|escape:'html':'UTF-8'}{$category.name|escape:'html':'UTF-8'} (ID {$category.id_category|intval}){if !$category.active} · {l s='Inactive category' d='Modules.Productpriceoffer.Admin'}{/if}
          </option>
        {/foreach}
      </select>
      <p class="help-block" id="ppo-categories-help">{l s='Hold Ctrl or Cmd to select multiple items. Include the subcategories where you want to offer this store.' d='Modules.Productpriceoffer.Admin'}</p>
    </div>
    <div class="checkbox">
      <label><input type="checkbox" name="ppo_competitor_active" value="1"{if $ppo_selected.active} checked{/if}> {l s='Active store' d='Modules.Productpriceoffer.Admin'}</label>
    </div>
    <button class="btn btn-primary" type="submit">{l s='Save store' d='Modules.Productpriceoffer.Admin'}</button>
    {if $ppo_selected.id_competitor}
      <a class="btn btn-default" href="{$ppo_admin_url|escape:'html':'UTF-8'}#ppo-edit">{l s='Add another store' d='Modules.Productpriceoffer.Admin'}</a>
    {/if}
  </form>
</div>

<div class="panel" id="ppo-statistics">
  <h3>{l s='Statistics' d='Modules.Productpriceoffer.Admin'}</h3>
  <form class="form-inline" method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}#ppo-statistics">
    <input type="hidden" name="ppo_admin_action" value="filter">
    <label for="ppo-from">{l s='From' d='Modules.Productpriceoffer.Admin'}</label>
    <input class="form-control" id="ppo-from" name="ppo_from" type="date" value="{$ppo_from|escape:'html':'UTF-8'}">
    <label for="ppo-to">{l s='To' d='Modules.Productpriceoffer.Admin'}</label>
    <input class="form-control" id="ppo-to" name="ppo_to" type="date" value="{$ppo_to|escape:'html':'UTF-8'}">
    <button class="btn btn-default" type="submit">{l s='Show period' d='Modules.Productpriceoffer.Admin'}</button>
  </form>
  <p>
    {l s='Copy events' d='Modules.Productpriceoffer.Admin'} <strong>{$ppo_totals.copies|intval}</strong> ·
    {l s='Browsers with copy events' d='Modules.Productpriceoffer.Admin'} <strong>{$ppo_totals.browsers|intval}</strong> ·
    {l s='Accepted requests' d='Modules.Productpriceoffer.Admin'} <strong>{$ppo_totals.requests|intval}</strong>
  </p>
  <p class="help-block">{l s='We estimate browsers from the shop cookie. Switching browsers or clearing cookies can increase the count. Requests include forms submitted without JavaScript.' d='Modules.Productpriceoffer.Admin'}</p>
  <h4>{l s='Average price difference' d='Modules.Productpriceoffer.Admin'}</h4>
  <p class="help-block">{l s='The difference is our unit price including tax at submission minus the price entered by the customer. A positive value means the competitor was cheaper.' d='Modules.Productpriceoffer.Admin'}</p>
  <p class="help-block">{l s='Price comparisons use the default variant when a product has variants. Product totals include older requests. Category, competitor and price comparisons are available for newly recorded data.' d='Modules.Productpriceoffer.Admin'}</p>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>{l s='Currency' d='Modules.Productpriceoffer.Admin'}</th><th>{l s='Prices compared' d='Modules.Productpriceoffer.Admin'}</th><th>{l s='Average price difference' d='Modules.Productpriceoffer.Admin'}</th></tr></thead>
      <tbody>
        {foreach $ppo_insights.prices as $price}
          <tr><td>{$price.currency|escape:'html':'UTF-8'}</td><td>{$price.comparisons|intval}</td><td>{$price.average_difference|escape:'html':'UTF-8'}</td></tr>
        {foreachelse}
          <tr><td colspan="3">{l s='No data for this period.' d='Modules.Productpriceoffer.Admin'}</td></tr>
        {/foreach}
      </tbody>
    </table>
  </div>
  <h4>{l s='Requests by product' d='Modules.Productpriceoffer.Admin'}</h4>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>{l s='Product' d='Modules.Productpriceoffer.Admin'}</th><th>{l s='Accepted requests' d='Modules.Productpriceoffer.Admin'}</th><th>{l s='Copy events' d='Modules.Productpriceoffer.Admin'}</th><th>{l s='Browsers with copy events' d='Modules.Productpriceoffer.Admin'}</th><th>{l s='Average price difference' d='Modules.Productpriceoffer.Admin'}</th></tr></thead>
      <tbody>
        {foreach $ppo_stats as $row}
          <tr>
            <td>{if $row.name}{$row.name|escape:'html':'UTF-8'} {/if}(ID {$row.id_product|intval})</td>
            <td>{$row.requests|intval}</td><td>{$row.copies|intval}</td><td>{$row.browsers|intval}</td>
            <td>{if isset($ppo_insights.by_product[$row.id_product])}{foreach $ppo_insights.by_product[$row.id_product] as $price}<div>{$price.average_difference|escape:'html':'UTF-8'} {$price.currency|escape:'html':'UTF-8'} ({$price.comparisons|intval})</div>{/foreach}{else}&mdash;{/if}</td>
          </tr>
        {foreachelse}
          <tr><td colspan="5">{l s='No data for this period.' d='Modules.Productpriceoffer.Admin'}</td></tr>
        {/foreach}
      </tbody>
    </table>
  </div>
  {if $ppo_stats_prev}<a class="btn btn-default" href="{$ppo_stats_prev|escape:'html':'UTF-8'}">{l s='Previous page' d='Modules.Productpriceoffer.Admin'}</a>{/if}
  {if $ppo_stats_next}<a class="btn btn-default" href="{$ppo_stats_next|escape:'html':'UTF-8'}">{l s='Next page' d='Modules.Productpriceoffer.Admin'}</a>{/if}
  <p class="help-block">{l s='Requests count toward the product’s primary category at the time of submission. The category and competitor lists show the top 25 entries.' d='Modules.Productpriceoffer.Admin'}</p>
  <div class="row">
    {foreach ['categories', 'competitors'] as $group}
      <div class="col-md-6">
        <h4>{if $group === 'categories'}{l s='Requests by category' d='Modules.Productpriceoffer.Admin'}{else}{l s='Requests by competitor' d='Modules.Productpriceoffer.Admin'}{/if}</h4>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>{if $group === 'categories'}{l s='Category' d='Modules.Productpriceoffer.Admin'}{else}{l s='Store' d='Modules.Productpriceoffer.Admin'}{/if}</th><th>{l s='Accepted requests' d='Modules.Productpriceoffer.Admin'}</th></tr></thead>
            <tbody>
              {foreach $ppo_insights[$group] as $row}
                <tr><td>{if $row.name}{$row.name|escape:'html':'UTF-8'} {/if}(ID {$row.id|intval})</td><td>{$row.requests|intval}</td></tr>
              {foreachelse}
                <tr><td colspan="2">{l s='No data for this period.' d='Modules.Productpriceoffer.Admin'}</td></tr>
              {/foreach}
            </tbody>
          </table>
        </div>
      </div>
    {/foreach}
  </div>
</div>

<div class="panel" id="ppo-requests">
  <h3>{l s='Saved requests' d='Modules.Productpriceoffer.Admin'}</h3>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>{l s='Date and product' d='Modules.Productpriceoffer.Admin'}</th><th>{l s='Competitor offer' d='Modules.Productpriceoffer.Admin'}</th><th>{l s='Customer' d='Modules.Productpriceoffer.Admin'}</th><th>{l s='Email status' d='Modules.Productpriceoffer.Admin'}</th><th></th></tr></thead>
      <tbody>
        {foreach $ppo_requests as $request}
          <tr>
            <td>{$request.created_at|escape:'html':'UTF-8'}<br>{$request.product_name|escape:'html':'UTF-8'} (ID {$request.id_product|intval})</td>
            <td>{$request.competitor_name|escape:'html':'UTF-8'}<br>
              <a href="{$request.offer_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='Open offer' d='Modules.Productpriceoffer.Admin'}</a><br>
              {$request.offer_price|escape:'html':'UTF-8'} {$request.currency|escape:'html':'UTF-8'}</td>
            <td><a href="mailto:{$request.email|escape:'url'|escape:'html':'UTF-8'}">{$request.email|escape:'html':'UTF-8'}</a>
              {if $request.note}<div style="white-space: pre-line">{$request.note|escape:'html':'UTF-8'}</div>{/if}</td>
            <td>
              {if $request.mail_status === 'sent'}{l s='Sent' d='Modules.Productpriceoffer.Admin'}
              {elseif $request.mail_status === 'failed'}{l s='Sending failed' d='Modules.Productpriceoffer.Admin'}
              {elseif $request.mail_status === 'sending'}{l s='Processing' d='Modules.Productpriceoffer.Admin'}
              {else}{l s='Saved only' d='Modules.Productpriceoffer.Admin'}{/if}
            </td>
            <td>
              <form method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}#ppo-requests">
                <input type="hidden" name="ppo_admin_action" value="erase">
                <input type="hidden" name="ppo_request_id" value="{$request.id_request|intval}">
                <button class="btn btn-default" type="submit" data-ppo-confirm="{l s='Erase the request details? The request will still count in statistics.' d='Modules.Productpriceoffer.Admin'}" onclick="return confirm(this.dataset.ppoConfirm)">{l s='Erase details' d='Modules.Productpriceoffer.Admin'}</button>
              </form>
            </td>
          </tr>
        {foreachelse}
          <tr><td colspan="5">{l s='No saved requests yet.' d='Modules.Productpriceoffer.Admin'}</td></tr>
        {/foreach}
      </tbody>
    </table>
  </div>
  {if $ppo_requests_prev}<a class="btn btn-default" href="{$ppo_requests_prev|escape:'html':'UTF-8'}">{l s='Previous page' d='Modules.Productpriceoffer.Admin'}</a>{/if}
  {if $ppo_requests_next}<a class="btn btn-default" href="{$ppo_requests_next|escape:'html':'UTF-8'}">{l s='Next page' d='Modules.Productpriceoffer.Admin'}</a>{/if}
</div>
