<?php
/**
 * Plugin Name: Tinti Adminify
 * Description: Moderniza o painel administrativo e personaliza a tela de login do WordPress.
 * Version: 4.5.3
 * Author: Tinti Marketing
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */
if (!defined('ABSPATH')) exit;
function tinti_admin_options() {
    return wp_parse_args(get_option('tinti_admin_options', array()), array('primary'=>'#9206E5','logo'=>0,'login_logo_source'=>'custom','menu_logo'=>0,'menu_logo_source'=>'custom','support_phone'=>'5519971314577','dashboard'=>1,'menu_bg'=>'','modern'=>1,'hide_wp'=>1,'login_bg'=>'#F8F8F8','sidebar'=>'light','logo_height'=>96));
}

/**
 * Return the attachment selected for the login logo.
 * "site" uses the active theme's WordPress Site Identity logo.
 * "custom" uses the image selected in Tinti Adminify.
 * "wordpress" leaves the native WordPress login mark untouched.
 */
function tinti_admin_login_logo_id() {
    $o = tinti_admin_options();
    $source = isset($o['login_logo_source']) ? $o['login_logo_source'] : 'custom';
    if ($source === 'wordpress') return 0;
    $id = ($source === 'site') ? absint(get_theme_mod('custom_logo')) : absint($o['logo']);
    return ($id && wp_attachment_is_image($id)) ? $id : 0;
}
add_action('admin_init', function(){
    register_setting('tinti_admin_group','tinti_admin_options',array('type'=>'array','sanitize_callback'=>function($v){
        $v=is_array($v)?$v:array();
        $id=absint($v['logo']??0);
        return array('primary'=>sanitize_hex_color($v['primary']??'')?:'#9206E5','login_bg'=>sanitize_hex_color($v['login_bg']??'')?:'#F8F8F8','logo'=>wp_attachment_is_image($id)?$id:0,'login_logo_source'=>in_array($v['login_logo_source']??'custom',array('custom','site','wordpress'),true)?$v['login_logo_source']:'custom','menu_logo_source'=>in_array($v['menu_logo_source']??'custom',array('custom','site','none'),true)?$v['menu_logo_source']:'custom','support_phone'=>preg_replace('/[^0-9]/','',is_string($v['support_phone']??null)?$v['support_phone']:'5519971314577'),'menu_logo'=>wp_attachment_is_image(absint($v['menu_logo']??0))?absint($v['menu_logo']):0,'dashboard'=>empty($v['dashboard'])?0:1,'menu_bg'=>sanitize_hex_color($v['menu_bg']??'')?:'','sidebar'=>in_array($v['sidebar']??'',array('light','dark','purple'),true)?$v['sidebar']:'light','logo_height'=>max(40,min(180,absint($v['logo_height']??96))),'modern'=>empty($v['modern'])?0:1,'hide_wp'=>empty($v['hide_wp'])?0:1);
    }));
});
add_filter('admin_body_class',function($classes){$o=tinti_admin_options();return $classes.($o['modern']?' tinti-modern tinti-sidebar-'.(in_array($o['sidebar'],array('light','dark','purple'),true)?$o['sidebar']:'light'):'');});
add_action('admin_menu',function(){
    global $tinti_admin_page_hooks;
    $tinti_admin_page_hooks=array();
    $tinti_admin_page_hooks[]=add_menu_page('Tinti Adminify','Tinti Adminify','manage_options','tinti-admin','tinti_admin_page','dashicons-admin-customizer',58);
    $tinti_admin_page_hooks[]=add_submenu_page('tinti-admin','Controle de menus','Controle de menus','manage_options','tinti-admin-menus','tinti_admin_menus_page');
});
add_action('admin_init',function(){
    global $pagenow;
    if ($pagenow !== 'options-general.php' || empty($_GET['page'])) return;
    $page = sanitize_key(wp_unslash($_GET['page']));
    if (!in_array($page,array('tinti-admin','tinti-admin-menus'),true)) return;
    $args = array('page'=>$page);
    if ($page === 'tinti-admin-menus' && !empty($_GET['role'])) $args['role'] = sanitize_key(wp_unslash($_GET['role']));
    wp_safe_redirect(add_query_arg($args,admin_url('admin.php')));
    exit;
},1);

add_action('admin_enqueue_scripts',function($hook){
    $o=tinti_admin_options();
    if($o['modern']){
        wp_enqueue_style('tinti-admin',plugins_url('admin.css',__FILE__),array(),'4.5.3');
        wp_add_inline_style('tinti-admin',':root{--tinti-accent:'.(sanitize_hex_color($o['primary'])?:'#9206E5').';}');
        if(sanitize_hex_color($o['menu_bg'])) wp_add_inline_style('tinti-admin','body.tinti-modern{--ta-menu:'.sanitize_hex_color($o['menu_bg']).';}');
    }
    global $tinti_admin_page_hooks;
    if(in_array($hook,(array)$tinti_admin_page_hooks,true) && current_user_can('manage_options')){
        wp_enqueue_media(); wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('tinti-admin-settings',plugins_url('settings.js',__FILE__),array('jquery','wp-color-picker','jquery-ui-sortable'),'4.5.3',true);
        wp_enqueue_style('tinti-admin-settings',plugins_url('settings.css',__FILE__),array(),'4.5.3');
    }
});
function tinti_admin_page(){
    if(!current_user_can('manage_options')) return;
    $o=tinti_admin_options();
    $logo=wp_get_attachment_image_url($o['logo'],'medium');
    $site_logo_id=absint(get_theme_mod('custom_logo'));
    $site_logo=wp_attachment_is_image($site_logo_id)?wp_get_attachment_image_url($site_logo_id,'medium'):'';
    $login_logo_source=$o['login_logo_source']??'custom';
    $login_preview=$login_logo_source==='site'?$site_logo:($login_logo_source==='custom'?$logo:'');
    ?>
    <div class="wrap tinti-settings"><h1>Tinti Adminify</h1><p>Personalize a experiência administrativa sem alterar o site público.</p>
    <p><a class="button button-secondary" href="<?php echo esc_url(admin_url('admin.php?page=tinti-admin-menus')); ?>">Configurar menus por perfil</a></p>
    <form method="post" action="options.php"><?php settings_fields('tinti_admin_group'); ?>
    <section><h2>Painel administrativo</h2><p><label><input type="checkbox" name="tinti_admin_options[modern]" value="1" <?php checked($o['modern'],1); ?>> Ativar visual moderno</label></p>
    <p><label><input type="checkbox" name="tinti_admin_options[hide_wp]" value="1" <?php checked($o['hide_wp'],1); ?>> Ocultar ícone do WordPress na barra administrativa</label></p>
    <p><label for="tinti-primary">Cor de destaque</label></p><input id="tinti-primary" class="tinti-color" name="tinti_admin_options[primary]" value="<?php echo esc_attr($o['primary']); ?>" data-default-color="#9206E5">
    <p><label for="tinti-sidebar">Estilo do menu lateral</label></p><select id="tinti-sidebar" name="tinti_admin_options[sidebar]"><option value="light" <?php selected($o['sidebar'],'light'); ?>>Claro</option><option value="dark" <?php selected($o['sidebar'],'dark'); ?>>Escuro</option><option value="purple" <?php selected($o['sidebar'],'purple'); ?>>Roxo Tinti</option></select>
    <p><label for="tinti-menu-bg">Fundo personalizado do menu (opcional; limpe para usar o estilo)</label></p><input id="tinti-menu-bg" class="tinti-color" name="tinti_admin_options[menu_bg]" value="<?php echo esc_attr($o['menu_bg']); ?>">
    <p>Logo do menu lateral</p><?php tinti_admin_media_field('menu_logo',$o['menu_logo']); ?>
    <p><label for="tinti-support-phone">WhatsApp do suporte (código do país e DDD)</label></p><input type="tel" id="tinti-support-phone" name="tinti_admin_options[support_phone]" value="<?php echo esc_attr($o['support_phone']); ?>"><p class="description">Contato exibido no rodapé administrativo. Deixe vazio para ocultar o link de suporte.</p>
    <p><label><input type="checkbox" name="tinti_admin_options[dashboard]" value="1" <?php checked($o['dashboard'],1); ?>> Exibir visão geral e atalhos no painel</label></p></section>
    <section><h2>Tela de login</h2><p>Escolha qual identidade será exibida acima do formulário de acesso.</p>
    <input type="hidden" id="tinti-logo-id" name="tinti_admin_options[logo]" value="<?php echo esc_attr($o['logo']); ?>">
    <input type="hidden" id="tinti-logo-source" name="tinti_admin_options[login_logo_source]" value="<?php echo esc_attr($login_logo_source); ?>">
    <div class="tinti-logo-preview"><img alt="Prévia da logo do login" id="tinti-logo-preview" src="<?php echo esc_url($login_preview?:''); ?>" <?php if(!$login_preview) echo 'hidden'; ?>></div>
    <p class="tinti-login-logo-actions">
        <button type="button" class="button" id="tinti-choose-logo">Enviar / escolher logo</button>
        <button type="button" class="button" id="tinti-use-site-logo" data-logo-url="<?php echo esc_url($site_logo?:''); ?>" <?php disabled(!$site_logo); ?>>Usar logo do site</button>
        <button type="button" class="button" id="tinti-remove-logo">Remover logo</button>
    </p>
    <p class="description" id="tinti-login-logo-status"><?php
        if ($login_logo_source === 'site') {
            echo $site_logo ? 'Usando a logo definida em Identidade do site.' : 'Nenhuma logo está cadastrada na Identidade do site. O login exibirá a logo padrão do WordPress.';
        } elseif ($login_logo_source === 'custom' && $logo) {
            echo 'Usando a logo personalizada selecionada para o login.';
        } else {
            echo 'Usando a logo padrão do WordPress. Remover a logo aqui não altera a identidade do site.';
        }
    ?></p>
    <p><label for="tinti-height">Altura da logo (px)</label></p><input type="number" id="tinti-height" min="40" max="180" name="tinti_admin_options[logo_height]" value="<?php echo esc_attr($o['logo_height']); ?>">
    <p><label for="tinti-bg">Cor do fundo</label></p><input id="tinti-bg" class="tinti-color" name="tinti_admin_options[login_bg]" value="<?php echo esc_attr($o['login_bg']); ?>" data-default-color="#F8F8F8">
    <p><a href="<?php echo esc_url(wp_login_url()); ?>" target="_blank" rel="noopener noreferrer">Abrir login (use janela anônima para visualizar)</a></p></section>
    <?php submit_button('Salvar personalização'); ?></form></div><?php
}
add_action('admin_bar_menu',function($bar){if(is_admin() && tinti_admin_options()['hide_wp']) $bar->remove_node('wp-logo');},999);
add_action('login_enqueue_scripts',function(){
    $o=tinti_admin_options();
    wp_enqueue_style('tinti-login',plugins_url('login.css',__FILE__),array(),'4.5.3');
    $css=':root{--tinti-accent:'.(sanitize_hex_color($o['primary'])?:'#9206E5').';--tinti-login-bg:'.(sanitize_hex_color($o['login_bg'])?:'#F8F8F8').';}';
    $logo_id=tinti_admin_login_logo_id();
    $url=$logo_id?wp_get_attachment_image_url($logo_id,'large'):'';
    if($url){$css.='body.login h1 a{background-image:url("'.esc_url_raw($url).'");background-size:contain;width:100%;height:'.max(40,min(180,absint($o['logo_height']))).'px;}';}
    wp_add_inline_style('tinti-login',$css);
});
add_filter('login_headerurl',function($url){return tinti_admin_login_logo_id()?home_url('/'):$url;});
add_filter('login_headertext',function($text){return tinti_admin_login_logo_id()?get_bloginfo('name'):$text;});

add_action('in_admin_header',function(){
    if(!tinti_admin_options()['modern']) return;
    echo '<div class="tinti-workspace"><span class="tinti-workspace-mark" aria-hidden="true"><span class="dashicons dashicons-screenoptions"></span></span><span><strong>'.esc_html(get_bloginfo('name')).'</strong><small>Área administrativa</small></span><a class="tinti-visit" href="'.esc_url(home_url('/')).'" target="_blank" rel="noopener noreferrer">Ver site <span aria-hidden="true">↗</span></a></div>';
});

function tinti_admin_sidebar_logo_id(){
    $o=tinti_admin_options();
    if($o['menu_logo_source']==='none') return 0;
    $id=$o['menu_logo_source']==='site'?absint(get_theme_mod('custom_logo')):absint($o['menu_logo']);
    return $id && wp_attachment_is_image($id)?$id:0;
}
function tinti_admin_media_field($key,$id){
    $o=tinti_admin_options();
    $url=wp_get_attachment_image_url(tinti_admin_sidebar_logo_id(),'medium');
    $site_id=absint(get_theme_mod('custom_logo'));
    $site_url=$site_id && wp_attachment_is_image($site_id)?wp_get_attachment_image_url($site_id,'medium'):'';
    echo '<div class="tinti-media-field"><input class="tinti-media-id" type="hidden" name="tinti_admin_options[menu_logo]" value="'.esc_attr($id).'"><input class="tinti-media-source" type="hidden" name="tinti_admin_options[menu_logo_source]" value="'.esc_attr($o['menu_logo_source']).'"><div class="tinti-logo-preview"><img alt="Logo do menu" src="'.esc_url($url?:'').'" '.($url?'':'hidden').'></div><p class="tinti-login-logo-actions"><button type="button" class="button tinti-media-choose">Escolher logo</button> <button type="button" class="button tinti-media-site" data-logo-url="'.esc_url($site_url?:'').'" '.disabled(!$site_url,true,false).'>Usar logo do site</button> <button type="button" class="button tinti-media-remove">Remover logo</button></p><p class="description tinti-media-status">'.esc_html($o['menu_logo_source']==='site'?($site_url?'Usando a logo do site.':'Sem logo cadastrada; será exibido o nome do site.'):($url?'Usando logo personalizada.':'Exibindo o nome do site.')).'</p></div>';
}
add_filter('admin_footer_text',function($text){
    $o=tinti_admin_options();
    $html='Desenvolvido por <a href="https://tintimarketing.com.br/" target="_blank" rel="noopener noreferrer">Tinti Marketing</a>';
    $phone=preg_replace('/[^0-9]/','',(string)$o['support_phone']);
    if(preg_match('/^[1-9][0-9]{7,14}$/',$phone)){
        $message='Olá! Preciso falar com o suporte da Tinti Marketing. Site: '.home_url('/');
        $url='https://wa.me/'.$phone.'?text='.rawurlencode($message);
        $html.=' &nbsp;|&nbsp; <a href="'.esc_url($url).'" target="_blank" rel="noopener noreferrer">Falar com o suporte</a>';
    }
    return $html;
},99);
add_action('admin_enqueue_scripts',function(){
    $o=tinti_admin_options(); if(!$o['modern']) return;
    wp_enqueue_script('tinti-shell',plugins_url('shell.js',__FILE__),array('jquery'),'4.5.3',true);
    wp_localize_script('tinti-shell','tintiShell',array('logo'=>wp_get_attachment_image_url(tinti_admin_sidebar_logo_id(),'medium')?:'','name'=>get_bloginfo('name'),'home'=>admin_url('index.php')));
});
add_action('admin_notices',function(){
    $screen=get_current_screen(); $o=tinti_admin_options();
    if(!$screen || $screen->id!=='dashboard' || !$o['modern'] || !$o['dashboard']) return;
    echo '<section class="tinti-overview"><div class="tinti-hero"><div><h2>Bem-vindo(a), '.esc_html(wp_get_current_user()->display_name).'!</h2><p>Gerencie seu site em um só lugar.</p></div><a class="button button-primary" href="'.esc_url(home_url('/')).'">Ver site</a></div>';
    if(function_exists('wc_get_orders') && current_user_can('view_woocommerce_reports')){
        // Use WooCommerce CRUD, compatible with HPOS. Cache only aggregate figures.
        $key='tinti_stats_v4_1'; $stats=get_transient($key);
        if(!is_array($stats)){
            try {
                $from=(new DateTimeImmutable('today',wp_timezone()))->modify('-29 days')->getTimestamp();
                $args=array('type'=>'shop_order','status'=>array('wc-processing','wc-completed'),'date_paid'=>'>='.$from,'limit'=>100,'paginate'=>true,'return'=>'objects');
                $page=1;$total=0.0;$count=0;$complete=true;$currency=get_woocommerce_currency();$mixed=false;
                do { $args['page']=$page; $result=wc_get_orders($args); foreach($result->orders as $order){$count++;if($order->get_currency()!==$currency){$mixed=true;continue;} $total+=max(0,(float)$order->get_total()-(float)$order->get_total_refunded());} $page++; if($page>10 && $page<=$result->max_num_pages){$complete=false;break;} } while($page<=$result->max_num_pages);
                $stats=array('count'=>(int)$result->total,'total'=>$total,'complete'=>$complete&&!$mixed,'currency'=>$currency);set_transient($key,$stats,5*MINUTE_IN_SECONDS);
            } catch(Throwable $e){$stats=null;}
        }
        if(is_array($stats)){
            echo '<p class="tinti-period">Últimos 30 dias · pedidos pagos em processamento ou concluídos · atualização a cada 5 minutos</p><div class="tinti-metrics"><div><span>Pedidos pagos</span><strong>'.esc_html(number_format_i18n($stats['count'])).'</strong></div><div><span>Valor dos pedidos, menos reembolsos</span><strong>'.($stats['complete']?wp_kses_post(wc_price($stats['total'],array('currency'=>$stats['currency']))):'Indisponível').'</strong></div>';
            if(current_user_can('list_users')){ $users=count_users(); echo '<div><span>Contas com perfil Cliente (total)</span><strong>'.esc_html(number_format_i18n($users['avail_roles']['customer']??0)).'</strong></div>'; }
            echo '</div>'; if(!$stats['complete']) echo '<p>Valor indisponível: limite de consulta ou moedas diferentes.</p>';
        }else echo '<p>Não foi possível consultar os indicadores agora.</p>';
    }
    $links=array(array('edit_posts','post-new.php','Novo post','admin-post'),array('edit_pages','post-new.php?post_type=page','Nova página','admin-page'),array('upload_files','upload.php','Biblioteca de mídia','admin-media'),array('edit_products','post-new.php?post_type=product','Novo produto','cart'),array('edit_shop_orders',class_exists('Automattic\WooCommerce\Utilities\OrderUtil') && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()?'admin.php?page=wc-orders':'edit.php?post_type=shop_order','Pedidos','list-view'),array('manage_options','admin.php?page=tinti-admin','Personalizar painel','admin-appearance'));
    echo '<h3>Acesso rápido</h3><div class="tinti-shortcuts">';foreach($links as $link){if(!current_user_can($link[0]) || ($link[0]==='edit_products'&&!post_type_exists('product')))continue;echo '<a href="'.esc_url(admin_url($link[1])).'"><span class="dashicons dashicons-'.esc_attr($link[3]).'" aria-hidden="true"></span>'.esc_html($link[2]).'</a>';}echo '</div></section>';
});


/**
 * Tinti Adminify - visual admin menu visibility by role.
 * This feature hides selected menu entries from the sidebar. It does not
 * replace WordPress capabilities or block every direct URL/AJAX endpoint.
 */
add_action('admin_init', function(){
    register_setting('tinti_admin_menu_order_group', 'tinti_admin_menu_order', array(
        'type' => 'array',
        'sanitize_callback' => 'tinti_admin_sanitize_menu_order',
        'default' => array('menus' => array(), 'submenus' => array()),
    ));
    register_setting('tinti_admin_menus_group', 'tinti_admin_menu_visibility', array(
        'type' => 'array',
        'sanitize_callback' => 'tinti_admin_sanitize_menu_visibility',
        'default' => array(),
    ));
    register_setting('tinti_admin_menu_labels_group', 'tinti_admin_menu_labels', array(
        'type' => 'array',
        'sanitize_callback' => 'tinti_admin_sanitize_menu_labels',
        'default' => array('menus' => array(), 'submenus' => array()),
    ));
});


/**
 * Sanitize the global drag-and-drop menu order.
 * The order applies to every role; role-specific visibility remains independent.
 */
function tinti_admin_sanitize_menu_order($value) {
    if (!is_array($value) || !empty($value['reset'])) {
        return array('menus' => array(), 'submenus' => array());
    }
    $clean = array('menus' => array(), 'submenus' => array());
    if (!empty($value['menus']) && is_array($value['menus'])) {
        foreach ($value['menus'] as $slug) {
            $slug = sanitize_text_field(wp_unslash($slug));
            if ($slug !== '' && strpos($slug, 'separator') !== 0) $clean['menus'][] = $slug;
        }
        $clean['menus'] = array_values(array_unique($clean['menus']));
    }
    if (!empty($value['submenus']) && is_array($value['submenus'])) {
        foreach ($value['submenus'] as $parent => $children) {
            $parent = sanitize_text_field(wp_unslash($parent));
            if ($parent === '' || !is_array($children)) continue;
            foreach ($children as $child) {
                $child = sanitize_text_field(wp_unslash($child));
                if ($child !== '') $clean['submenus'][$parent][] = $child;
            }
            if (!empty($clean['submenus'][$parent])) {
                $clean['submenus'][$parent] = array_values(array_unique($clean['submenus'][$parent]));
            } else {
                unset($clean['submenus'][$parent]);
            }
        }
    }
    return $clean;
}

/**
 * Order menu/submenu records by saved slugs, retaining newly added plugin entries.
 */
function tinti_admin_order_items_by_slug($items, $saved_slugs) {
    if (!is_array($items) || !is_array($saved_slugs) || !$saved_slugs) return $items;
    $ordered = array();
    $used = array();
    foreach ($saved_slugs as $slug) {
        foreach ($items as $index => $item) {
            if (isset($used[$index]) || !is_array($item) || !isset($item[2])) continue;
            if ((string) $item[2] === (string) $slug) {
                $ordered[] = $item;
                $used[$index] = true;
                break;
            }
        }
    }
    foreach ($items as $index => $item) {
        if (!isset($used[$index])) $ordered[] = $item;
    }
    return $ordered;
}

/** Apply the saved top-level order while preserving WordPress separator positions. */
add_filter('custom_menu_order', '__return_true');
add_filter('menu_order', function($menu_order) {
    $saved = get_option('tinti_admin_menu_order', array());
    $saved_slugs = isset($saved['menus']) && is_array($saved['menus']) ? $saved['menus'] : array();
    if (!$saved_slugs || !is_array($menu_order)) return $menu_order;

    $current_items = array_values(array_filter($menu_order, function($slug) {
        return strpos((string) $slug, 'separator') !== 0;
    }));
    $ordered_items = array_values(array_filter($saved_slugs, function($slug) use ($current_items) {
        return in_array($slug, $current_items, true);
    }));
    $ordered_items = array_merge($ordered_items, array_values(array_diff($current_items, $ordered_items)));

    $result = array();
    $position = 0;
    foreach ($menu_order as $slug) {
        if (strpos((string) $slug, 'separator') === 0) {
            $result[] = $slug;
        } elseif (isset($ordered_items[$position])) {
            $result[] = $ordered_items[$position++];
        }
    }
    return $result;
}, 9999);

/** Apply saved submenu order after role-specific hidden submenus have been removed. */
add_action('admin_menu', function() {
    global $submenu;
    $saved = get_option('tinti_admin_menu_order', array());
    if (empty($saved['submenus']) || !is_array($saved['submenus']) || !is_array($submenu)) return;
    foreach ($saved['submenus'] as $parent => $slugs) {
        if (!isset($submenu[$parent]) || !is_array($slugs) || !$slugs) continue;
        $submenu[$parent] = tinti_admin_order_items_by_slug($submenu[$parent], $slugs);
    }
}, 10000);

function tinti_admin_sanitize_menu_visibility($value) {
    $existing = get_option('tinti_admin_menu_visibility', array());
    $clean = is_array($existing) ? $existing : array();
    if (!is_array($value)) return $clean;
    $roles = wp_roles()->roles;
    foreach ($value as $role => $rules) {
        $role = sanitize_key($role);
        if (!$role || $role === 'administrator' || !isset($roles[$role]) || !is_array($rules)) continue;
        $clean[$role] = array('menus' => array(), 'submenus' => array());
        if (!empty($rules['menus']) && is_array($rules['menus'])) {
            foreach ($rules['menus'] as $slug) {
                $slug = sanitize_text_field(wp_unslash($slug));
                if ($slug !== '') $clean[$role]['menus'][] = $slug;
            }
            $clean[$role]['menus'] = array_values(array_unique($clean[$role]['menus']));
        }
        if (!empty($rules['submenus']) && is_array($rules['submenus'])) {
            foreach ($rules['submenus'] as $parent => $children) {
                $parent = sanitize_text_field(wp_unslash($parent));
                if ($parent === '' || !is_array($children)) continue;
                foreach ($children as $child) {
                    $child = sanitize_text_field(wp_unslash($child));
                    if ($child !== '') $clean[$role]['submenus'][$parent][] = $child;
                }
                if (!empty($clean[$role]['submenus'][$parent])) {
                    $clean[$role]['submenus'][$parent] = array_values(array_unique($clean[$role]['submenus'][$parent]));
                } else {
                    unset($clean[$role]['submenus'][$parent]);
                }
            }
        }
    }
    return $clean;
}

function tinti_admin_menu_label($raw) {
    $label = preg_replace('/<span[^>]*>.*?<\/span>/s', '', (string) $raw);
    $label = wp_strip_all_tags($label);
    return trim(html_entity_decode($label, ENT_QUOTES, get_bloginfo('charset') ?: 'UTF-8'));
}


/** Sanitize optional global menu and submenu display names. Blank values keep WordPress defaults. */
function tinti_admin_sanitize_menu_labels($value) {
    $clean = array('menus' => array(), 'submenus' => array());
    if (!is_array($value)) return $clean;
    if (!empty($value['menus']) && is_array($value['menus'])) {
        foreach ($value['menus'] as $slug => $label) {
            $slug = sanitize_text_field(wp_unslash((string) $slug));
            $label = sanitize_text_field(wp_unslash((string) $label));
            if ($slug !== '' && $label !== '') $clean['menus'][$slug] = $label;
        }
    }
    if (!empty($value['submenus']) && is_array($value['submenus'])) {
        foreach ($value['submenus'] as $parent => $children) {
            $parent = sanitize_text_field(wp_unslash((string) $parent));
            if ($parent === '' || !is_array($children)) continue;
            foreach ($children as $slug => $label) {
                $slug = sanitize_text_field(wp_unslash((string) $slug));
                $label = sanitize_text_field(wp_unslash((string) $label));
                if ($slug !== '' && $label !== '') $clean['submenus'][$parent][$slug] = $label;
            }
            if (empty($clean['submenus'][$parent])) unset($clean['submenus'][$parent]);
        }
    }
    return $clean;
}

/** Replace a menu title while preserving WordPress count/accessibility badges. */
function tinti_admin_replace_menu_label($raw, $custom_label) {
    $decorations = '';
    if (preg_match_all('/<span\\b[^>]*>.*?<\\/span>/is', (string) $raw, $matches)) {
        foreach ($matches[0] as $span) {
            if (preg_match('/awaiting-mod|update-plugins|screen-reader-text|plugin-count|count-/i', $span)) {
                $decorations .= $span;
            }
        }
    }
    return esc_html($custom_label) . $decorations;
}

/** Apply custom names globally without changing menu slugs, capabilities or destination URLs. */
function tinti_admin_apply_menu_labels() {
    if (isset($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'tinti-admin-menus') return;
    $labels = get_option('tinti_admin_menu_labels', array());
    if (!is_array($labels)) return;
    global $menu, $submenu;
    if (is_array($menu)) {
        foreach ($menu as &$item) {
            if (!is_array($item) || empty($item[2])) continue;
            $slug = (string) $item[2];
            if (isset($labels['menus'][$slug]) && $labels['menus'][$slug] !== '') {
                $item[0] = tinti_admin_replace_menu_label($item[0] ?? '', $labels['menus'][$slug]);
            }
            if (empty($submenu[$slug]) || !is_array($submenu[$slug])) continue;
            foreach ($submenu[$slug] as &$child) {
                if (!is_array($child) || !isset($child[2])) continue;
                $child_slug = (string) $child[2];
                if (isset($labels['submenus'][$slug][$child_slug]) && $labels['submenus'][$slug][$child_slug] !== '') {
                    $child[0] = tinti_admin_replace_menu_label($child[0] ?? '', $labels['submenus'][$slug][$child_slug]);
                }
            }
            unset($child);
        }
        unset($item);
    }
}
add_action('admin_menu', 'tinti_admin_apply_menu_labels', 10050);

add_action('admin_post_tinti_admin_reset_menu_labels', function() {
    if (!current_user_can('manage_options')) wp_die('Acesso não autorizado.');
    check_admin_referer('tinti_admin_reset_menu_labels');
    delete_option('tinti_admin_menu_labels');
    wp_safe_redirect(add_query_arg(array('page' => 'tinti-admin-menus', 'tinti_labels_reset' => '1'), admin_url('admin.php')));
    exit;
});

function tinti_admin_menus_page() {
    if (!current_user_can('manage_options')) return;
    global $menu, $submenu;
    $roles = wp_roles()->roles;
    unset($roles['administrator']); // Keep the full menu for site administrators.
    $selected_role = isset($_GET['role']) ? sanitize_key(wp_unslash($_GET['role'])) : '';
    if (!$selected_role || !isset($roles[$selected_role])) {
        $role_keys = array_keys($roles);
        $selected_role = $role_keys ? $role_keys[0] : '';
    }
    $saved = get_option('tinti_admin_menu_visibility', array());
    $role_rules = isset($saved[$selected_role]) && is_array($saved[$selected_role]) ? $saved[$selected_role] : array();
    $hidden_menus = isset($role_rules['menus']) && is_array($role_rules['menus']) ? $role_rules['menus'] : array();
    $hidden_submenus = isset($role_rules['submenus']) && is_array($role_rules['submenus']) ? $role_rules['submenus'] : array();
    $menu_items = is_array($menu) ? $menu : array();
    $menu_order_settings = get_option('tinti_admin_menu_order', array());
    $saved_top_order = isset($menu_order_settings['menus']) && is_array($menu_order_settings['menus']) ? $menu_order_settings['menus'] : array();
    $saved_sub_order = isset($menu_order_settings['submenus']) && is_array($menu_order_settings['submenus']) ? $menu_order_settings['submenus'] : array();
    $sortable_menu_items = tinti_admin_order_items_by_slug(array_values(array_filter($menu_items, function($item) {
        return is_array($item) && !empty($item[2]) && strpos((string) $item[2], 'separator') !== 0;
    })), $saved_top_order);
    ?>
    <div class="wrap tinti-settings tinti-menu-manager">
        <h1>Controle de menus</h1>
        <p><a class="button button-secondary tinti-back-link" href="<?php echo esc_url(admin_url('admin.php?page=tinti-admin')); ?>">← Voltar para Tinti Adminify</a></p>
        <p>Organize o menu global e escolha quais itens cada perfil pode visualizar na barra lateral.</p>

        <div class="tinti-role-tabs">
            <?php foreach ($roles as $role_key => $role_data) : ?>
                <a class="button <?php echo $selected_role === $role_key ? 'button-primary' : ''; ?>" href="<?php echo esc_url(add_query_arg(array('page' => 'tinti-admin-menus', 'role' => $role_key), admin_url('admin.php'))); ?>"><?php echo esc_html(translate_user_role($role_data['name'])); ?></a>
            <?php endforeach; ?>
        </div>
        <?php $custom_menu_labels = get_option('tinti_admin_menu_labels', array()); ?>
        <section class="tinti-labels-panel">
            <h2><span class="dashicons dashicons-edit" aria-hidden="true"></span> Personalizar nomes dos menus</h2>
            <p>Os nomes originais continuam como padrão. Preencha somente os campos que deseja alterar; deixe em branco para manter o nome original. As alterações são globais para todos os perfis.</p>
            <form method="post" action="options.php">
                <?php settings_fields('tinti_admin_menu_labels_group'); ?>
                <div class="tinti-labels-list">
                    <?php foreach ($sortable_menu_items as $item) :
                        if (!is_array($item) || empty($item[2]) || strpos((string) $item[2], 'separator') === 0) continue;
                        $label_slug = (string) $item[2];
                        $original_label = tinti_admin_menu_label($item[0] ?? $label_slug);
                        if ($original_label === '') $original_label = $label_slug;
                        $custom_label = isset($custom_menu_labels['menus'][$label_slug]) ? $custom_menu_labels['menus'][$label_slug] : '';
                        $label_children = isset($submenu[$label_slug]) && is_array($submenu[$label_slug]) ? $submenu[$label_slug] : array();
                        $label_id = 'tinti-label-' . md5($label_slug);
                    ?>
                        <div class="tinti-label-item">
                            <label for="<?php echo esc_attr($label_id); ?>">
                                <strong><?php echo esc_html($original_label); ?></strong>
                                <input id="<?php echo esc_attr($label_id); ?>" type="text" maxlength="60" name="tinti_admin_menu_labels[menus][<?php echo esc_attr($label_slug); ?>]" value="<?php echo esc_attr($custom_label); ?>" placeholder="<?php echo esc_attr($original_label); ?>">
                            </label>
                            <?php if ($label_children) : ?>
                                <details class="tinti-label-submenus">
                                    <summary>Personalizar submenus (<?php echo esc_html(count($label_children)); ?>)</summary>
                                    <div class="tinti-label-submenu-list">
                                        <?php foreach ($label_children as $label_child) :
                                            if (!is_array($label_child) || !isset($label_child[2])) continue;
                                            $child_label_slug = (string) $label_child[2];
                                            $child_original = tinti_admin_menu_label($label_child[0] ?? $child_label_slug);
                                            if ($child_original === '') $child_original = $child_label_slug;
                                            $child_custom = isset($custom_menu_labels['submenus'][$label_slug][$child_label_slug]) ? $custom_menu_labels['submenus'][$label_slug][$child_label_slug] : '';
                                            $child_id = 'tinti-label-' . md5($label_slug . '|' . $child_label_slug);
                                        ?>
                                            <label for="<?php echo esc_attr($child_id); ?>">
                                                <span><?php echo esc_html($child_original); ?></span>
                                                <input id="<?php echo esc_attr($child_id); ?>" type="text" maxlength="60" name="tinti_admin_menu_labels[submenus][<?php echo esc_attr($label_slug); ?>][<?php echo esc_attr($child_label_slug); ?>]" value="<?php echo esc_attr($child_custom); ?>" placeholder="<?php echo esc_attr($child_original); ?>">
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="tinti-labels-footer">
                    <?php submit_button('Salvar nomes personalizados', 'primary', 'submit', false); ?>
                    <a class="button button-secondary" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=tinti_admin_reset_menu_labels'), 'tinti_admin_reset_menu_labels')); ?>">Restaurar todos os nomes originais</a>
                </p>
            </form>
        </section>
        <section class="tinti-order-panel">
            <h2><span class="dashicons dashicons-sort" aria-hidden="true"></span> Organizar menu lateral</h2>
            <p>Arraste os itens para definir a ordem do menu. Essa organização será aplicada a todos os perfis; os menus ocultos por perfil continuarão ocultos.</p>
            <form method="post" action="options.php">
                <?php settings_fields('tinti_admin_menu_order_group'); ?>
                <ol class="tinti-sortable-menu-list">
                    <?php foreach ($sortable_menu_items as $item) :
                        $slug = (string) $item[2];
                        $label = tinti_admin_menu_label($item[0] ?? $slug);
                        if ($label === '') $label = $slug;
                        $children = isset($submenu[$slug]) && is_array($submenu[$slug]) ? $submenu[$slug] : array();
                        $children = tinti_admin_order_items_by_slug($children, isset($saved_sub_order[$slug]) && is_array($saved_sub_order[$slug]) ? $saved_sub_order[$slug] : array());
                    ?>
                        <li class="tinti-sortable-menu-item">
                            <div class="tinti-sortable-row">
                                <button type="button" class="tinti-drag-handle" aria-label="<?php echo esc_attr('Arrastar ' . $label); ?>" title="Arraste para reorganizar">⠿</button>
                                <span class="tinti-order-number" aria-hidden="true"></span><span class="tinti-order-label"><?php echo esc_html($label); ?></span>
                                <span class="tinti-order-actions">
                                    <button type="button" class="button-link tinti-order-up" aria-label="<?php echo esc_attr('Mover ' . $label . ' para cima'); ?>">↑</button>
                                    <button type="button" class="button-link tinti-order-down" aria-label="<?php echo esc_attr('Mover ' . $label . ' para baixo'); ?>">↓</button>
                                </span>
                                <input type="hidden" name="tinti_admin_menu_order[menus][]" value="<?php echo esc_attr($slug); ?>">
                            </div>
                            <?php if ($children) : ?>
                                <details class="tinti-sortable-submenus">
                                    <summary><?php echo esc_html(count($children)); ?> submenus</summary>
                                    <ol class="tinti-sortable-submenu-list">
                                        <?php foreach ($children as $child) :
                                            if (!is_array($child) || !isset($child[2])) continue;
                                            $child_slug = (string) $child[2];
                                            $child_label = tinti_admin_menu_label($child[0] ?? $child_slug);
                                            if ($child_label === '') $child_label = $child_slug;
                                        ?>
                                            <li class="tinti-sortable-submenu-item">
                                                <span class="tinti-drag-handle" aria-hidden="true">⠿</span>
                                                <span class="tinti-order-label"><?php echo esc_html($child_label); ?></span>
                                                <span class="tinti-order-actions">
                                                    <button type="button" class="button-link tinti-order-up" aria-label="<?php echo esc_attr('Mover ' . $child_label . ' para cima'); ?>">↑</button>
                                                    <button type="button" class="button-link tinti-order-down" aria-label="<?php echo esc_attr('Mover ' . $child_label . ' para baixo'); ?>">↓</button>
                                                </span>
                                                <input type="hidden" name="tinti_admin_menu_order[submenus][<?php echo esc_attr($slug); ?>][]" value="<?php echo esc_attr($child_slug); ?>">
                                            </li>
                                        <?php endforeach; ?>
                                    </ol>
                                </details>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <p class="tinti-order-footer">
                    <button type="submit" class="button button-primary">Salvar organização</button>
                    <button type="submit" class="button button-secondary" name="tinti_admin_menu_order[reset]" value="1">Restaurar ordem original</button>
                </p>
            </form>
        </section>

        <section class="tinti-visibility-panel">
        <h2><span class="dashicons dashicons-visibility" aria-hidden="true"></span> Ocultar menus por perfil</h2>
        <p>Perfil selecionado: <strong><?php echo esc_html($selected_role && isset($roles[$selected_role]) ? translate_user_role($roles[$selected_role]['name']) : ''); ?></strong></p>
        <?php if (!$selected_role) : ?>
            <div class="notice notice-warning"><p>Não há perfis editáveis além de Administrador. Crie ou atribua outro perfil para configurar o menu da cliente.</p></div>
        <?php else : ?>
            <form method="post" action="options.php">
                <?php settings_fields('tinti_admin_menus_group'); ?>
                <input type="hidden" name="tinti_admin_menu_visibility[<?php echo esc_attr($selected_role); ?>][menus]" value="">
                <input type="hidden" name="tinti_admin_menu_visibility[<?php echo esc_attr($selected_role); ?>][submenus]" value="">
                <div class="tinti-menu-help"><strong>Como funciona:</strong> marque um menu principal para ocultar ele inteiro, incluindo seus submenus. Abra “Submenus” para ocultar apenas opções específicas.</div>
                <div class="tinti-menu-list">
                <?php foreach ($sortable_menu_items as $item) :
                    if (!is_array($item) || empty($item[2]) || strpos((string)$item[2], 'separator') === 0) continue;
                    $parent_slug = (string) $item[2];
                    $parent_label = tinti_admin_menu_label($item[0] ?? $parent_slug);
                    if ($parent_label === '') $parent_label = $parent_slug;
                    $children = isset($submenu[$parent_slug]) && is_array($submenu[$parent_slug]) ? $submenu[$parent_slug] : array();
                    $parent_checked = in_array($parent_slug, $hidden_menus, true);
                    ?>
                    <details class="tinti-menu-item" <?php echo $parent_checked ? 'data-hidden="1"' : ''; ?>>
                        <summary>
                            <span class="tinti-menu-title"><?php echo esc_html($parent_label); ?></span>
                            <label class="tinti-hide-control"><input type="checkbox" name="tinti_admin_menu_visibility[<?php echo esc_attr($selected_role); ?>][menus][]" value="<?php echo esc_attr($parent_slug); ?>" <?php checked($parent_checked); ?>> Ocultar menu inteiro</label>
                        </summary>
                        <?php if ($children) : ?>
                            <div class="tinti-submenu-list"><strong>Submenus</strong>
                            <?php foreach ($children as $child) :
                                if (!is_array($child) || !isset($child[2])) continue;
                                $child_slug = (string) $child[2];
                                $child_label = tinti_admin_menu_label($child[0] ?? $child_slug);
                                if ($child_label === '') $child_label = $child_slug;
                                $child_checked = isset($hidden_submenus[$parent_slug]) && in_array($child_slug, $hidden_submenus[$parent_slug], true);
                                ?>
                                <label class="tinti-submenu-row"><input type="checkbox" name="tinti_admin_menu_visibility[<?php echo esc_attr($selected_role); ?>][submenus][<?php echo esc_attr($parent_slug); ?>][]" value="<?php echo esc_attr($child_slug); ?>" <?php checked($child_checked); ?>> <?php echo esc_html($child_label); ?></label>
                            <?php endforeach; ?>
                            </div>
                        <?php else : ?>
                            <p class="tinti-no-submenu">Este item não possui submenus.</p>
                        <?php endif; ?>
                    </details>
                <?php endforeach; ?>
                </div>
                <?php submit_button('Salvar menus deste perfil'); ?>
            </form>
        <?php endif; ?>
        </section>
        <p class="description">Importante: esta ferramenta organiza o que aparece no menu lateral. Ela não substitui as permissões do WordPress nem bloqueia, sozinha, o acesso por URL direta. Para restringir ações e páginas de verdade, ajuste também a função/permissões do usuário.</p>
    </div>
    <?php
}

add_action('admin_menu', function() {
    if (current_user_can('manage_options')) return; // Administrators always retain the complete menu.
    $user = wp_get_current_user();
    $all_rules = get_option('tinti_admin_menu_visibility', array());
    if (!$user || empty($user->roles) || !is_array($all_rules)) return;
    $hide_parents = array();
    $hide_children = array();
    foreach ($user->roles as $role) {
        if (empty($all_rules[$role]) || !is_array($all_rules[$role])) continue;
        $rules = $all_rules[$role];
        if (!empty($rules['menus']) && is_array($rules['menus'])) $hide_parents = array_merge($hide_parents, $rules['menus']);
        if (!empty($rules['submenus']) && is_array($rules['submenus'])) {
            foreach ($rules['submenus'] as $parent => $children) {
                if (is_array($children)) foreach ($children as $child) $hide_children[] = array((string)$parent, (string)$child);
            }
        }
    }
    foreach (array_unique($hide_parents) as $slug) remove_menu_page($slug);
    foreach ($hide_children as $pair) remove_submenu_page($pair[0], $pair[1]);
}, 9999);


// GitHub public-release updater. Manual updates only.
require_once __DIR__ . '/updater.php';
