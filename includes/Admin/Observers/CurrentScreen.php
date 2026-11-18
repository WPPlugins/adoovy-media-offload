<?php

namespace Smart_Media_Offload\Admin\Observers;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Admin\Observers\AdminHeader;
use Smart_Media_Offload\Admin\Observers\AdminFooterTexts;

use Smart_Media_Offload\Interfaces\ObserverInterface;

class CurrentScreen implements ObserverInterface
{
    public function __construct()
    {
        $this->register();
    }

    public function register(): void
    {
        add_action('current_screen', array($this, 'run'));
    }

    public function run($screen)
    {
        if (smof_is_settings_page()) :
            AdminHeader::getInstance();
            AdminFooterTexts::getInstance();
        endif;
    }

    // Prevent cloning of the instance
    private function __clone() {}

    // Prevent unserializing of the instance
    public function __wakeup() {}
}
