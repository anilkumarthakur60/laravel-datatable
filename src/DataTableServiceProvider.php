<?php

declare(strict_types=1);

namespace Anil\DataTable;

use Anil\DataTable\Console\Commands\InspectCommand;
use Anil\DataTable\Console\Commands\InstallAiCommand;
use Anil\DataTable\Console\Commands\MakeDataTableCommand;
use Anil\DataTable\Console\Commands\McpCommand;
use Anil\DataTable\Contracts\Exporter;
use Anil\DataTable\Contracts\Importer;
use Anil\DataTable\Support\CsvExporter;
use Anil\DataTable\Support\CsvImporter;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class DataTableServiceProvider extends ServiceProvider
{
    /**
     * Cached contents of the bundled stylesheet, keyed so the file is read at
     * most once per process. Pure function of the file contents: Octane-safe.
     */
    private static ?string $inlineStyles = null;

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/datatable.php', 'datatable');

        // Bound rather than hardcoded so an application can register its own
        // writer (XLSX, PDF, a queued exporter) without touching the component.
        $this->app->bind(Exporter::class, CsvExporter::class);
        $this->app->bind(Importer::class, CsvImporter::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'datatable');
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'datatable');

        $this->registerBladeDirectives();

        if ($this->app->runningInConsole()) {
            $this->registerPublishing();
            $this->commands([MakeDataTableCommand::class, McpCommand::class, InspectCommand::class, InstallAiCommand::class]);
        }
    }

    /**
     * Return the bundled stylesheet wrapped in a guarded <style> tag.
     *
     * Any @import must precede every other rule, which is why the font block is
     * prepended here rather than appended. Only 'material-cdn' reaches out to
     * Google: the default icon set is bundled inline SVG, so a fresh install
     * makes no third-party request at all.
     */
    public static function inlineStyles(): string
    {
        if (self::$inlineStyles === null) {
            $css = @file_get_contents(__DIR__ . '/../resources/css/datatable.css');
            self::$inlineStyles = $css === false ? '' : $css;
        }

        return '<style id="dt-styles"' . self::styleNonceAttribute() . '>'
            . self::fontFaceBlock()
            . self::$inlineStyles
            . '</style>';
    }

    /**
     * The @font-face or @import needed by the configured icon set.
     *
     * 'material'    : a woff2 you host yourself, so there is no third-party
     *                  request, no CSP host to allow, and it works offline.
     * 'material-cdn': Google Fonts. Opt-in only: it needs fonts.googleapis.com
     *                  and fonts.gstatic.com in your CSP, fails visibly on an
     *                  air-gapped deployment, blocks rendering for three round
     *                  trips, and has been held to breach the GDPR in the EU.
     * anything else : nothing; icons render as bundled inline SVG.
     */
    private static function fontFaceBlock(): string
    {
        return match (config('datatable.icon_set', 'none')) {
            'material-cdn' => "@import url('https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200');\n",
            'material'     => sprintf(
                "@font-face{font-family:'Material Symbols Outlined';font-style:normal;font-weight:100 700;font-display:block;src:url('%s') format('woff2')}\n",
                asset('vendor/datatable/fonts/material-symbols-subset.woff2'),
            ),
            default => '',
        };
    }

    /**
     * A nonce attribute for the inline <style>, so the tag survives a CSP that
     * does not allow 'unsafe-inline'. Accepts a string or a callable.
     */
    private static function styleNonceAttribute(): string
    {
        $nonce = config('datatable.style_nonce');

        if (is_callable($nonce)) {
            $nonce = $nonce();
        }

        if (! is_string($nonce) || $nonce === '') {
            return '';
        }

        return ' nonce="' . e($nonce, false) . '"';
    }

    /**
     * Register the @dataTableStyles directive which inlines the bundled,
     * framework-independent stylesheet. The main view emits it once per page,
     * so the component is styled out of the box with zero setup. Users who
     * prefer bundling can instead publish the asset and link it themselves.
     */
    private function registerBladeDirectives(): void
    {
        Blade::directive('dataTableStyles', static fn (): string => '<?php echo \Anil\DataTable\DataTableServiceProvider::inlineStyles(); ?>');
    }

    private function registerPublishing(): void
    {
        $this->publishes([
            __DIR__ . '/../config/datatable.php' => config_path('datatable.php'),
        ], 'datatable-config');

        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/datatable'),
        ], 'datatable-views');

        $this->publishes([
            __DIR__ . '/../lang' => lang_path('vendor/datatable'),
        ], 'datatable-lang');

        $this->publishes([
            __DIR__ . '/../resources/css/datatable.css' => public_path('vendor/datatable/datatable.css'),
        ], 'datatable-assets');

        $this->publishes([
            __DIR__ . '/Console/stubs/datatable.stub' => base_path('stubs/datatable.stub'),
        ], 'datatable-stubs');

        $this->publishes([
            __DIR__ . '/../resources/ai/skills/datatable'    => base_path('.claude/skills/datatable'),
            __DIR__ . '/../resources/ai/agents/datatable.md' => base_path('.claude/agents/datatable.md'),
        ], 'datatable-ai');

        $this->publishes([
            __DIR__ . '/../config/datatable.php'        => config_path('datatable.php'),
            __DIR__ . '/../resources/views'             => resource_path('views/vendor/datatable'),
            __DIR__ . '/../lang'                        => lang_path('vendor/datatable'),
            __DIR__ . '/../resources/css/datatable.css' => public_path('vendor/datatable/datatable.css'),
        ], 'datatable');
    }
}
