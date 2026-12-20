# End-to-end tests

They open each Aegis block, and the core blocks Aegis Dash adds controls to, in
the block editor. Every inspector panel, colour picker and menu is opened, and
the test fails on a console warning or error.

Run them against a **test** site with the Aegis theme and Aegis Dash active.
Blocks from Aegis Pro are tested when it is active and licensed, and skipped when
they are not registered.

```sh
WP_BASE_URL=http://127.0.0.1:8888 WP_USERNAME=... WP_PASSWORD=... npm run test:e2e
```

The first run needs the browser: `npx playwright install chromium`.
