<section class="panel ppo-panel" id="ppo-requests">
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
              {if $request.note}<div class="ppo-request-note">{$request.note|escape:'html':'UTF-8'}</div>{/if}</td>
            <td>
              {if $request.mail_status === 'sent'}{l s='Sent' d='Modules.Productpriceoffer.Admin'}
              {elseif $request.mail_status === 'failed'}{l s='Sending failed' d='Modules.Productpriceoffer.Admin'}
              {elseif $request.mail_status === 'sending'}{l s='Processing' d='Modules.Productpriceoffer.Admin'}
              {else}{l s='Saved only' d='Modules.Productpriceoffer.Admin'}{/if}
            </td>
            <td>
              <form method="post" action="{$ppo_request_url|escape:'html':'UTF-8'}">
                <input type="hidden" name="ppo_admin_action" value="erase">
                <input type="hidden" name="ppo_request_id" value="{$request.id_request|intval}">
                <button class="btn btn-default" type="submit" data-ppo-confirm="{l s='Erase the request details? The request will still count in statistics.' d='Modules.Productpriceoffer.Admin'}">{l s='Erase details' d='Modules.Productpriceoffer.Admin'}</button>
              </form>
            </td>
          </tr>
        {foreachelse}
          <tr><td colspan="5">{l s='No saved requests yet.' d='Modules.Productpriceoffer.Admin'}</td></tr>
        {/foreach}
      </tbody>
    </table>
  </div>
  {if $ppo_requests_prev || $ppo_requests_next}
    <div class="ppo-actions">
      {if $ppo_requests_prev}<a class="btn btn-default" href="{$ppo_requests_prev|escape:'html':'UTF-8'}">{l s='Previous page' d='Modules.Productpriceoffer.Admin'}</a>{/if}
      {if $ppo_requests_next}<a class="btn btn-default" href="{$ppo_requests_next|escape:'html':'UTF-8'}">{l s='Next page' d='Modules.Productpriceoffer.Admin'}</a>{/if}
    </div>
  {/if}
</section>
