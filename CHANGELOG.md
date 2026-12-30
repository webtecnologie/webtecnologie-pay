# Changelog

## 0.6.9

- Aggiornata la dipendenza indiretta es-toolkit a 1.53.1 per la compilazione facoltativa di WalletConnect.

- Allineati cartella, file principale e dominio di traduzione allo slug webtecnologie-pay.
- Protetti i punti di ingresso PHP e aggiornato il caricamento delle classi secondo le convenzioni WordPress.
- Migrata la configurazione Reown e aggiornato il prefisso del limite di richieste dello storico.
- Chiariti i servizi esterni e i requisiti dell’adattatore WalletConnect facoltativo.

## 0.6.8

- Trasporto RPC tramite API HTTP WordPress con limiti, timeout e verifica TLS.
- Escaping del portale durante il rendering e nome del file principale allineato allo slug.
- Documentazione dei servizi esterni e informativa alla selezione del wallet.

## 0.6.7-community

- Prima Community Edition costruita dalle funzioni di consultazione della 0.6.7.
- Portale WooCommerce My Account, saldo WTE su Base Mainnet, storico finalizzato, interfaccia responsive e persistenza della scelta del wallet.
- Adattatore WalletConnect facoltativo con build locale e Project ID dell'installazione.
- Runtime in sola lettura senza gateway di pagamento, controller finanziari, relayer, acquisti, rimborsi e operazioni on-chain amministrative.
- Updated the optional adapter build tooling to esbuild 0.28.2. The WordPress and wallet runtime files are unchanged.
