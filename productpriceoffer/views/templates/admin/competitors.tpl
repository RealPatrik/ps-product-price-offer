<section class="panel ppo-panel" id="ppo-competitors">
  {if $ppo_editing}
    <h3>{if $ppo_selected.id_competitor}{l s='Edit store' d='Modules.Productpriceoffer.Admin'}{else}{l s='Add store' d='Modules.Productpriceoffer.Admin'}{/if}</h3>
    <form class="ppo-form" method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}&amp;ppo_edit={$ppo_selected.id_competitor|intval}">
      <input type="hidden" name="ppo_admin_action" value="competitor">
      <input type="hidden" name="ppo_competitor_id" value="{$ppo_selected.id_competitor|intval}">
      <div class="ppo-grid">
        <div class="form-group">
          <label for="ppo-competitor-name">{l s='Store name' d='Modules.Productpriceoffer.Admin'}</label>
          <input class="form-control" id="ppo-competitor-name" name="ppo_competitor_name" maxlength="120" value="{$ppo_selected.name|escape:'html':'UTF-8'}" required>
        </div>
        <div class="form-group">
          <label for="ppo-competitor-domain">{l s='Store domain' d='Modules.Productpriceoffer.Admin'}</label>
          <input class="form-control" id="ppo-competitor-domain" name="ppo_competitor_domain" maxlength="253"
                 value="{$ppo_selected.domain|escape:'html':'UTF-8'}" placeholder="example.com" aria-describedby="ppo-domain-help" required>
          <p class="help-block" id="ppo-domain-help">{l s='Enter the domain without protocol or path. The domain example.com also accepts links from www.example.com.' d='Modules.Productpriceoffer.Admin'}</p>
        </div>
      </div>
      <div class="form-group">
        <label class="ppo-choice"><input type="checkbox" name="ppo_competitor_active" value="1"{if $ppo_selected.active} checked{/if}> {l s='Active store' d='Modules.Productpriceoffer.Admin'}</label>
      </div>
      <fieldset class="ppo-fieldset">
        <legend>{l s='Product categories' d='Modules.Productpriceoffer.Admin'}</legend>
        <div class="form-group">
          <label class="ppo-choice">
            <input id="ppo-all-categories" type="checkbox" name="ppo_all_categories" value="1" aria-controls="ppo-category-picker" aria-describedby="ppo-all-categories-help"{if $ppo_selected.all_categories} checked{/if}>
            {l s='All categories' d='Modules.Productpriceoffer.Admin'}
          </label>
          <p class="help-block" id="ppo-all-categories-help">{l s='Includes categories created in the future in this shop.' d='Modules.Productpriceoffer.Admin'}</p>
        </div>
        <div class="form-group" id="ppo-category-picker">
          <label for="ppo-categories">{l s='Selected categories' d='Modules.Productpriceoffer.Admin'}</label>
          <select class="form-control" id="ppo-categories" name="ppo_category_ids[]" multiple size="8" aria-describedby="ppo-categories-help">
            {foreach $ppo_categories as $category}
              <option value="{$category.id_category|intval}"{if $category.selected} selected{/if}>
                {$category.indent|escape:'html':'UTF-8'}{$category.name|escape:'html':'UTF-8'} (ID {$category.id_category|intval}){if !$category.active} · {l s='Inactive category' d='Modules.Productpriceoffer.Admin'}{/if}
              </option>
            {/foreach}
          </select>
          <p class="help-block" id="ppo-categories-help">{l s='Hold Ctrl or Cmd to select multiple items. Include the subcategories where you want to offer this store.' d='Modules.Productpriceoffer.Admin'}</p>
        </div>
      </fieldset>
      <div class="ppo-actions">
        <button class="btn btn-primary" type="submit">{l s='Save store' d='Modules.Productpriceoffer.Admin'}</button>
        <a class="btn btn-default" href="{$ppo_admin_url|escape:'html':'UTF-8'}">{l s='Back to stores' d='Modules.Productpriceoffer.Admin'}</a>
      </div>
    </form>
  {else}
    <h3>{l s='Competitor stores' d='Modules.Productpriceoffer.Admin'}</h3>
    <div class="ppo-actions ppo-actions-top">
      <a class="btn btn-primary" href="{$ppo_admin_url|escape:'html':'UTF-8'}&amp;ppo_edit=0">{l s='Add store' d='Modules.Productpriceoffer.Admin'}</a>
    </div>
    {if $ppo_competitors}
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>{l s='Store' d='Modules.Productpriceoffer.Admin'}</th>
              <th>{l s='Domain' d='Modules.Productpriceoffer.Admin'}</th>
              <th>{l s='Product categories' d='Modules.Productpriceoffer.Admin'}</th>
              <th>{l s='Status' d='Modules.Productpriceoffer.Admin'}</th>
              <th><span class="sr-only">{l s='Edit' d='Modules.Productpriceoffer.Admin'}</span></th>
            </tr>
          </thead>
          <tbody>
            {foreach $ppo_competitors as $entry}
              <tr>
                <td>{$entry.name|escape:'html':'UTF-8'}</td>
                <td>{$entry.domain|escape:'html':'UTF-8'}</td>
                <td>
                  {if $entry.all_categories}{l s='All categories' d='Modules.Productpriceoffer.Admin'}
                  {elseif isset($ppo_assigned[$entry.id_competitor])}{$ppo_assigned[$entry.id_competitor]|sizeof}
                  {else}0{/if}
                </td>
                <td>{if $entry.active}{l s='Active' d='Modules.Productpriceoffer.Admin'}{else}{l s='Disabled' d='Modules.Productpriceoffer.Admin'}{/if}</td>
                <td><a href="{$ppo_admin_url|escape:'html':'UTF-8'}&amp;ppo_edit={$entry.id_competitor|intval}">{l s='Edit' d='Modules.Productpriceoffer.Admin'}</a></td>
              </tr>
            {/foreach}
          </tbody>
        </table>
      </div>
    {else}
      <p class="text-muted">{l s='No competitor stores yet.' d='Modules.Productpriceoffer.Admin'}</p>
    {/if}

    <details class="ppo-disclosure"{if $ppo_csv_open} open{/if}>
      <summary>{l s='CSV import and export' d='Modules.Productpriceoffer.Admin'}</summary>
      <div class="ppo-disclosure-content">
        <p>{l s='Use the export as a template. Enter * for all categories or separate category IDs with |. Use 1 for active or 0 for disabled.' d='Modules.Productpriceoffer.Admin'}</p>
        <p>{l s='An ID updates that store. Leave it empty to match by domain or add a new store. Imported rows replace the category assignments for those stores.' d='Modules.Productpriceoffer.Admin'}</p>
        <div class="ppo-csv-actions">
          <form method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}">
            <button class="btn btn-default" type="submit" name="ppo_admin_action" value="export_competitors">{l s='Export CSV' d='Modules.Productpriceoffer.Admin'}</button>
          </form>
          <form method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}" enctype="multipart/form-data">
            <input type="hidden" name="ppo_admin_action" value="import_competitors">
            <div>
              <label for="ppo-competitor-csv">{l s='CSV file' d='Modules.Productpriceoffer.Admin'}</label>
              <input id="ppo-competitor-csv" type="file" name="ppo_competitor_csv" accept=".csv,text/csv" required>
            </div>
            <button class="btn btn-default" type="submit">{l s='Import CSV' d='Modules.Productpriceoffer.Admin'}</button>
          </form>
        </div>
      </div>
    </details>
  {/if}
</section>
