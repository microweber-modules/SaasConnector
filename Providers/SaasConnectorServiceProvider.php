<?php

namespace Modules\SaasConnector\Providers;

use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;
use MicroweberPackages\LaravelModules\Providers\BaseModuleServiceProvider;

class SaasConnectorServiceProvider extends BaseModuleServiceProvider
{
    protected string $moduleName = 'SaasConnector';
    protected string $moduleNameLower = 'saas_connector';

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        $this->loadRoutesFrom(module_path($this->moduleName, 'routes/web.php'));
    }

    /**
     * Boot the service provider.
     */
    public function boot(): void
    {

        $this->bindEvents();
    }

    /**
     * Bind SaaS Connector events
     */
    private function bindEvents(): void
    {

        Filament::serving(function () {
            if (is_ajax()) {
                return;
            }
            if (!user_id()) {
                return;
            }
            $script = '';

            $panel = Filament::getCurrentPanel();
            $active_template = app()->option_manager->get('current_template', 'template');
            $urlPath = url_path();
            $setupWizardUrl = admin_url('setup-wizard');
            $setup_wizard_completed = app()->option_manager->get('setup_wizard_completed', 'template');
            //if temklate is bootrap we wil lreriect the user to the setup wirzard


            if (
                (str_ends_with($urlPath, 'live-edit') or
                    str_ends_with($urlPath, 'admin'))
                &&
                (
                    strtolower($active_template) == 'bootstrap' or !$active_template
                )
                &&
                !$setup_wizard_completed

            ) {


                $script .= '
            <script>
                setTimeout(() => {
                               window.location.href = "' . $setupWizardUrl . '";
                }, 500);
            </script>';


            }


            $script .= '

<script>
    setTimeout(() => {

          if (typeof clarity !== "undefined") {
            window.clarity(
                "identify",
                "' . user_email() . '",
                "' . md5(user_email()) . '",
                "' . url_path() . '"
            );

            window.clarity("consentv2", {
                ad_storage: "granted",
                analytics_storage: "granted"
            });
        }


        if (typeof posthog !== "undefined") {

            posthog.opt_in_capturing()
            posthog.startSessionRecording()

            posthog.identify(
                "' . md5(user_email()) . '",
                {
                    email: "' . user_email() . '"
                }
            );
        }
    }, 500);
</script>

                ';
            FilamentView::registerRenderHook(
                PanelsRenderHook::BODY_END,
                fn() => new HtmlString($script)
            );
        });

        // Frontend scripts handling
        event_bind('mw.init', function () {

            if (is_ajax()) {
                return;
            }

//dd(user_id());
            // Get website info from SaaS server
            $checkWebsite = getSaasWebsiteInfoFromServer();
            $saasUrl = getWebsiteManagerUrl();

            $hasActiveSubscription = false;
            if (isset($checkWebsite['activeSubscription']) && !empty($checkWebsite['activeSubscription'])) {
                $hasActiveSubscription = true;
            }
            if (!defined('MW_WHITE_LABEL_HAS_ACTIVE_SUBSCRIPTION')) {
                define('MW_WHITE_LABEL_HAS_ACTIVE_SUBSCRIPTION', $hasActiveSubscription);
            }

            if (!$hasActiveSubscription) {


                $script = '';
                $script .= '
<script>
    setTimeout(() => {
        const previewNav = document.querySelector("#preview-nav");
        if (previewNav) {
            const link = document.createElement("a");
            link.href = "' . $saasUrl . '/projects/plans";
            link.target = "_blank";
            link.classList.add(
                "inline-flex",    // base layout so invisible still occupies space
                "invisible",      // hide on mobile
                "md:visible",     // show on md+
                "md:inline-flex", // ensure display on md+
                "items-center",
                "px-3", "py-1",
                "rounded",
                "mr-2"
            );




            // Discount badge
            const discount = document.createElement("span");
            discount.innerText = "50% OFF";
            discount.classList.add("bg-yellow-400",  "text-white", "text-xs", "font-bold", "px-2", "py-0.5", "rounded", "mr-1");

            // Action text
            const text = document.createElement("span");
            text.innerText = "Upgrade";
            text.classList.add("text-yellow-400", "font-semibold", "text-sm");

            // Append to link
            link.appendChild(discount);
            link.appendChild(text);

            previewNav.parentNode.insertBefore(link, previewNav);
        }







        // === NEW STICKY FOOTER BAR ===
        const liveEditApp = document.querySelector("#live-edit-app");
        if (liveEditApp) {
            const footerBar = document.createElement("div");
            footerBar.id = "trial-footer-bar";
            footerBar.classList.add(
                "fixed", "bottom-0", "left-0", "right-0",
                "bg-red-600",
                "text-white", "flex", "items-center",
                "justify-between", "px-8", "py-4",
                "shadow-2xl", "z-50"
            );

            // Message
            const msg = document.createElement("span");
            msg.innerText = "Your website is not published. Please upgrade and you will be able to see it online.";
            msg.classList.add("font-bold", "text-lg");

            // Upgrade button
            const upgradeBtn = document.createElement("a");
            upgradeBtn.href = "' . $saasUrl . '/projects/plans";
            upgradeBtn.target = "_blank";
            upgradeBtn.innerText = "Upgrade and Publish";
            upgradeBtn.classList.add(
                "ml-6", "bg-white", "text-red-600",
                "px-6", "py-2", "rounded-full", "font-extrabold",
                "shadow-lg", "hover:bg-gray-100", "transition", "duration-300",
                "animate-pulse"
            );

            // Close button
            const closeBtn = document.createElement("button");
            closeBtn.innerHTML = "&times;";
            closeBtn.classList.add(
                "ml-6", "text-white", "text-3xl", "font-bold", "focus:outline-none", "hover:text-gray-200"
            );
            closeBtn.onclick = () => footerBar.remove();

            // Assemble bar
            footerBar.appendChild(msg);
            footerBar.appendChild(upgradeBtn);
            footerBar.appendChild(closeBtn);

            document.body.appendChild(footerBar);

            }




        // === NEW UPGRADE MODAL AFTER 3 MINUTES ===
        setTimeout(() => {
            var modal = mw.dialog({
                html: `
                    <div style="text-align:center; padding:20px;">
                        <h2 style="margin:0; color:#e3342f; font-size:22px; font-weight:bold;">
                            🚀 Unlock Your Website!
                        </h2>
                        <p style="margin:15px 0; font-size:16px; color:#333;">
                            Your site is <b>not published</b> yet. Upgrade now and share it with the world!
                        </p>
                        <a href="' . $saasUrl . '/projects/plans" target="_blank"
                           style="display:inline-block; margin-top:15px; background:#e3342f; color:#fff;
                                  padding:12px 24px; border-radius:30px; font-size:16px; font-weight:bold;
                                  text-decoration:none; box-shadow:0 4px 12px rgba(0,0,0,0.2);
                                  transition:all 0.3s ease-in-out;">
                           Upgrade & Publish Now
                        </a>
                        <p style="margin-top:12px; font-size:14px; color:#666;">
                            Limited time offer: <span style="color:#e3342f; font-weight:bold;">50% OFF</span>
                        </p>
                    </div>
                `,
                id: "upgrade_modal",
                name: "upgrade_modal",
                overlay: "#00000080",
                width: 420,
                height: 340,
            });
        }, 180000); // 3 minutes


    }, 1500);
</script>
';


                FilamentView::registerRenderHook(
                    PanelsRenderHook::BODY_END,
                    fn() => new HtmlString($script)
                );


                Filament::registerNavigationItems([
                    NavigationItem::make('Upgrade')
                        ->url($saasUrl . '/projects/plans', shouldOpenInNewTab: true)
                        ->group('Account')
                        ->sort(2)
                        ->icon('heroicon-o-megaphone'),
                ]);

            }


            // Handle website subscription status and preview mode
            // if (isset($checkWebsite['success'])) {
            if (isset($checkWebsite['success'])) {

                if (mw()->ui->enable_service_links()) {


                    if (!$hasActiveSubscription) {


                        \MicroweberPackages\LiveEdit\Facades\LiveEditManager::getMenuInstance('top_right_menu')
                            ->addChild('Upgrade', [
                                'attributes' => [
                                    'id' => 'js-live-edit-my-billing-link',
                                    'href' => $saasUrl . '/projects/plans',
                                    'target' => '_blank',

                                    'icon' => '<svg viewBox="0 0 40 32.29">
                                                                                    <path
                                                                                        d="M40 3v26c0 .8-.3 1.5-.9 2.1-.6.6-1.3.9-2.1.9H3c-.8 0-1.5-.3-2.1-.9-.6-.6-.9-1.3-.9-2.1V3C0 2.2.3 1.5.9.9 1.5.3 2.2 0 3 0h34c.8 0 1.5.3 2.1.9.6.6.9 1.3.9 2.1zM3 8.45h34V3H3v5.45zm0 6.45V29h34V14.9H3zM3 29V3v26z"/>
                                                                                </svg>'
                                ]
                            ]);


                    }


                    \MicroweberPackages\LiveEdit\Facades\LiveEditManager::getMenuInstance('top_right_menu')
                        ->addChild('My websites', [
                            'attributes' => [
                                'id' => 'js-live-edit-my-websites-link',
                                'href' => $saasUrl . '/projects',
                                'target' => '_blank',

                                'icon' => '<svg viewBox="0 0 40 32.29">
                                                                <path
                                                                    d="M40 3v26c0 .8-.3 1.5-.9 2.1-.6.6-1.3.9-2.1.9H3c-.8 0-1.5-.3-2.1-.9-.6-.6-.9-1.3-.9-2.1V3C0 2.2.3 1.5.9.9 1.5.3 2.2 0 3 0h34c.8 0 1.5.3 2.1.9.6.6.9 1.3.9 2.1zM3 8.45h34V3H3v5.45zm0 6.45V29h34V14.9H3zM3 29V3v26z"/>
                                                            </svg>'
                            ]
                        ]);


                    \MicroweberPackages\LiveEdit\Facades\LiveEditManager::getMenuInstance('top_right_menu')
                        ->menuItems
                        ->getChild('My websites')
                        ->setExtra('orderNumber', 13);

                }

                /*            // Admin sidebar button for "My Websites"
                            event_bind('mw.admin.sidebar.li.first', function () {
                                $saasUrl = getWebsiteManagerUrl();

                                if ($saasUrl) {
                                    echo '<a href="' . $saasUrl . '/projects"
                                    style="border-radius: 40px;" class="btn btn-outline-primary">
                               <i class="mdi mdi-arrow-left"></i> &nbsp; My Websites
                            </a>';
                                }
                            });
            */


                // Append admin panel scripts
                if (isset($checkWebsite['appendScriptsAdminPanel']) && !empty($checkWebsite['appendScriptsAdminPanel'])) {

                    admin_head($checkWebsite['appendScriptsAdminPanel']);

                }


                event_bind('mw.front', function () use ($checkWebsite) {

                    $hasActiveSubscription = false;
                    if (isset($checkWebsite['activeSubscription']) && !empty($checkWebsite['activeSubscription'])) {
                        $hasActiveSubscription = true;
                    }


                    if (!$hasActiveSubscription) {

                        $canISeeTheWebsite = false;
                        if (app()->user_manager->session_get('hidden_preview')) {
                            $canISeeTheWebsite = true;
                        }

                        // SHOW WEBSITE PASSWORD PROTECTED PREVIEW
                        if (isset($_GET['hidden_preview'])) {
                            if (!in_live_edit() && !user_id()) {
                                echo view('modules.saas_connector::hidden-website-preview', [
                                    'branding' => getBranding(),
                                ]);
                                exit;
                            }
                        }

                        // SHOW UPGRADE PLAN
                        if (!$canISeeTheWebsite) {
                            if (!in_live_edit() && !user_id()) {
                                echo view('modules.saas_connector::upgrade-plan', [
                                    'branding' => getBranding(),
                                ]);
                                exit;
                            }
                        }

                    }
                });

                if (!in_live_edit()) {
                    if (isset($checkWebsite['appendScriptsFrontendLogged']) && !empty($checkWebsite['appendScriptsFrontendLogged'])) {
                        if (user_id()) {
                            meta_tags_footer_add($checkWebsite['appendScriptsFrontendLogged']);
                        }
                    }
                    if (isset($checkWebsite['appendScriptsFrontend']) && !empty($checkWebsite['appendScriptsFrontend'])) {
                        if (!user_id()) {
                            meta_tags_footer_add($checkWebsite['appendScriptsFrontend']);
                        }
                    }
                } else {
                    if (isset($checkWebsite['appendScriptsLiveEdit']) && !empty($checkWebsite['appendScriptsLiveEdit'])) {
                        meta_tags_footer_add($checkWebsite['appendScriptsLiveEdit']);
                    }
                }


            }


        });

        // Ads bar functionality (commented out by default)
        // Uncomment if needed for inactive websites
        /*
        $canIShowAdsBar = false; // Set this based on your logic
        if ($canIShowAdsBar && !in_live_edit()) {
            event_bind('mw.front', function () {
                $css = '
                <style>
                .js-microweber-add-iframe-wrapper {
                    height: 40px;
                    width: 100%;
                    min-height: 40px !important;
                    max-height: 40px !important;
                    position:relative;
                }
                .js-microweber-add-iframe {
                    z-index: 99999;
                    position: fixed;
                    min-height: 0;
                    height: 40px !important;
                    border: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    width: 100%;
                    overflow: hidden;
                }
                </style>
                ';

                if (is_live_edit()) {
                    $url = '/ads-bar?live_edit=1';
                } else {
                    $url = '/ads-bar';
                }

                mw()->template->foot($css . '<div class="js-microweber-add-iframe-wrapper">
                         <iframe class="js-microweber-add-iframe" scrolling="no" frameborder="0" src="' . $url . '"></iframe>
                    </div>');
            });
        }
        */
    }


}
