(function($){

    $(function(){

        var $bar = $('#sip-floating-bar');
        var $reopen = $('#sip-floating-reopen');
        var $closeButton = $('.sip-close-button');
        var $reopenButton = $('#sip-floating-reopen .sip-reopen-button');

        if (!$bar.length) {
            return;
        }

        function formatMoney(num){
            return num.toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function hideBar() {
            $bar.hide();
            if ($reopen.length) {
                $reopen.show();
            }
            try {
                window.localStorage.setItem('sip_floating_bar_closed', '1');
            } catch (e) {
                // ignore localStorage errors
            }
        }

        function showBar() {
            $bar.show();
            if ($reopen.length) {
                $reopen.hide();
            }
            try {
                window.localStorage.removeItem('sip_floating_bar_closed');
            } catch (e) {
                // ignore localStorage errors
            }
        }

        function update(){
            if (typeof sip_vars === 'undefined') return;

            $.post(sip_vars.ajax_url, { action: 'sip_get_cart_info', _wpnonce: sip_vars.nonce }, function(res){

                if (!res || !res.success) return;

                var data = res.data;
                var total = parseFloat(data.total) || 0;
                var $message = $('#sip-message');
                var $success = $('#sip-success');
                var $missing = $('#sip-missing-amount');
                var $installmentsCount = $('#sip-installments-count');
                var $progress = $('#sip-progress-bar');

                // New tiered response
                if (typeof data.current_installments !== 'undefined') {
                    var current = parseInt(data.current_installments, 10) || 0;
                    var next_threshold = data.next_threshold;
                    var next_installments = parseInt(data.next_installments, 10) || 0;
                    var missing = parseFloat(data.missing) || 0;
                    var progress = parseFloat(data.progress) || 0;

                    if (next_threshold === null) {
                        // at highest tier
                        if ($message.length) $message.hide();
                        if ($progress.length) $progress.css('width', '100%');
                        if ($success.length) {
                            $success.text('🎉 ¡Tu compra aplica a ' + current + ' cuotas sin interés!').show();
                        } else {
                            $bar.prepend('<div class="sip-success" id="sip-success">🎉 ¡Tu compra aplica a '+current+' cuotas sin interés!</div>');
                        }
                    } else {
                        if ($success.length) $success.hide();
                        if ($message.length) {
                            if (current > 0) {
                                $message.html('💳 Tenés <strong>' + current + ' cuotas sin interés</strong>, te falta <strong id="sip-missing-amount">$' + formatMoney(missing) + '</strong> para tener <strong id="sip-installments-count">' + next_installments + ' cuotas sin interés</strong>.');
                            } else {
                                $message.html('💳 Te faltan <strong id="sip-missing-amount">$' + formatMoney(missing) + '</strong> para tener <strong id="sip-installments-count">' + next_installments + ' cuotas sin interés</strong>.');
                            }
                            $message.show();
                        }
                        if ($missing.length) $missing.text('$' + formatMoney(missing));
                        if ($installmentsCount.length) $installmentsCount.text(next_installments + ' cuotas sin interés');
                        if ($progress.length) $progress.css('width', progress + '%');
                    }

                } else {
                    // Fallback to old response format
                    var target = parseFloat(data.target) || 0;
                    var installments = parseInt(data.installments, 10) || 0;
                    var missing = parseFloat(data.missing) || 0;
                    var progress = parseFloat(data.progress) || (target > 0 ? Math.min(100, (total / target) * 100) : 0);

                    if ( total >= target ) {
                        if ($message.length) $message.hide();
                        if ($progress.length) $progress.css('width', '100%');
                        if ($success.length) {
                            $success.show();
                        } else {
                            $bar.prepend('<div class="sip-success" id="sip-success">🎉 ¡Tu compra aplica a '+installments+' cuotas sin interés!</div>');
                        }
                    } else {
                        if ($success.length) $success.hide();
                        if ($message.length) $message.show();
                        if ($missing.length) $missing.text('$' + formatMoney(missing));
                        if ($installmentsCount.length) $installmentsCount.text(installments + ' cuotas sin interés');
                        if ($progress.length) $progress.css('width', progress + '%');
                    }
                }

            }, 'json');
        }

        // Listen to WooCommerce events that indicate cart changes
        $(document.body).on('added_to_cart removed_from_cart cart_page_refreshed wc_fragments_refreshed updated_cart_totals', function(){
            update();
        });

        // Also listen for product qty changes
        $(document).on('change', '.qty, input[name*="quantity"]', function(){
            setTimeout(update, 300);
        });

        // Watch for DOM changes in cart elements (for Storefront mini-cart delete clicks)
        var cartObserver = null;
        try {
            var cartElements = document.querySelectorAll('.woocommerce-mini-cart, .product-list-item, [data-cart-fragment-count], .cart-fragment');
            if (cartElements.length > 0) {
                var config = { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style', 'data-*'] };
                var callback = function(mutations) {
                    // Debounce the update call
                    clearTimeout(window.sip_observer_timeout);
                    window.sip_observer_timeout = setTimeout(function(){
                        update();
                    }, 200);
                };
                cartObserver = new MutationObserver(callback);
                for (var i = 0; i < cartElements.length; i++) {
                    cartObserver.observe(cartElements[i], config);
                }
            }
        } catch (e) {
            // MutationObserver not supported or error occurred
        }

        if ($closeButton.length) {
            $closeButton.on('click', hideBar);
        }

        if ($reopenButton.length) {
            $reopenButton.on('click', function(){
                showBar();
                update();
            });
        }

        // initial state based on localStorage
        try {
            if (window.localStorage.getItem('sip_floating_bar_closed') === '1') {
                hideBar();
            }
        } catch (e) {
            // ignore localStorage errors
        }

        // initial check
        update();

    });

})(jQuery);
