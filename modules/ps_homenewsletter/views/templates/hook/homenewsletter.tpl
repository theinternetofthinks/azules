<div class="home-newsletter-block">
  <div class="inner-container">
    <div class="col">
      <h2>Suscríbete a la newsletter</h2>
      <p>Suscríbete, conócenos y accede a descuentos exclusivos.</p>
    </div>
    <div class="col">

        {if $newsletter_message}
          <div class="alert alert-info">
            {$newsletter_message}
          </div>
        {/if}

        <form action="" method="post" class="home-newsletter-form">
          <div class="fields">
            <input type="email" name="email" placeholder="Tu email" required />
            <button type="submit" name="submitNewsletterHome" class="btn btn-primary">
              Unirme
            </button>
          </div>
          <label class="privacy-check">
            <input type="checkbox" required />
            He leído y acepto la política de privacidad.
          </label>

  
        </form>
      </div>
  </div>
</div>
