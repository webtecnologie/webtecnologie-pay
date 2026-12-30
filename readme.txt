=== WebTecnologie PAY ===
Contributors: webtecnologie
Tags: woocommerce, wallet, base, web3
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.6.9
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Read-only WTE wallet balances and finalized transfer history for WooCommerce on Base Mainnet.

== Description ==

WebTecnologie PAY Community Edition adds a read-only wallet portal to WooCommerce My Account. Customers can connect a compatible wallet, see its public WTE balance on Base Mainnet (chain ID 8453), and review finalized transfers. The [webtecnologie_pay_community_wallet] shortcode shows a balance view on a page. The plugin does not process payments, request signatures, transfer tokens, or provide Demo or Live payment modes.

This edition has no simulated DEMO payments or LIVE checkout. It displays real public blockchain data only. The WTE project is pre-commercial. Wallet discovery and on-chain reads are available without a subscription or a Reown account. WalletConnect is optional.

[Source code and optional adapter build tools](https://github.com/webtecnologie/webtecnologie-pay) · [Support and issue tracker](https://github.com/webtecnologie/webtecnologie-pay/issues)

== Installation ==

1. Install and activate a WooCommerce version compatible with your WordPress installation.
2. Upload the archive through Plugins > Add New > Upload Plugin and activate WebTecnologie PAY.
3. Use HTTPS and open WooCommerce My Account > WebTecnologie PAY Community. Select Connect wallet and choose a provider after reviewing the data notice. For a public balance view, add the shortcode [webtecnologie_pay_community_wallet] to a page.
4. To use WalletConnect, build and install the optional same-origin adapter as described in docs/INSTALLATION.md and configure your own Reown Project ID in Settings > WebTecnologie PAY Community. The directory package contains the adapter source, not the WalletConnect SDK or its compiled bundle.

= Migrating from an earlier Community package =

This package installs as webtecnologie-pay/webtecnologie-pay.php. The GitHub Community Edition 0.6.7 used webtecnologie-pay-community/webtecnologie-pay.php. The earlier Community 0.6.8 package used webtecnologie-pay-community/webtecnologie-pay-community.php.

Back up the site, deactivate the older Community plugin, then upload and activate this ZIP. WordPress installs it as a different plugin entry. The existing Community settings and My Account endpoint are used by the new installation. Verify the new entry before removing the old, inactive copy.

If the webtecnologie-pay folder already contains a different edition, do not overwrite it with this package. The two editions cannot use the same path on one site.

== Frequently Asked Questions ==

= Can customers pay or transfer WTE with this edition? =

This edition provides balance and history views only. It has no checkout gateway, payment, token transfer, issuance, or refund feature.

= Is WalletConnect required? =

Browser wallet discovery works without WalletConnect. The optional connector requires a Reown Project ID and a locally built adapter served from the same origin. Follow docs/INSTALLATION.md to install it or leave the connector disabled.

= Why might the history be unavailable? =

The portal requires agreement between independent RPC providers on finalized data. A disagreement, rate limit, timeout, or blocked HTTP request can make the history temporarily unavailable. The wallet-provider balance view and BaseScan links are available separately.

= How do I stop restoring a wallet connection? =

Choose Disconnect in the portal. This clears the portal's saved selection and disconnects the optional WalletConnect session when used.

== External services ==

= Wallet provider =

When you select a browser wallet, the plugin requests the public account and network from that wallet. When Base Mainnet is selected, it asks the wallet provider to read the WTE balance using the public address and token address. If you ask the wallet to add Base, it receives the Base Mainnet RPC and explorer URLs. The wallet and the RPC configured in it have their own terms and privacy policies. The portal stores the provider selection locally in the browser so that it can restore a previously authorized connection.

= Base, PublicNode and Tenderly =

In My Account > History, after you connect a wallet or resume a connection you previously approved, the site server requests finalized blocks, the WTE contract code and issuance counter, and transfer logs. Log requests include the public wallet address, token address and block range. The independent fallback provider is used when required to corroborate transfer logs. The endpoint receives the site's network address and JSON-RPC request. WordPress login cookies, order records, and private wallet credentials are not included in the RPC requests.

* [Base public RPC](https://mainnet.base.org) · [Terms](https://docs.base.org/terms-of-service) · [Privacy](https://docs.base.org/privacy-policy)
* [PublicNode Base RPC](https://base-rpc.publicnode.com) · [Terms](https://www.publicnode.com/terms) · [Privacy](https://www.publicnode.com/privacy)
* [Tenderly Base RPC](https://base.gateway.tenderly.co) · [Terms](https://tenderly.co/terms) · [Privacy](https://tenderly.co/privacy)

= WalletConnect by Reown =

Before enabling the optional adapter, review both documents linked below. If the provider’s legal pages are unavailable, leave WalletConnect disabled. Browser wallet discovery works without this service.

The separately installed adapter contacts WalletConnect services when you select a WalletConnect option or restore a previously authorized session. Pairing uses the site's origin and application name, the configured public Project ID, network and session information. The selected wallet shares public accounts and network information with the site. The adapter uses the Base public RPC for read-only balance queries. See [Reown documentation](https://docs.reown.com/), [Reown Terms of Service](https://reown.com/terms-of-service), [Reown Privacy Policy](https://reown.com/privacy-policy) and [WalletConnect SDK license](https://docs.walletconnect.com/license-update). This option is disabled on a clean install and uses no payment methods.

= BaseScan and mobile wallet links =

When you open a BaseScan link, its URL can contain the public WTE contract, wallet address, or transaction hash. See [BaseScan](https://basescan.org), [Terms](https://basescan.org/terms) and [Privacy](https://basescan.org/privacyPolicy). Opening a mobile wallet link can pass the portal URL or a WalletConnect pairing URI to the selected wallet. See [MetaMask terms](https://metamask.com/terms-of-use) and [privacy](https://metamask.com/privacy-notice), or [Trust Wallet terms](https://trustwallet.com/terms-and-conditions) and [privacy](https://trustwallet.com/privacy-notice).

== Changelog ==

= 0.6.9 =
* Update the optional WalletConnect build dependency es-toolkit to 1.53.1.
* Protect PHP entry points and migrate the Reown setting and history rate limit to unique keys.
* Clarify read-only features and optional provider availability.
* Align PHP class filenames and the plugin folder with WordPress conventions.

= 0.6.8 =

* Use the WordPress HTTP API for Base Mainnet RPC reads.
* Escape portal output at rendering time with the existing portal layout.
* Align the plugin entry file with the directory slug.
* Document external services and disclose data use before wallet selection.

= 0.6.7-community =

* Initial Community Edition with read-only WTE wallet and finalized history.
