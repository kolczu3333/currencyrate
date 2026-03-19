{extends file=$layout}

{block name='content'}
  <section id="content" class="page-content page-currencyrate">
    <header class="page-header">
      <h1 class="h1">{l s='Currency rates (last 30 days)' d='Modules.Currencyrate.Front'}</h1>
    </header>

    {if $currencyrate_rates|count > 0}
      <div class="card currencyrate-card">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-bordered table-labeled">
              <thead class="thead-default">
                <tr>
                  <th>
                    <a href="{$currencyrate_url|escape:'html':'UTF-8'}?sort=date&order={if $currencyrate_sort_by == 'date' && $currencyrate_sort_order == 'DESC'}asc{else}desc{/if}&page=1" class="text-decoration-none">
                      {l s='Date' d='Modules.Currencyrate.Front'}
                      {if $currencyrate_sort_by == 'date'}({$currencyrate_sort_order|strtolower}){/if}
                    </a>
                  </th>
                  <th>
                    <a href="{$currencyrate_url|escape:'html':'UTF-8'}?sort=currency_code&order={if $currencyrate_sort_by == 'currency_code' && $currencyrate_sort_order == 'DESC'}asc{else}desc{/if}&page=1" class="text-decoration-none">
                      {l s='Currency' d='Modules.Currencyrate.Front'}
                      {if $currencyrate_sort_by == 'currency_code'}({$currencyrate_sort_order|strtolower}){/if}
                    </a>
                  </th>
                  <th>
                    <a href="{$currencyrate_url|escape:'html':'UTF-8'}?sort=rate&order={if $currencyrate_sort_by == 'rate' && $currencyrate_sort_order == 'DESC'}asc{else}desc{/if}&page=1" class="text-decoration-none">
                      {l s='Rate (1 unit = X PLN)' d='Modules.Currencyrate.Front'}
                      {if $currencyrate_sort_by == 'rate'}({$currencyrate_sort_order|strtolower}){/if}
                    </a>
                  </th>
                </tr>
              </thead>
              <tbody>
                {foreach from=$currencyrate_rates item=rate}
                  <tr>
                    <td data-label="{l s='Date' d='Modules.Currencyrate.Front'}">{$rate.date|escape:'html':'UTF-8'}</td>
                    <td data-label="{l s='Currency' d='Modules.Currencyrate.Front'}">{$rate.currencyCode|escape:'html':'UTF-8'}</td>
                    <td data-label="{l s='Rate' d='Modules.Currencyrate.Front'}">{$rate.rate|string_format:"%.4f"}</td>
                  </tr>
                {/foreach}
              </tbody>
            </table>
          </div>

          {if $currencyrate_pagination.total_pages > 1}
            <nav class="pagination mt-3" aria-label="{l s='Rates pagination' d='Modules.Currencyrate.Front'}">
              <div class="d-flex flex-wrap align-items-center gap-2">
                {if $currencyrate_pagination.prev_url}
                  <a href="{$currencyrate_pagination.prev_url|escape:'html':'UTF-8'}" class="btn btn-outline-secondary btn-sm">{l s='Previous' d='Modules.Currencyrate.Front'}</a>
                {/if}
                <span class="small text-muted">
                  {l s='Page %s of %s' sprintf=[$currencyrate_pagination.current, $currencyrate_pagination.total_pages] d='Modules.Currencyrate.Front'}
                </span>
                {if $currencyrate_pagination.next_url}
                  <a href="{$currencyrate_pagination.next_url|escape:'html':'UTF-8'}" class="btn btn-outline-secondary btn-sm">{l s='Next' d='Modules.Currencyrate.Front'}</a>
                {/if}
              </div>
            </nav>
          {/if}
        </div>
      </div>
    {else}
      <div class="alert alert-info" role="alert">
        {l s='No rate data. Sync rates in module configuration.' d='Modules.Currencyrate.Front'}
      </div>
    {/if}
  </section>
{/block}
