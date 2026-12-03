<section class="panel ppo-panel" id="ppo-statistics">
  <h3>{l s='Statistics' d='Modules.Productpriceoffer.Admin'}</h3>
  <form class="ppo-period" method="post" action="{$ppo_admin_url|escape:'html':'UTF-8'}">
    <input type="hidden" name="ppo_admin_action" value="filter">
    <div>
      <label for="ppo-from">{l s='From' d='Modules.Productpriceoffer.Admin'}</label>
      <input class="form-control" id="ppo-from" name="ppo_from" type="date" value="{$ppo_from|escape:'html':'UTF-8'}">
    </div>
    <div>
      <label for="ppo-to">{l s='To' d='Modules.Productpriceoffer.Admin'}</label>
      <input class="form-control" id="ppo-to" name="ppo_to" type="date" value="{$ppo_to|escape:'html':'UTF-8'}">
    </div>
    <button class="btn btn-default" type="submit">{l s='Show period' d='Modules.Productpriceoffer.Admin'}</button>
  </form>
  <dl class="ppo-metrics">
    <div><dt>{l s='Copy events' d='Modules.Productpriceoffer.Admin'}</dt><dd>{$ppo_totals.copies|intval}</dd></div>
    <div><dt>{l s='Browsers with copy events' d='Modules.Productpriceoffer.Admin'}</dt><dd>{$ppo_totals.browsers|intval}</dd></div>
    <div><dt>{l s='Accepted requests' d='Modules.Productpriceoffer.Admin'}</dt><dd>{$ppo_totals.requests|intval}</dd></div>
  </dl>
  <h4>{l s='Average price difference' d='Modules.Productpriceoffer.Admin'}</h4>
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
  {if $ppo_stats_prev || $ppo_stats_next}
    <div class="ppo-actions">
      {if $ppo_stats_prev}<a class="btn btn-default" href="{$ppo_stats_prev|escape:'html':'UTF-8'}">{l s='Previous page' d='Modules.Productpriceoffer.Admin'}</a>{/if}
      {if $ppo_stats_next}<a class="btn btn-default" href="{$ppo_stats_next|escape:'html':'UTF-8'}">{l s='Next page' d='Modules.Productpriceoffer.Admin'}</a>{/if}
    </div>
  {/if}
  <div class="ppo-grid">
    {foreach ['categories', 'competitors'] as $group}
      <div class="ppo-table-section">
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
  <details class="ppo-disclosure">
    <summary>{l s='How statistics are calculated' d='Modules.Productpriceoffer.Admin'}</summary>
    <div class="ppo-disclosure-content">
      <p>{l s='We estimate browsers from the shop cookie. Switching browsers or clearing cookies can increase the count. Requests include forms submitted without JavaScript.' d='Modules.Productpriceoffer.Admin'}</p>
      <p>{l s='The difference is our unit price including tax at submission minus the price entered by the customer. A positive value means the competitor was cheaper.' d='Modules.Productpriceoffer.Admin'}</p>
      <p>{l s='Price comparisons use the default variant when a product has variants. Product totals include older requests. Category, competitor and price comparisons are available for newly recorded data.' d='Modules.Productpriceoffer.Admin'}</p>
      <p>{l s='Requests count toward the product’s primary category at the time of submission. The category and competitor lists show the top 25 entries.' d='Modules.Productpriceoffer.Admin'}</p>
    </div>
  </details>
</section>
