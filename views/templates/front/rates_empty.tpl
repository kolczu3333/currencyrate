{extends file=$layout}

{block name='content'}
  <section id="content" class="page-content page-currencyrate">
    <header class="page-header">
      <h1 class="h1">{l s='Currency rates' d='Modules.Currencyrate.Front'}</h1>
    </header>
    <div class="alert alert-warning" role="alert">
      {l s='Currency rate service is not available.' d='Modules.Currencyrate.Front'}
    </div>
  </section>
{/block}
