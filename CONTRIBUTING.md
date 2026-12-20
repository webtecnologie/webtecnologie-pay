# Contributing

Use a separate WordPress and WooCommerce installation with synthetic accounts. Keep the public branch focused on the read-only portal. Fixtures must use public or synthetic addresses. Do not commit credentials, private RPC URLs, production data, local build output or WalletConnect pairing URIs.

Run PHP lint, JavaScript syntax checks, the read-only guards and browser tests before submitting changes. Use `python3 tools/make-zip.py ../artifacts` to build the plugin archive. For the optional Reown build, follow the separate license and build process in INSTALLATION.md. Include source changes with regenerated assets and describe any new external endpoint or permission.
The repository Gitleaks configuration applies the default rules and identifies the published WTE token address and runtime fingerprint in the fixed profile.
