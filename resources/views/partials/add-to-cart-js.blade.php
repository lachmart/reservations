{{-- Adds a product to the cart over AJAX from any form.add-to-cart-form and
     updates the nav badge and the card's "V košíku" count. Included by every
     card; @once keeps it to one copy per page. --}}
@once
<script>
(function () {
    function setBadge(count) { window.setCartCount && window.setCartCount(count); }
    document.addEventListener('submit', async function (e) {
        var form = e.target.closest('form.add-to-cart-form');
        if (!form) return;
        e.preventDefault();
        var pid = Number(form.querySelector('input[name="product_id"]').value);
        var amt = Number((form.querySelector('input[name="amount"]') || {}).value || 1);
        try {
            var res = await axios.post(form.getAttribute('action'), { product_id: pid, amount: amt });
            var data = res.data || {};
            setBadge(Number(data.cart_count || 0));
            var card = form.closest('[data-product-card]');
            var countEl = document.getElementById('product-count-' + pid);
            var row = card ? card.querySelector('[data-in-cart-row]') : null;
            if (countEl) countEl.textContent = String(data.product_count || 0);
            if (row) row.classList.toggle('hidden', !((data.product_count || 0) > 0));
            window.showToast && window.showToast(data.message || 'Přidáno do košíku');
        } catch (err) {
            window.showToast && window.showToast((err && err.response && err.response.data && err.response.data.message) || 'Nelze přidat do košíku', true);
        }
    });
})();
</script>
@endonce
