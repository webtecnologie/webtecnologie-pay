# WebTecnologie PAY Community Edition

[Italiano](#italiano) · [English](#english) · [Installazione / Installation](INSTALLATION.md)

## Italiano

WebTecnologie PAY Community Edition è il portale gratuito per consultare WTE su Base Mainnet da WordPress e WooCommerce. Gli utenti possono collegare un wallet browser EIP-1193/EIP-6963, leggere il saldo WTE e consultare i movimenti finalizzati nella sezione WooCommerce **Il mio account → WebTecnologie PAY Community**. L'interfaccia si adatta a desktop e mobile e conserva la preferenza del wallet nella sessione autorizzata del browser.

- **Rete** Base Mainnet, Chain ID 8453
- **Token** WebTecnologie PAY (WTE), [contratto ufficiale](https://basescan.org/token/0xFF08527F44D1A5aE349191896E9B8BC3E594dD3b)
- **Requisiti** WordPress 6.5+, WooCommerce, PHP 8.2+ e cURL con verifica TLS per lo storico. Il checkout WooCommerce continua a usare i propri metodi di pagamento.
- **Installazione** Carica lo ZIP della release da **Plugin → Aggiungi plugin → Carica plugin** e attivalo. Il portale cliente è disponibile in **Il mio account**. Lo shortcode **[webtecnologie_pay_community_wallet]** aggiunge un riquadro di saldo pubblico.
- **WalletConnect** Configura un tuo Project ID Reown in **Impostazioni → WebTecnologie PAY Community** dopo aver installato l'adattatore locale facoltativo. La procedura è nella [guida all'installazione](INSTALLATION.md).

La Community Edition è in sola lettura. Non contiene gateway di pagamento WTE, mint, burn, rimborsi finanziari, relayer o comandi amministrativi on-chain. Il collegamento wallet non consente di accedere all'account WordPress. Lo storico nell'account richiede una sessione WordPress valida.

## English

WebTecnologie PAY Community Edition is a free WTE viewer for WordPress and WooCommerce on Base Mainnet. Customers connect an EIP-1193/EIP-6963 browser wallet, read their WTE balance and inspect finalized transfers in **WooCommerce → My account → WebTecnologie PAY Community**. The interface adapts to desktop and mobile and remembers the selected wallet within the authorized browser session.

- **Network** Base Mainnet, Chain ID 8453
- **Token** WebTecnologie PAY (WTE), [official contract](https://basescan.org/token/0xFF08527F44D1A5aE349191896E9B8BC3E594dD3b)
- **Requirements** WordPress 6.5+, WooCommerce, PHP 8.2+ and cURL with TLS verification for history. WooCommerce checkout continues to use its existing payment methods.
- **Install** Upload the release ZIP under **Plugins → Add New Plugin → Upload Plugin** and activate it. The customer portal is in **My account**. The **[webtecnologie_pay_community_wallet]** shortcode adds a public balance view.
- **WalletConnect** Add your own Reown Project ID under **Settings → WebTecnologie PAY Community** after installing the optional local adapter. Follow the [installation guide](INSTALLATION.md).

The Community Edition is read-only. It contains no WTE payment gateway, minting, burning, financial refunds, relayer or on-chain administration. A wallet connection does not authorize WordPress account access. The account history requires a valid WordPress session.

## Services and licensing

The wallet reads data through its provider. The history endpoint sends a public wallet address and a bounded block range to Base, PublicNode and, when needed, Tenderly. A BaseScan link opens the explorer. The optional WalletConnect adapter uses the Reown relay and its terms. The default installation contains neither a Reown Project ID nor a bundled Reown SDK. [Base RPC](https://docs.base.org/base-chain/api-reference/ethereum-json-rpc-api/eth_getLogs) · [Reown Universal Provider](https://docs.reown.com/advanced/providers/universal)

The project proposes **GPL-2.0-or-later** for its own code, subject to owner approval before publication. The separately obtained Reown SDK follows the [WalletConnect Community License](https://docs.walletconnect.com/license-update). Its local build output belongs outside this repository. [Proposed license text](LICENSE)
