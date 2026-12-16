<?php
/**
 * Tinti Adminify updater.
 * Checks a public JSON manifest hosted in the official Tinti Adminify GitHub repo.
 * Updates are shown in WordPress and must be installed manually.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('Tinti_Adminify_GitHub_Updater')) {
    final class Tinti_Adminify_GitHub_Updater {
        const REPOSITORY = 'devgustavotinti/tinti-adminify';
        const PLUGIN_SLUG = 'tinti-adminify';
        const MANIFEST_URL = 'https://raw.githubusercontent.com/devgustavotinti/tinti-adminify/main/update.json';
        const PACKAGE_BASE_URL = 'https://raw.githubusercontent.com/devgustavotinti/tinti-adminify/main/dist/';
        const CACHE_KEY = 'tinti_adminify_github_update_manifest';
        const CACHE_TTL = 21600; // 6 hours.

        public static function boot() {
            add_filter('pre_set_site_transient_update_plugins', array(__CLASS__, 'inject_update'));
            add_filter('plugins_api', array(__CLASS__, 'plugin_information'), 20, 3);
            add_filter('auto_update_plugin', array(__CLASS__, 'disable_auto_update'), 10, 2);
            add_filter('plugin_action_links_' . self::plugin_basename(), array(__CLASS__, 'plugin_action_links'));
            add_action('admin_init', array(__CLASS__, 'handle_manual_check'));
            add_action('admin_notices', array(__CLASS__, 'manual_check_notice'));
        }

        private static function plugin_file() {
            return __DIR__ . '/tinti-admin.php';
        }

        private static function plugin_basename() {
            return plugin_basename(self::plugin_file());
        }

        private static function installed_version() {
            if (!function_exists('get_plugin_data')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            $data = get_plugin_data(self::plugin_file(), false, false);
            return isset($data['Version']) ? (string) $data['Version'] : '0.0.0';
        }

        private static function get_manifest($force = false) {
            if (!$force) {
                $cached = get_transient(self::CACHE_KEY);
                if (is_array($cached) && !empty($cached['version']) && !empty($cached['download_url'])) {
                    return $cached;
                }
            }

            $url = self::MANIFEST_URL;
            if ($force) {
                $url = add_query_arg('tinti_check', (string) time(), $url);
            }
            $response = wp_remote_get($url, array(
                'timeout' => 12,
                'redirection' => 2,
                'headers' => array(
                    'Accept' => 'application/json',
                    'Cache-Control' => 'no-cache',
                    'User-Agent' => 'Tinti-Adminify-WordPress-Updater',
                ),
            ));
            if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
                return false;
            }

            $manifest = json_decode(wp_remote_retrieve_body($response), true);
            if (!is_array($manifest) || empty($manifest['version']) || empty($manifest['download_url'])) {
                return false;
            }
            $version = sanitize_text_field((string) $manifest['version']);
            $download = esc_url_raw((string) $manifest['download_url']);
            if (!preg_match('/^\d+(\.\d+){1,3}$/', $version)) {
                return false;
            }
            // Only accept packages hosted inside this public repository's dist directory.
            if (strpos($download, self::PACKAGE_BASE_URL) !== 0 || !preg_match('/\.zip$/i', $download)) {
                return false;
            }

            $manifest['version'] = $version;
            $manifest['download_url'] = $download;
            $manifest['details_url'] = !empty($manifest['details_url']) ? esc_url_raw($manifest['details_url']) : 'https://github.com/' . self::REPOSITORY;
            $manifest['requires'] = !empty($manifest['requires']) ? sanitize_text_field($manifest['requires']) : '6.2';
            $manifest['requires_php'] = !empty($manifest['requires_php']) ? sanitize_text_field($manifest['requires_php']) : '7.4';
            $manifest['changelog'] = isset($manifest['changelog']) ? sanitize_textarea_field($manifest['changelog']) : '';
            set_transient(self::CACHE_KEY, $manifest, self::CACHE_TTL);
            return $manifest;
        }

        public static function inject_update($transient) {
            if (!is_object($transient) || empty($transient->checked) || !is_array($transient->checked)) {
                return $transient;
            }
            $plugin = self::plugin_basename();
            if (!isset($transient->checked[$plugin])) {
                return $transient;
            }
            $manifest = self::get_manifest();
            if (!$manifest || !version_compare($manifest['version'], self::installed_version(), '>')) {
                return $transient;
            }

            $update = (object) array(
                'id' => 'https://github.com/' . self::REPOSITORY,
                'slug' => self::PLUGIN_SLUG,
                'plugin' => $plugin,
                'new_version' => $manifest['version'],
                'url' => $manifest['details_url'],
                'package' => $manifest['download_url'],
                'requires' => $manifest['requires'],
                'requires_php' => $manifest['requires_php'],
            );
            if (!isset($transient->response) || !is_array($transient->response)) {
                $transient->response = array();
            }
            $transient->response[$plugin] = $update;
            if (isset($transient->no_update) && is_array($transient->no_update)) {
                unset($transient->no_update[$plugin]);
            }
            return $transient;
        }

        public static function plugin_information($result, $action, $args) {
            if ($action !== 'plugin_information' || empty($args->slug) || $args->slug !== self::PLUGIN_SLUG) {
                return $result;
            }
            $manifest = self::get_manifest();
            if (!$manifest) {
                return $result;
            }
            $info = new stdClass();
            $info->name = 'Tinti Adminify';
            $info->slug = self::PLUGIN_SLUG;
            $info->version = $manifest['version'];
            $info->author = '<a href="https://tintimarketing.com.br/">Tinti Marketing</a>';
            $info->homepage = 'https://github.com/' . self::REPOSITORY;
            $info->download_link = $manifest['download_url'];
            $info->requires = $manifest['requires'];
            $info->requires_php = $manifest['requires_php'];
            $info->sections = array(
                'description' => 'Personalização do painel administrativo, tela de login e controle visual de menus por perfil.',
                'changelog' => !empty($manifest['changelog']) ? nl2br(esc_html($manifest['changelog'])) : 'Consulte o histórico de alterações no GitHub.',
            );
            return $info;
        }

        public static function disable_auto_update($update, $item) {
            if (isset($item->plugin) && $item->plugin === self::plugin_basename()) {
                return false;
            }
            return $update;
        }

        public static function plugin_action_links($links) {
            if (!current_user_can('update_plugins')) {
                return $links;
            }
            $url = wp_nonce_url(
                add_query_arg('tinti_adminify_check_updates', '1', admin_url('plugins.php')),
                'tinti_adminify_check_updates'
            );
            $links[] = '<a href="' . esc_url($url) . '">Verificar atualizações</a>';
            return $links;
        }

        public static function handle_manual_check() {
            if (empty($_GET['tinti_adminify_check_updates'])) {
                return;
            }
            if (!current_user_can('update_plugins')) {
                wp_die(esc_html__('Você não tem permissão para verificar atualizações.', 'tinti-adminify'));
            }
            check_admin_referer('tinti_adminify_check_updates');
            delete_transient(self::CACHE_KEY);
            delete_site_transient('update_plugins');
            if (function_exists('wp_update_plugins')) {
                wp_update_plugins();
            }
            wp_safe_redirect(add_query_arg('tinti_adminify_checked', '1', admin_url('plugins.php')));
            exit;
        }

        public static function manual_check_notice() {
            if (empty($_GET['tinti_adminify_checked']) || !current_user_can('update_plugins')) {
                return;
            }
            echo '<div class="notice notice-info is-dismissible"><p>Tinti Adminify: verificação concluída. Se houver uma versão nova publicada no GitHub, ela aparecerá na lista de plugins para atualização manual.</p></div>';
        }
    }

    Tinti_Adminify_GitHub_Updater::boot();
}
