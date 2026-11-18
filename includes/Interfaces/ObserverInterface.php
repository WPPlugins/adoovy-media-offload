<?php

namespace Smart_Media_Offload\Interfaces;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

interface ObserverInterface
{
    /**
     * Register the observer with WordPress hooks.
     *
     * @return void
     */
    public function register(): void;
}
