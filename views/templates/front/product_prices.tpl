{if $currencyrate_product_prices && $currencyrate_product_prices.pricesByCurrency|count > 0}
  <section class="currencyrate-product-prices">
    <h3>{l s='Price in other currencies' d='Modules.Currencyrate.Front'}</h3>
    <p class="currencyrate-base">{l s='Base: %s %s' sprintf=[$currencyrate_product_prices.basePrice, $currencyrate_product_prices.baseCurrency] d='Modules.Currencyrate.Front'}</p>
    <table class="table table-sm currencyrate-product-table">
      <tbody>
        {foreach from=$currencyrate_product_prices.pricesByCurrency key=code item=price}
          <tr>
            <td>{$code|escape:'html':'UTF-8'}</td>
            <td>{$price|string_format:"%.2f"}</td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  </section>
{/if}
