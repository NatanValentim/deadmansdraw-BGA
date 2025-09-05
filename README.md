# Dead Man's Draw — Board Game Arena module

This repository contains the Board Game Arena (BGA) implementation of the push-your-luck card game "Dead Man's Draw".

This README gives a quick orientation to the codebase, how to work on the module, and where to find the main pieces.

## Project overview

- Game name: Dead Man's Draw
- Platform: Board Game Arena (BGA) module
- Purpose: game implementation (server logic in PHP, client UI in JavaScript/HTML/CSS)

## Repository layout

Top-level files

- `dbmodel.sql` — database schema used by BGA for game state
- `deadmansdraw.action.php` — server action handlers
- `deadmansdraw.game.php` — game state machine / main game class
- `deadmansdraw.view.php` — server-side view rendering for the table page
- `deadmansdraw.css` — stylesheet for the game UI
- `deadmansdraw.js` — legacy client script (kept for compatibility)
- `deadmansdraw_deadmansdraw.tpl` — HTML template for the game table
- `gameinfos.inc.php`, `gameoptions.inc.php`, `gameoptions.json`, `gamepreferences.json` — BGA metadata and options
- `material.inc.php`, `states.inc.php`, `stats.json`, `stats.inc.php` — game material and stats
- `version.php` — module version
- `LICENCE_BGA` — license file

Directories

- `img/` — images and table assets (cards, playmat, background)
- `javascript/` — modular client-side scripts used by the game UI
- `misc/`, `modules/` — helper code and server-side module extensions (`modules/php/` contains helper classes)

## Quick development notes

1. Editing client code

- Primary client scripts live in `javascript/` (for example `deadmansdraw_client.js`, `deadmansdraw_renderer.js`, etc.).
- If you change JS/CSS/images, reload the BGA table page and clear the browser cache (or use a private window) to see updates.

2. Editing server code

- Server logic is implemented in PHP files at the repo root and helper classes under `modules/php/`.
- BGA runs the game within its platform environment — to test server-side changes you normally run them on a BGA development instance (BGA Studio) or on the live platform following BGA's deployment process.

3. Database and schema

- `dbmodel.sql` defines the tables that BGA will create for the game. When iterating on DB changes, update this file and apply the changes in your BGA dev environment.

## Running and testing locally (notes)

This is a BGA module and assumes you use the Board Game Arena development environment (BGA Studio) to run and test the game locally.

Example steps (depends on your BGA dev setup):

```bash
# copy this repo into your BGA server's modules folder (example path depends on your env)
# restart or reload your BGA dev server so it picks up the new module
# open a browser, navigate to your BGA dev instance, create a table for Dead Man's Draw and join multiple browser windows to test
```

If you don't have a BGA dev environment, the simplest path is to run and test frontend changes by opening `deadmansdraw_deadmansdraw.tpl` served inside BGA or by mocking the minimal HTML structure locally for UI work.

## Useful files to inspect

- Client entry / behaviour: `javascript/deadmansdraw_client.js`, `deadmansdraw.js`
- Rendering and animation: `javascript/deadmansdraw_renderer.js`, `deadmansdraw_playerStacks.js`
- Server game logic: `deadmansdraw.game.php`
- Server actions: `deadmansdraw.action.php`
- Template: `deadmansdraw_deadmansdraw.tpl`

## Contributing

- Keep changes small and focused. If you change the database schema, update `dbmodel.sql` and document the migration.
- Follow BGA module conventions for naming, i18n, and game option definitions.

## License

See `LICENCE_BGA` for licensing terms used for BGA modules.

## Files created/edited in this change

- `README.md` — this file: project overview and developer notes

## Next steps / suggestions

- Add a short developer HOWTO describing how to run a BGA Studio instance for new contributors.
- Add small unit or integration tests for PHP game logic if you have a dev harness.

---

Requirements coverage:

- Create a README.md file for the project: Done
