<div class="addtocart-minimal-wrapper">

    {* --- STOCK --- *}
    {if isset($product.show_availability) && $product.show_availability}
        <div class="product-stock mb-2">
            {if isset($product.quantity) && $product.quantity > 0}
                <span class="text-success">
                    ✔ Stock disponible: {$product.quantity}
                </span>
            {else}
                <span class="text-danger">
                    ✖ Sin stock
                    {if isset($product.availability_message)}
                        — {$product.availability_message}
                    {/if}
                </span>
            {/if}
        </div>
    {/if}

    {* --- SELECTOR DE CANTIDAD --- *}
    <div class="product-quantity mb-3">
        <div class="qty-input d-flex align-items-center">
            <button type="button" class="btn btn-light qty-btn" data-action="decrease">-</button>

            <input 
                type="number"
                name="qty"
                class="form-control quantity_wanted mx-2"
                value="1"
                min="1"
                {if isset($product.quantity) && $product.quantity <= 0}disabled{/if}
            />

            <button type="button" class="btn btn-light qty-btn" data-action="increase">+</button>
        </div>
    </div>

    {* --- BOTÓN AÑADIR AL CARRITO --- *}
    <button 
        class="btn btn-primary add-to-cart"
        data-button-action="add-to-cart"
        {if isset($product.quantity) && $product.quantity <= 0}disabled{/if}
    >
        Añadir al carrito
    </button>

</div>
