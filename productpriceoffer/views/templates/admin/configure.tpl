<div class="panel">
  <h3>Nastavenie cenovej ponuky</h3>
  <form method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}">
    <input type="hidden" name="ppo_admin_action" value="settings">
    <div class="form-group">
      <label for="ppo-mode">Spracovanie žiadostí</label>
      <select class="form-control" id="ppo-mode" name="ppo_mode">
        <option value="store"{if $ppo_settings.mode === 'store'} selected{/if}>Ukladať do administrácie</option>
        <option value="mail"{if $ppo_settings.mode === 'mail'} selected{/if}>Posielať e-mailom</option>
        <option value="both"{if $ppo_settings.mode === 'both'} selected{/if}>Ukladať a posielať e-mailom</option>
      </select>
      <p class="help-block">V režime iba e-mail si modul uchová počty odoslaných žiadostí bez údajov z formulára.</p>
    </div>
    <div class="form-group">
      <label for="ppo-recipient">E-mail príjemcu</label>
      <input class="form-control" id="ppo-recipient" type="email" name="ppo_email" maxlength="254" value="{$ppo_settings.email|escape:'html':'UTF-8'}">
    </div>
    <div class="form-group">
      <label for="ppo-title">Nadpis ponuky</label>
      <input class="form-control" id="ppo-title" name="ppo_title" maxlength="120" value="{$ppo_settings.title|escape:'html':'UTF-8'}" required>
    </div>
    <div class="form-group">
      <label for="ppo-message">Text ponuky</label>
      <textarea class="form-control" id="ppo-message" name="ppo_message" rows="3" maxlength="900" required>{$ppo_settings.message|escape:'html':'UTF-8'}</textarea>
    </div>
    <div class="form-group">
      <label for="ppo-privacy-url">Odkaz na zásady ochrany osobných údajov (nepovinný)</label>
      <input class="form-control" id="ppo-privacy-url" type="url" name="ppo_privacy_url" maxlength="2000" value="{$ppo_settings.privacy_url|escape:'html':'UTF-8'}">
    </div>
    <div class="form-group">
      <label for="ppo-selector">CSS selektor názvu produktu (nepovinný)</label>
      <input class="form-control" id="ppo-selector" name="ppo_selector" maxlength="250" value="{$ppo_settings.selector|escape:'html':'UTF-8'}">
      <p class="help-block">Ak je pole prázdne, modul použije nadpis H1 s názvom produktu. Pri vlastnej téme možno zadať napríklad <code>.product__name</code>.</p>
    </div>
    <div class="checkbox">
      <label><input type="checkbox" name="ppo_track" value="1"{if $ppo_settings.track} checked{/if}> Merať kopírovanie názvov produktov</label>
    </div>
    <button class="btn btn-primary" type="submit">Uložiť nastavenia</button>
  </form>
</div>

<div class="panel" id="ppo-competitors">
  <h3>Konkurenčné e-shopy</h3>
  {if $ppo_competitors}
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>E-shop</th><th>Doména</th><th>Počet kategórií</th><th>Stav</th><th></th></tr></thead>
        <tbody>
        {foreach $ppo_competitors as $entry}
          <tr>
            <td>{$entry.name|escape:'html':'UTF-8'}</td>
            <td>{$entry.domain|escape:'html':'UTF-8'}</td>
            <td>{if isset($ppo_assigned[$entry.id_competitor])}{$ppo_assigned[$entry.id_competitor]|sizeof}{else}0{/if}</td>
            <td>{if $entry.active}Aktívny{else}Vypnutý{/if}</td>
            <td><a class="btn btn-default" href="{$ppo_admin_url|escape:'html':'UTF-8'}&amp;ppo_edit={$entry.id_competitor|intval}#ppo-edit">Upraviť</a></td>
          </tr>
        {/foreach}
        </tbody>
      </table>
    </div>
  {else}
    <p>Pridajte prvý e-shop a vyberte jeho kategórie. Ponuka sa zobrazí pri produktoch s aspoň jedným vhodným e-shopom.</p>
  {/if}

  <h4 id="ppo-edit">{if $ppo_selected.id_competitor}Upraviť e-shop{else}Pridať e-shop{/if}</h4>
  <form method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}&amp;ppo_edit={$ppo_selected.id_competitor|intval}#ppo-edit">
    <input type="hidden" name="ppo_admin_action" value="competitor">
    <input type="hidden" name="ppo_competitor_id" value="{$ppo_selected.id_competitor|intval}">
    <div class="form-group">
      <label for="ppo-competitor-name">Názov e-shopu</label>
      <input class="form-control" id="ppo-competitor-name" name="ppo_competitor_name" maxlength="120" value="{$ppo_selected.name|escape:'html':'UTF-8'}" required>
    </div>
    <div class="form-group">
      <label for="ppo-competitor-domain">Doména e-shopu</label>
      <input class="form-control" id="ppo-competitor-domain" name="ppo_competitor_domain" maxlength="253"
             value="{$ppo_selected.domain|escape:'html':'UTF-8'}" placeholder="napriklad.sk" required>
      <p class="help-block">Zadajte doménu bez protokolu a cesty. Napríklad pri <code>napriklad.sk</code> prejde aj odkaz z <code>www.napriklad.sk</code>.</p>
    </div>
    <div class="form-group">
      <label for="ppo-categories">Kategórie produktov</label>
      <select class="form-control" id="ppo-categories" name="ppo_category_ids[]" multiple size="12" aria-describedby="ppo-categories-help">
        {foreach $ppo_categories as $category}
          <option value="{$category.id_category|intval}"{if $category.selected} selected{/if}>
            {$category.indent|escape:'html':'UTF-8'}{$category.name|escape:'html':'UTF-8'} (ID {$category.id_category|intval}){if !$category.active} · neaktívna{/if}
          </option>
        {/foreach}
      </select>
      <p class="help-block" id="ppo-categories-help">Pri výbere viacerých položiek držte Ctrl alebo Cmd. Vyberte aj podkategórie, v ktorých chcete e-shop ponúkať.</p>
    </div>
    <div class="checkbox">
      <label><input type="checkbox" name="ppo_competitor_active" value="1"{if $ppo_selected.active} checked{/if}> Aktívny e-shop</label>
    </div>
    <button class="btn btn-primary" type="submit">Uložiť e-shop</button>
    {if $ppo_selected.id_competitor}
      <a class="btn btn-default" href="{$ppo_admin_url|escape:'html':'UTF-8'}#ppo-edit">Pridať ďalší e-shop</a>
    {/if}
  </form>
</div>

<div class="panel" id="ppo-statistics">
  <h3>Štatistiky</h3>
  <form class="form-inline" method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}#ppo-statistics">
    <input type="hidden" name="ppo_admin_action" value="filter">
    <label for="ppo-from">Od</label>
    <input class="form-control" id="ppo-from" name="ppo_from" type="date" value="{$ppo_from|escape:'html':'UTF-8'}">
    <label for="ppo-to">Do</label>
    <input class="form-control" id="ppo-to" name="ppo_to" type="date" value="{$ppo_to|escape:'html':'UTF-8'}">
    <button class="btn btn-default" type="submit">Zobraziť obdobie</button>
  </form>
  <p>
    <strong>{$ppo_totals.copies|intval}</strong> kopírovaní ·
    <strong>{$ppo_totals.browsers|intval}</strong> prehliadačov s kopírovaním ·
    <strong>{$ppo_totals.requests|intval}</strong> prijatých žiadostí
  </p>
  <p class="help-block">Prehliadače odhadujeme podľa platnej cookie relácie obchodu. Otvorenie v inom prehliadači alebo vymazanie cookies môže zvýšiť počet. Žiadosti zahŕňajú aj formuláre odoslané bez JavaScriptu.</p>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>Produkt</th><th>Kopírovania</th><th>Prehliadače s kopírovaním</th><th>Prijaté žiadosti</th></tr></thead>
      <tbody>
        {foreach $ppo_stats as $row}
          <tr>
            <td>{if $row.name}{$row.name|escape:'html':'UTF-8'} {/if}(ID {$row.id_product|intval})</td>
            <td>{$row.copies|intval}</td><td>{$row.browsers|intval}</td><td>{$row.requests|intval}</td>
          </tr>
        {foreachelse}
          <tr><td colspan="4">V zvolenom období tu zatiaľ nie sú údaje.</td></tr>
        {/foreach}
      </tbody>
    </table>
  </div>
  {if $ppo_stats_prev}<a class="btn btn-default" href="{$ppo_stats_prev|escape:'html':'UTF-8'}">Predchádzajúca strana</a>{/if}
  {if $ppo_stats_next}<a class="btn btn-default" href="{$ppo_stats_next|escape:'html':'UTF-8'}">Ďalšia strana</a>{/if}
</div>

<div class="panel" id="ppo-requests">
  <h3>Uložené žiadosti</h3>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>Dátum a produkt</th><th>Konkurenčná ponuka</th><th>Zákazník</th><th>E-mail modulu</th><th></th></tr></thead>
      <tbody>
        {foreach $ppo_requests as $request}
          <tr>
            <td>{$request.created_at|escape:'html':'UTF-8'}<br>{$request.product_name|escape:'html':'UTF-8'} (ID {$request.id_product|intval})</td>
            <td>{$request.competitor_name|escape:'html':'UTF-8'}<br>
              <a href="{$request.offer_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">Otvoriť ponuku</a><br>
              {$request.offer_price|escape:'html':'UTF-8'} {$request.currency|escape:'html':'UTF-8'}</td>
            <td><a href="mailto:{$request.email|escape:'url'|escape:'html':'UTF-8'}">{$request.email|escape:'html':'UTF-8'}</a>
              {if $request.note}<div style="white-space: pre-line">{$request.note|escape:'html':'UTF-8'}</div>{/if}</td>
            <td>
              {if $request.mail_status === 'sent'}Odoslaný
              {elseif $request.mail_status === 'failed'}Odoslanie zlyhalo
              {elseif $request.mail_status === 'sending'}Spracúva sa
              {else}Režim ukladania{/if}
            </td>
            <td>
              <form method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}#ppo-requests">
                <input type="hidden" name="ppo_admin_action" value="erase">
                <input type="hidden" name="ppo_request_id" value="{$request.id_request|intval}">
                <button class="btn btn-default" type="submit" onclick="return confirm('Vymazať údaje žiadosti? Počítadlo v štatistikách zostane zachované.')">Vymazať údaje</button>
              </form>
            </td>
          </tr>
        {foreachelse}
          <tr><td colspan="5">Zatiaľ tu nie sú uložené žiadne žiadosti.</td></tr>
        {/foreach}
      </tbody>
    </table>
  </div>
  {if $ppo_requests_prev}<a class="btn btn-default" href="{$ppo_requests_prev|escape:'html':'UTF-8'}">Predchádzajúca strana</a>{/if}
  {if $ppo_requests_next}<a class="btn btn-default" href="{$ppo_requests_next|escape:'html':'UTF-8'}">Ďalšia strana</a>{/if}
</div>
