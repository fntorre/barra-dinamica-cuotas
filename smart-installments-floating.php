<?php
/**
 * Plugin Name: Smart Installments Floating
 * Description: Barra flotante de cuotas sin interés para WooCommerce.
 * Version: 1.1.0
 * Author: Nico
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action('admin_menu', 'sip_admin_menu');

function sip_admin_menu() {
    add_menu_page(
        'Smart Installments',
        'Smart Installments',
        'manage_options',
        'smart-installments-floating',
        'sip_admin_page',
        'dashicons-money-alt',
        56
    );
}

add_action('admin_init', 'sip_register_settings');

function sip_register_settings() {
    register_setting('sip_settings_group', 'sip_min_amount');
    register_setting('sip_settings_group', 'sip_installments');
    register_setting('sip_settings_group', 'sip_tiers');
}

function sip_admin_page() {
?>

<div class="wrap">
    <h1 style="color:#00d084; display:flex; align-items:center; gap:10px;">
        <span style="font-size:32px;">💳</span>
        Smart Installments - Financiación sin interés
    </h1>
    <p style="font-size:15px; color:#666; max-width:600px;">Configura planes de cuotas sin interés para tus clientes. La barra flotante se actualizará automáticamente en tu tienda.</p>

    <form method="post" action="options.php">

        <?php
            settings_fields('sip_settings_group');
            do_settings_sections('sip_settings_group');
        ?>

        <table class="form-table" style="background:white; border-radius:6px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,0.08); border-collapse:separate; border-spacing:0;">

            <tr>
                <th scope="row">Monto mínimo para programa</th>
                <td>
                    <input type="number"
                           name="sip_min_amount"
                           value="<?php echo esc_attr(get_option('sip_min_amount', 2000000)); ?>"
                           class="regular-text"
                           style="padding:8px; border:1px solid #ddd; border-radius:4px;" />
                    <p class="description">Monto mínimo de compra para acceder al programa de financiación.</p>
                </td>
            </tr>

            <tr>
                <th scope="row">Cuotas por defecto</th>
                <td>
                    <input type="number"
                           name="sip_installments"
                           value="<?php echo esc_attr(get_option('sip_installments', 12)); ?>"
                           class="small-text"
                           style="padding:8px; border:1px solid #ddd; border-radius:4px;" />
                    <p class="description">Número de cuotas sin interés (usado como fallback).</p>
                </td>
            </tr>

            <tr>
                <th scope="row">Escalas de financiación</th>
                <td>
                    <input type="hidden" name="sip_tiers" id="sip_tiers_field" value="<?php echo esc_attr(get_option('sip_tiers', "250000:3\n500000:6\n1000000:12")); ?>" />

                    <div id="sip_tiers_editor" style="background:#f9f9f9; padding:20px; border-radius:8px; border-left:4px solid #00d084;">
                        <h4 style="margin-top:0; color:#333;">Ofertas de financiación sin interés</h4>
                        <p style="font-size:13px; color:#666; margin-bottom:15px;">Configura montos mínimos y sus correspondientes cuotas sin interés</p>
                        
                        <table id="sip_tiers_table" style="width:100%; background:white; border-collapse:collapse; margin-bottom:15px; border-radius:6px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,0.08);">
                            <thead>
                                <tr style="background:linear-gradient(135deg, #00d084 0%, #00b366 100%); color:white;">
                                    <th style="width:50%; padding:12px 15px; text-align:left; font-weight:600;">Monto mínimo</th>
                                    <th style="width:35%; padding:12px 15px; text-align:left; font-weight:600;">Cuotas sin interés</th>
                                    <th style="width:15%; padding:12px 15px; text-align:center; font-weight:600;"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>

                        <button type="button" class="button button-primary" id="sip_add_tier" style="background:#00d084; border-color:#00d084; color:white; font-weight:600; padding:8px 16px; border-radius:4px; cursor:pointer;">+ Agregar escala</button>
                        <p class="description" style="margin-top:10px;">Los cambios se guardarán automáticamente al guardar la página.</p>
                    </div>

                    <script>
                    (function(){
                        var container = document.getElementById('sip_tiers_editor');
                        if (!container) return;

                        function parseRaw(raw) {
                            var lines = raw.split(/\r?\n/);
                            var items = [];
                            for (var i=0;i<lines.length;i++){
                                var line = lines[i].trim();
                                if (!line) continue;
                                var m = line.match(/^([0-9\.,\s]+)\s*[:;\-\,|]\s*(\d+)$/);
                                if (m) {
                                    var num = m[1].replace(/[^0-9]/g,'');
                                    items.push({threshold: num, installments: m[2]});
                                }
                            }
                            return items;
                        }

                        function buildRow(threshold, installments) {
                            var tr = document.createElement('tr');
                            tr.style.borderBottom = '1px solid #eee';
                            tr.innerHTML = '<td style="padding:12px 15px;"><input class="widefat" type="number" min="0" name="tier_threshold[]" placeholder="Ej: 250000" value="'+(threshold||'')+'" style="padding:8px; border:1px solid #ddd; border-radius:4px; width:100%; font-size:14px;" onchange="this.style.borderColor=this.value?\'#00d084\':#ddd;" onblur="this.style.borderColor=\'#ddd;\';" /></td>'+
                                           '<td style="padding:12px 15px;"><input class="widefat" type="number" min="1" name="tier_installments[]" placeholder="Ej: 3" value="'+(installments||'')+'" style="padding:8px; border:1px solid #ddd; border-radius:4px; width:100%; font-size:14px;" onchange="this.style.borderColor=this.value?\'#00d084\':#ddd;" onblur="this.style.borderColor=\'#ddd;\';" /></td>'+
                                           '<td style="padding:12px 15px; text-align:center;"><button type="button" class="button sip-remove-tier" style="background:#f44; color:white; border:none; border-radius:3px; padding:5px 10px; cursor:pointer; font-size:12px; transition:background 0.2s;">Quitar</button></td>';
                            
                            var removeBtn = tr.querySelector('.sip-remove-tier');
                            if (removeBtn) {
                                removeBtn.addEventListener('mouseover', function(){ this.style.background = '#c22'; });
                                removeBtn.addEventListener('mouseout', function(){ this.style.background = '#f44'; });
                            }
                            
                            return tr;
                        }

                        function refreshTable() {
                            var raw = document.getElementById('sip_tiers_field').value || '';
                            var items = parseRaw(raw);
                            var tbody = document.querySelector('#sip_tiers_table tbody');
                            tbody.innerHTML = '';
                            for (var i=0;i<items.length;i++){
                                tbody.appendChild(buildRow(items[i].threshold, items[i].installments));
                            }
                        }

                        function addEmptyRow(){
                            var tbody = document.querySelector('#sip_tiers_table tbody');
                            tbody.appendChild(buildRow('',''));
                        }

                        // init
                        refreshTable();

                        // events
                        document.getElementById('sip_add_tier').addEventListener('click', function(e){
                            e.preventDefault();
                            addEmptyRow();
                        });

                        document.addEventListener('click', function(e){
                            if (e.target && e.target.classList && e.target.classList.contains('sip-remove-tier')){
                                e.preventDefault();
                                var tr = e.target.closest('tr');
                                if (tr) tr.parentNode.removeChild(tr);
                            }
                        });

                        // on submit: serialize rows into hidden field
                        var form = container.closest('form');
                        if (form) {
                            form.addEventListener('submit', function(){
                                var thresholds = document.getElementsByName('tier_threshold[]');
                                var installments = document.getElementsByName('tier_installments[]');
                                var out = [];
                                for (var i=0;i<thresholds.length;i++){
                                    var t = String(thresholds[i].value||'').replace(/[^0-9]/g,'');
                                    var ins = String(installments[i].value||'').replace(/[^0-9]/g,'');
                                    if (t && ins) {
                                        out.push(t + ':' + ins);
                                    }
                                }
                                document.getElementById('sip_tiers_field').value = out.join('\n');
                            });
                        }

                    })();
                    </script>
                </td>
            </tr>

        </table>

        <?php submit_button('Guardar configuración', 'primary', 'submit', true, array('style' => 'background:#00d084; border-color:#00d084; color:white; padding:10px 20px; font-size:15px; font-weight:600; border-radius:4px;')); ?>

    </form>
</div>

<?php
}

add_action('wp_enqueue_scripts', 'sip_enqueue_scripts');

function sip_enqueue_scripts() {

    if ( is_admin() ) {
        return;
    }

    wp_enqueue_script('sip-floating', plugins_url('sip-floating.js', __FILE__), array('jquery'), '1.0', true);

    wp_localize_script('sip-floating', 'sip_vars', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('sip_nonce'),
    ));

}

add_action('wp_ajax_nopriv_sip_get_cart_info', 'sip_get_cart_info');
add_action('wp_ajax_sip_get_cart_info', 'sip_get_cart_info');

function sip_get_cart_info() {

    if ( ! function_exists('WC') || ! WC()->cart ) {
        wp_send_json_error('no_cart');
    }

    $total = floatval(WC()->cart->total);

    $raw_tiers = get_option('sip_tiers', '');
    $tiers = sip_parse_tiers($raw_tiers);

    // Fallback to single-settings for backward compatibility
    if ( empty($tiers) ) {
        $target = (float) get_option('sip_min_amount', 2000000);
        $installments = (int) get_option('sip_installments', 12);

        $missing = max(0, $target - $total);
        $progress = $target > 0 ? min(100, ($total / $target) * 100) : 0;

        wp_send_json_success(array(
            'total' => $total,
            'target' => $target,
            'installments' => $installments,
            'missing' => $missing,
            'progress' => $progress,
        ));
    }

    // Determine current and next tier
    $current_installments = 0;
    $current_threshold = 0;
    $next_threshold = null;
    $next_installments = 0;

    foreach ($tiers as $threshold => $inst) {
        if ($total >= $threshold) {
            $current_installments = $inst;
            $current_threshold = $threshold;
            continue;
        }
        if ($next_threshold === null) {
            $next_threshold = $threshold;
            $next_installments = $inst;
            break;
        }
    }

    $max_threshold = max(array_keys($tiers));

    if ($next_threshold === null) {
        // already at or above highest tier
        $missing = 0;
        $progress = 100;
    } else {
        $missing = max(0, $next_threshold - $total);
        $progress = $next_threshold > 0 ? min(100, ($total / $next_threshold) * 100) : 0;
    }

    wp_send_json_success(array(
        'total' => $total,
        'tiers' => $tiers,
        'current_installments' => $current_installments,
        'current_threshold' => $current_threshold,
        'next_threshold' => $next_threshold,
        'next_installments' => $next_installments,
        'missing' => $missing,
        'progress' => $progress,
        'max_threshold' => $max_threshold,
    ));

}


function sip_parse_tiers($raw) {
    $tiers = array();
    if (!is_string($raw) || trim($raw) === '') {
        return $tiers;
    }

    $lines = preg_split('/\r\n|\r|\n/', $raw);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') continue;

        // Accept formats like 250000:3 or 250.000:3 or 250000 - 3
        if (preg_match('/^([0-9\.,\s]+)\s*[:;\-\,|]\s*(\d+)$/', $line, $m)) {
            $num = preg_replace('/[^0-9]/', '', $m[1]);
            $threshold = floatval($num);
            $inst = intval($m[2]);
            if ($threshold > 0 && $inst > 0) {
                $tiers[$threshold] = $inst;
            }
        }
    }

    if (!empty($tiers)) {
        ksort($tiers, SORT_NUMERIC);
    }

    return $tiers;
}

add_action('wp_footer', 'sip_render_floating_bar');

function sip_render_floating_bar() {

    if ( ! function_exists('WC') || ! WC()->cart ) {
        return;
    }

    if ( is_admin() ) {
        return;
    }

    $total = floatval(WC()->cart->total);

    $raw_tiers = get_option('sip_tiers', '');
    $tiers = sip_parse_tiers($raw_tiers);

    // Fallback to single-settings
    if ( empty($tiers) ) {
        $target = (float) get_option('sip_min_amount', 2000000);
        $installments = (int) get_option('sip_installments', 12);

        if ( $target <= 0 ) {
            return;
        }

        $progress = min(100, ($total / $target) * 100);

        $use_tiers = false;
    } else {
        $use_tiers = true;

        $current_installments = 0;
        $current_threshold = 0;
        $next_threshold = null;
        $next_installments = 0;

        foreach ($tiers as $threshold => $inst) {
            if ($total >= $threshold) {
                $current_installments = $inst;
                $current_threshold = $threshold;
                continue;
            }
            if ($next_threshold === null) {
                $next_threshold = $threshold;
                $next_installments = $inst;
                break;
            }
        }

        if ($next_threshold === null) {
            $progress = 100;
        } else {
            $progress = $next_threshold > 0 ? min(100, ($total / $next_threshold) * 100) : 0;
        }
    }

?>


<div id="sip-floating-bar" class="sip-floating-bar">
    <button type="button" class="sip-close-button" aria-label="Cerrar ventana">×</button>

    <?php if ( empty($tiers) ) : ?>

        <?php if ( $total >= $target ) : ?>

            <div class="sip-success" id="sip-success">
                🎉 ¡Tu compra aplica a <?php echo esc_html($installments); ?> cuotas sin interés!
            </div>

        <?php else : ?>

            <div class="sip-message" id="sip-message">
                💳 Te faltan
                <strong id="sip-missing-amount">
                    $<?php echo number_format($target - $total, 0, ',', '.'); ?>
                </strong>
                para acceder a
                <strong id="sip-installments-count">
                    <?php echo esc_html($installments); ?> cuotas sin interés
                </strong>
            </div>

            <div class="sip-progress-wrapper">
                <div id="sip-progress-bar" class="sip-progress-bar"
                     style="width: <?php echo esc_attr($progress); ?>%;">
                </div>
            </div>

        <?php endif; ?>

    <?php else : ?>

        <?php if ($next_threshold === null) : ?>

            <div class="sip-success" id="sip-success">
                🎉 ¡Tu compra aplica a <?php echo esc_html($current_installments); ?> cuotas sin interés!
            </div>

        <?php else : ?>

            <div class="sip-message" id="sip-message">
                <?php if ($current_installments > 0) : ?>
                    💳 Tenés <strong><?php echo esc_html($current_installments); ?> cuotas sin interés</strong>, te falta
                <?php else : ?>
                    💳 Te faltan
                <?php endif; ?>
                <strong id="sip-missing-amount">
                    $<?php echo number_format($next_threshold - $total, 0, ',', '.'); ?>
                </strong>
                para tener
                <strong id="sip-installments-count">
                    <?php echo esc_html($next_installments); ?> cuotas sin interés
                </strong>
            </div>

            <div class="sip-progress-wrapper">
                <div id="sip-progress-bar" class="sip-progress-bar"
                     style="width: <?php echo esc_attr($progress); ?>%;">
                </div>
            </div>

        <?php endif; ?>


    <?php endif; ?>

</div>

<div id="sip-floating-reopen" class="sip-floating-reopen" style="display:none;">
    <button type="button" class="sip-reopen-button">Financiación</button>
</div>

<?php
}

add_action('wp_head', 'sip_styles');

function sip_styles() {
?>

<style>

.sip-floating-bar {
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 340px;
    background: linear-gradient(135deg, #1a1a1a 0%, #0d0d0d 100%);
    color: #fff;
    padding: 30px 18px 18px;
    border-radius: 14px;
    z-index: 999999;
    box-shadow: 0 12px 40px rgba(0,208,132,0.2), 0 4px 12px rgba(0,0,0,0.3);
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    font-size: 14px;
    border: 1px solid rgba(0,208,132,0.1);
}

.sip-message,
.sip-success {
    margin-bottom: 12px;
    line-height: 1.6;
    font-size: 14px;
}

.sip-progress-wrapper {
    width: 100%;
    height: 8px;
    background: rgba(255,255,255,0.1);
    border-radius: 10px;
    overflow: hidden;
    margin-top: 8px;
    box-shadow: inset 0 1px 3px rgba(0,0,0,0.2);
}

.sip-progress-bar {
    height: 100%;
    background: linear-gradient(90deg, #00d084 0%, #00b366 100%);
    transition: width 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 0 12px rgba(0,208,132,0.5);
}

.sip-close-button {
    position: absolute;
    top: -15px;
    left: -15px;
    width: 32px;
    height: 32px;
    border: none;
    background: rgb(0 0 0 / 70%);
    color: #fff;
    border-radius: 50%;
    cursor: pointer;
    font-size: 18px;
    line-height: 1;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2;
    transition: all 0.2s ease;
    border: 1px solid;
}

.sip-close-button:hover {
    background: rgba(255,255,255,0.25);
    transform: scale(1.1);
}

.sip-floating-reopen {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 999998;
}

.sip-reopen-button {
    border: none;
    background: linear-gradient(135deg, #00d084 0%, #00b366 100%);
    color: #fff;
    padding: 14px 20px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 700;
    font-size: 13px;
    box-shadow: 0 8px 20px rgba(0,208,132,0.3);
    transition: all 0.3s ease;
    display: inline-block;
}

.sip-reopen-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(0,208,132,0.4);
}

@media(max-width: 768px) {

    .sip-floating-bar {
        left: 10px;
        right: 10px;
        bottom: 10px;
        width: auto;
        font-size: 13px;
    }

    .sip-floating-reopen {
        left: 10px;
        right: 10px;
        bottom: 10px;
    }

}

</style>

<?php
}
