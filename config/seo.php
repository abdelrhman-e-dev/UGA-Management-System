<?php

return [

    'site_name' => env('SEO_SITE_NAME', env('APP_NAME', 'UGA Management System')),

    'title' => env('SEO_TITLE', 'UGA Management System | UGA Sports Academy'),

    'description' => env('SEO_DESCRIPTION', 'نظام إدارة أكاديمية UGA لإدارة اللاعبين والفرق والاشتراكات والمدفوعات والتقارير المالية.'),

    'keywords' => env('SEO_KEYWORDS', 'UGA, UGA Sports Academy, UGA Academy, إدارة الأكاديمية, إدارة اللاعبين, إدارة الفرق, الاشتراكات, المدفوعات, التقارير المالية'),

    'author' => env('SEO_AUTHOR', 'UGA Sports Academy'),

    'locale' => env('SEO_LOCALE', 'ar_EG'),

    'robots' => env('SEO_ROBOTS', 'noindex, nofollow'),

    'theme_color' => env('SEO_THEME_COLOR', '#6D28D9'),

    'icon' => env('SEO_ICON', 'images/logo.svg'),

    'apple_touch_icon' => env('SEO_APPLE_TOUCH_ICON', 'images/LOGO.png'),

    'image' => env('SEO_IMAGE', 'images/LOGO.png'),

];
