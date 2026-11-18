<?php

namespace Smart_Media_Offload\Admin\Observers;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Interfaces\ObserverInterface;

class AdminFooterTexts implements ObserverInterface
{
    private static $instance = null;

    private function __construct()
    {
        $this->register();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function register(): void
    {
        add_action('admin_footer_text', [$this, 'run']);
        add_filter('update_footer', [$this, 'admin_footer_version_text']);
    }

    public function run($text)
    {
        return smof_get_copyright_text();
    }

    public function admin_footer_version_text($text)
    {
        global $smof;
        return "Version " . $smof->version;
    }

    // Prevent cloning of the instance
    private function __clone() {}

    // Prevent unserializing of the instance
    public function __wakeup() {}
}
