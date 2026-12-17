<?php
/**
 * Tinti Adminify — delegated account management (single-site WordPress).
 * Session switching uses the upstream GPL User Switching engine.
 */
if (!defined('ABSPATH')) exit;

function tinti_um_admin($user) {
    return $user instanceof WP_User && in_array('administrator', $user->roles, true) && !empty($user->allcaps['manage_options']);
}
function tinti_um_manager($user) {
    return $user instanceof WP_User && in_array('shop_manager', $user->roles, true) && !empty($user->allcaps['manage_woocommerce']);
}
function tinti_um_allowed_caps() {
    return array(
        'read'=>'Acessar painel',
        'edit_shop_orders'=>'Editar pedidos',
        'edit_others_shop_orders'=>'Editar pedidos de outros usuários',
        'edit_published_shop_orders'=>'Editar pedidos publicados',
        'read_private_shop_orders'=>'Visualizar pedidos privados',
        'publish_shop_orders'=>'Cadastrar pedidos',
        'edit_products'=>'Editar produtos',
        'edit_others_products'=>'Editar produtos de outros usuários',
        'edit_published_products'=>'Editar produtos publicados',
        'read_private_products'=>'Visualizar produtos privados',
        'publish_products'=>'Cadastrar produtos',
        'upload_files'=>'Enviar mídia'
    );
}
function tinti_um_role_allowed($slug) {
    if (strpos($slug,'tinti_seller_')!==0) return false;
    $role=get_role($slug);
    if (!$role || empty($role->capabilities['read'])) return false;
    foreach ($role->capabilities as $cap=>$grant) {
        if ($grant && !array_key_exists($cap,tinti_um_allowed_caps())) return false;
    }
    return true;
}
function tinti_um_can_delegate($actor,$target) {
    if (!tinti_um_manager($actor) || !($target instanceof WP_User) || count($target->roles)!==1 || !tinti_um_role_allowed(reset($target->roles))) return false;
    foreach ($target->allcaps as $cap=>$grant) {
        if ($grant && $cap!==reset($target->roles) && (!array_key_exists($cap,tinti_um_allowed_caps()) || empty($actor->allcaps[$cap]))) return false;
    }
    return true;
}
function tinti_um_switch_allowed($actor,$target) {
    if (is_multisite() || !get_option('tinti_um_switch_enabled',0) || !is_ssl() || !($actor instanceof WP_User) || !($target instanceof WP_User) || !$actor->ID || !$target->ID || $actor->ID===$target->ID) return false;
    // No nested switching; the engine's return action remains available.
    if (function_exists('current_user_switched') && current_user_switched()) return false;
    return tinti_um_admin($actor) || tinti_um_can_delegate($actor,$target);
}
add_action('plugins_loaded',function(){
    if (is_multisite() || version_compare(get_bloginfo('version'),'6.4','<') || !get_option('tinti_um_switch_enabled',0)) return;
    if (!class_exists('user_switching') && !function_exists('switch_to_user')) require_once __DIR__.'/vendor/user-switching/user-switching.php';
},0);
add_filter('map_meta_cap',function($caps,$cap,$uid,$args){
    if (!get_option('tinti_um_switch_enabled',0)) return $caps;
    if ($cap==='switch_off') return array('do_not_allow');
    if ($cap==='switch_to_user' && !tinti_um_switch_allowed(get_userdata($uid),get_userdata(absint($args[0]??0)))) return array('do_not_allow');
    return $caps;
},PHP_INT_MAX,4);
add_filter('user_has_cap',function($caps,$required,$args,$user){
    if (get_option('tinti_um_switch_enabled',0) && ($args[0]??'')==='switch_to_user') {
        $caps['switch_to_user']=tinti_um_switch_allowed($user,get_userdata(absint($args[2]??0)));
    }
    return $caps;
},PHP_INT_MAX,4);
function tinti_um_log($event,$actor,$target) {
    $log=get_option('tinti_um_audit',array());
    if (!is_array($log)) $log=array();
    array_unshift($log,array('time'=>time(),'event'=>$event,'actor'=>(int)$actor,'target'=>(int)$target));
    update_option('tinti_um_audit',array_slice($log,0,300),false);
}
add_action('switch_to_user',function($target,$actor){if(get_option('tinti_um_switch_enabled',0))tinti_um_log('Alternou usuário',$actor,$target);},10,2);
add_action('switch_back_user',function($target,$actor){if(get_option('tinti_um_switch_enabled',0))tinti_um_log('Retornou à conta',$actor,$target);},10,2);

add_action('admin_menu',function(){
    if (is_multisite()) return;
    add_submenu_page('tinti-admin','Perfis e permissões','Perfis e permissões','manage_options','tinti-um-roles','tinti_um_roles_page');
    if (tinti_um_admin(wp_get_current_user())) {
        add_submenu_page('tinti-admin','Gerenciar usuários','Gerenciar usuários','manage_options','tinti-um-users','tinti_um_users_page');
        add_submenu_page('tinti-admin','Histórico de acessos','Histórico de acessos','manage_options','tinti-um-audit','tinti_um_audit_page');
    } elseif(tinti_um_manager(wp_get_current_user())) {
        add_menu_page('Minha equipe','Minha equipe','manage_woocommerce','tinti-um-users','tinti_um_users_page','dashicons-groups',57);
    }
},90);
function tinti_um_require_admin(){
    if(is_multisite() || !tinti_um_admin(wp_get_current_user())) wp_die('Acesso negado.','',array('response'=>403));
}
function tinti_um_require_team(){
    $actor=wp_get_current_user();
    if(is_multisite() || (!tinti_um_admin($actor) && !tinti_um_manager($actor))) wp_die('Acesso negado.','',array('response'=>403));
    return $actor;
}
function tinti_um_redirect($page,$status) {
    wp_safe_redirect(add_query_arg(array('page'=>$page,'tinti_um_status'=>$status),admin_url('admin.php')));exit;
}
function tinti_um_notice(){
    $status=sanitize_key($_GET['tinti_um_status']??'');
    $messages=array('saved'=>'Configuração salva.','created'=>'Conta criada.','role'=>'Perfil salvo.','invalid'=>'Dados inválidos ou perfil não autorizado.','exists'=>'Nome de usuário, e-mail ou perfil já existente.');
    if(isset($messages[$status])) echo '<div class="notice '.(in_array($status,array('invalid','exists'),true)?'notice-error':'notice-success').'"><p>'.esc_html($messages[$status]).'</p></div>';
}
add_action('admin_post_tinti_um_save_role',function(){
    tinti_um_require_admin();check_admin_referer('tinti_um_save_role');
    $name=sanitize_text_field(wp_unslash($_POST['role_name']??''));
    $slug=sanitize_key('tinti_seller_'.sanitize_title($name));
    if(!$name || strlen($slug)>64 || $slug==='tinti_seller_')tinti_um_redirect('tinti-um-roles','invalid');
    $caps=array('read'=>true);
    foreach((array)($_POST['caps']??array()) as $cap) if(is_string($cap)&&array_key_exists($cap,tinti_um_allowed_caps()))$caps[$cap]=true;
    if(get_role($slug))tinti_um_redirect('tinti-um-roles','exists');
    if(!add_role($slug,$name,$caps))tinti_um_redirect('tinti-um-roles','invalid');
    tinti_um_log('Criou perfil: '.$slug,get_current_user_id(),0);
    tinti_um_redirect('tinti-um-roles','role');
});
add_action('admin_post_tinti_um_settings',function(){
    tinti_um_require_admin();check_admin_referer('tinti_um_settings');
    update_option('tinti_um_switch_enabled',empty($_POST['enabled'])?0:1,false);
    tinti_um_redirect('tinti-um-roles','saved');
});
add_action('admin_post_tinti_um_create_user',function(){
    $actor=tinti_um_require_team();check_admin_referer('tinti_um_create_user');
    $slug=sanitize_key(wp_unslash($_POST['seller_role']??''));
    if(!tinti_um_role_allowed($slug))tinti_um_redirect('tinti-um-users','invalid');
    if(!tinti_um_admin($actor)){
        foreach(get_role($slug)->capabilities as $cap=>$grant)if($grant&&empty($actor->allcaps[$cap]))tinti_um_redirect('tinti-um-users','invalid');
    }
    $login=sanitize_user(wp_unslash($_POST['username']??''),true);
    $email=sanitize_email(wp_unslash($_POST['email']??''));
    if(!$login||!validate_username($login)||!is_email($email))tinti_um_redirect('tinti-um-users','invalid');
    if(username_exists($login)||email_exists($email))tinti_um_redirect('tinti-um-users','exists');
    $id=wp_insert_user(array('user_login'=>$login,'user_email'=>$email,'user_pass'=>wp_generate_password(32,true,true),'role'=>$slug,'display_name'=>sanitize_text_field(wp_unslash($_POST['display_name']??$login))));
    if(is_wp_error($id))tinti_um_redirect('tinti-um-users','invalid');
    wp_new_user_notification($id,null,'user');
    tinti_um_log('Criou conta', $actor->ID,$id);
    tinti_um_redirect('tinti-um-users','created');
});
function tinti_um_roles_page(){
    tinti_um_require_admin();echo '<div class="wrap"><h1>Perfis e permissões</h1>';tinti_um_notice();
    echo '<p>Crie perfis de vendedores com permissões reais do WordPress. Ocultar menus não substitui essas permissões.</p><h2>Alternância de usuários</h2><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="tinti_um_settings">';wp_nonce_field('tinti_um_settings');
    echo '<label><input type="checkbox" name="enabled" value="1" '.checked(get_option('tinti_um_switch_enabled',0),1,false).'> Ativar alternância (HTTPS, WordPress 6.4+)</label>';submit_button('Salvar');echo '</form><hr><h2>Criar perfil</h2><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="tinti_um_save_role">';wp_nonce_field('tinti_um_save_role');
    echo '<p><label>Nome do perfil <input name="role_name" required placeholder="Vendedora"></label></p>';
    foreach(tinti_um_allowed_caps() as $cap=>$label)echo '<p><label><input type="checkbox" name="caps[]" value="'.esc_attr($cap).'" '.($cap==='read'?'checked disabled':'').'> '.esc_html($label).'</label></p>';
    submit_button('Criar perfil');echo '</form><h2>Perfis de venda existentes</h2><ul>';
    foreach(wp_roles()->roles as $slug=>$data)if(tinti_um_role_allowed($slug))echo '<li>'.esc_html($data['name']).'</li>';
    echo '</ul></div>';
}
function tinti_um_users_page(){
    $actor=tinti_um_require_team();echo '<div class="wrap"><h1>Gerenciar usuários</h1>';tinti_um_notice();
    echo '<h2>Criar vendedor</h2><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="tinti_um_create_user">';wp_nonce_field('tinti_um_create_user');
    echo '<p><label>Nome <input name="display_name" required></label></p><p><label>Usuário <input name="username" required></label></p><p><label>E-mail <input name="email" type="email" required></label></p><p><label>Perfil <select name="seller_role" required><option value="">Selecione</option>';
    foreach(wp_roles()->roles as $slug=>$data)if(tinti_um_role_allowed($slug))echo '<option value="'.esc_attr($slug).'">'.esc_html($data['name']).'</option>';
    echo '</select></label></p><p>O WordPress enviará um link para definição da senha por e-mail.</p>';submit_button('Criar vendedor');echo '</form><hr><h2>Usuários</h2><table class="widefat striped"><thead><tr><th>Nome</th><th>Perfil</th><th>Ação</th></tr></thead><tbody>';
    $page=max(1,absint($_GET['paged']??1));$args=array('number'=>50,'paged'=>$page,'orderby'=>'ID','order'=>'ASC');
    if(!tinti_um_admin($actor)){
        $roles=array_filter(array_keys(wp_roles()->roles),'tinti_um_role_allowed');if(!$roles){echo '</tbody></table><p>Nenhum perfil de vendedor cadastrado.</p></div>';return;}$args['role__in']=array_values($roles);
    }
    $query=new WP_User_Query($args);
    foreach($query->get_results() as $target){
        if(!tinti_um_admin($actor)&&!tinti_um_can_delegate($actor,$target))continue;
        echo '<tr><td>'.esc_html($target->display_name).'</td><td>'.esc_html(implode(', ',$target->roles)).'</td><td>';
        if(class_exists('user_switching')&&tinti_um_switch_allowed($actor,$target)&&current_user_can('switch_to_user',$target->ID))echo '<a href="'.esc_url(user_switching::switch_to_url($target)).'">Alternar usuário</a>';
        echo '</td></tr>';
    }
    echo '</tbody></table><p>';
    if($page>1)echo '<a href="'.esc_url(add_query_arg('paged',$page-1)).'">Anterior</a> ';
    if($page*50<$query->get_total())echo '<a href="'.esc_url(add_query_arg('paged',$page+1)).'">Próxima</a>';
    echo '</p></div>';
}
function tinti_um_audit_page(){
    tinti_um_require_admin();echo '<div class="wrap"><h1>Histórico de acessos</h1><p>Últimos 300 registros de alternância e criação de contas/perfis.</p><table class="widefat striped"><thead><tr><th>Data</th><th>Evento</th><th>Origem (ID)</th><th>Destino (ID)</th></tr></thead><tbody>';
    foreach((array)get_option('tinti_um_audit',array()) as $row)echo '<tr><td>'.esc_html(wp_date('d/m/Y H:i:s',$row['time'])).'</td><td>'.esc_html($row['event']).'</td><td>'.esc_html($row['actor']).'</td><td>'.esc_html($row['target']).'</td></tr>';
    echo '</tbody></table></div>';
}
