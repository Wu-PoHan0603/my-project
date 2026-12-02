<?php

namespace Config;

use Kint\Parser\ConstructablePluginInterface;
use Kint\Renderer\Rich\TabPluginInterface;
use Kint\Renderer\Rich\ValuePluginInterface;

/**
 * --------------------------------------------------------------------------
 * Kint
 * --------------------------------------------------------------------------
 *
 * We use Kint's `RichRenderer` and `CLIRenderer`. This area contains options
 * that you can set to customize how Kint works for you.
 *
 * @see https://kint-php.github.io/kint/ for details on these settings.
 */
class Kint
{
    /*
    |--------------------------------------------------------------------------
    | Global Settings
    |--------------------------------------------------------------------------
    */

    /**
     * @var list<class-string<ConstructablePluginInterface>|ConstructablePluginInterface>|null
     */
    public $plugins;

    // 定義 maxDepth 的初始值，供目前元件使用或讓部署設定覆寫。
    public int $maxDepth           = 6;
    // 定義 displayCalledFrom 的初始值，供目前元件使用或讓部署設定覆寫。
    public bool $displayCalledFrom = true;
    // 定義 expanded 的初始值，供目前元件使用或讓部署設定覆寫。
    public bool $expanded          = false;

    /*
    |--------------------------------------------------------------------------
    | RichRenderer Settings
    |--------------------------------------------------------------------------
    */
    public string $richTheme = 'aante-light.css';
    // 定義 richFolder 的初始值，供目前元件使用或讓部署設定覆寫。
    public bool $richFolder  = false;

    /**
     * @var array<string, class-string<ValuePluginInterface>>|null
     */
    public $richObjectPlugins;

    /**
     * @var array<string, class-string<TabPluginInterface>>|null
     */
    public $richTabPlugins;

    /*
    |--------------------------------------------------------------------------
    | CLI Settings
    |--------------------------------------------------------------------------
    */
    public bool $cliColors      = true;
    // 定義 cliForceUTF8 的初始值，供目前元件使用或讓部署設定覆寫。
    public bool $cliForceUTF8   = false;
    // 定義 cliDetectWidth 的初始值，供目前元件使用或讓部署設定覆寫。
    public bool $cliDetectWidth = true;
    // 定義 cliMinWidth 的初始值，供目前元件使用或讓部署設定覆寫。
    public int $cliMinWidth     = 40;
}
