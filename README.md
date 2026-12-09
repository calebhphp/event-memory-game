# Event Memory Game

A touch-screen memory game for event booths: visitors sign up, match pairs of cards against a clock and an error limit, and the sponsor gets the opted-in sign-ups and the numbers afterwards.

I built the first versions of this for pharma sponsor booths at large medical congresses in São Paulo, as part of the event work I have done since 2018, including the on-site install and a reinstall on the second day. This repository is a new implementation of that idea with fictional events and content, plus an AI card generator that cannot put anything on screen without a person approving it.

| | |
|---|---|
| ![Start screen, Aurora](docs/screenshots/attract-aurora.png) Start screen, dermatology symposium theme. The background follows the finger | ![Start screen, Pixel Play](docs/screenshots/attract-pixel.png) Same screen, indie games fair theme |
| ![Sign-up](docs/screenshots/registration.png) Sign-up with separate consents | ![Board mid-game, Aurora](docs/screenshots/board-aurora.png) Board mid-game, with a streak of three pairs |
| ![Board mid-game, Pixel Play](docs/screenshots/board-pixel.png) Same board state, second theme | ![Win screen, Aurora](docs/screenshots/win-aurora.png) Win screen with score, confetti and a bonus question |
| ![Win screen, Pixel Play](docs/screenshots/win-pixel.png) Win screen, second theme | ![Leaderboard](docs/screenshots/leaderboard.png) Daily leaderboard, names masked |
| ![Admin stats](docs/screenshots/admin-stats.png) Live numbers for the booth staff | ![AI card generator](docs/screenshots/ai-card-generator.png) Card generator and review queue (demo mode, no AI) |

All names, events and data in the screenshots are fictional. The two sample events are "Simpósio Aurora de Dermatologia 2027" (booth of the fictional "Laboratório Lúmen", with general skin-care reminders) and "Pixel Play Festival 2027" (an indie games fair, with original pixel art). The animated screens were captured with `?still=1`, which freezes one frame.

## Features

**Kiosk**

- Start screen that the kiosk always returns to. Its background is drawn on a canvas and reacts to touch: soft light that follows the finger in one theme, a grid of pixels that lights up in the other. With nobody touching, it keeps moving on its own. After a configurable time without a touch, the visitor is asked once and then the session resets and the unfinished game is recorded as abandoned.
- Sign-up with name and e-mail. The privacy consent is required; the consent to be contacted is a separate, optional checkbox.
- 3x4 or 4x4 board with a 3D card flip. A card starts to turn the moment it is touched, while the server answers. A tap made during a request or while a failed pair is still on show is kept and played next, so no tap is lost or delayed.
- Feedback on every outcome: a found pair swells and throws a few particles, a failed attempt shakes and gets a labelled cross, pairs found in a row show a streak counter (display only, the score ignores it), and the last pair makes the whole board hop.
- Error limit and countdown. The server owns the deck and the clock: the browser learns what a card is only when it is flipped.
- Matched pairs stay open and their one-line message stays on a panel beside the board, so the sponsor's message is read more than once.
- Win and lose screens with the score counting up, the position of the day and one bonus question. A win gets confetti.
- Daily leaderboard that shows the first name and one initial ("Mariana L."). E-mails never reach a kiosk screen.
- Touch targets of at least 64 px, visible focus, labels on every card for screen readers, and no state shown by color alone (matched pairs and failed attempts carry an icon and a word).
- Two themes selected in the admin. A theme is a block of CSS variables plus an entry in `config/themes.php`.
- With `prefers-reduced-motion` nothing moves: cards swap faces at once, the background is a single still frame, and there are no particles.
- Two easter eggs. Hints: the start screen knows a classic cheat code (arrow keys then B and A, or swipes then two taps), and the event name does not like being tapped many times in a row.
- Every interface text lives in `lang/pt-BR.php`. The interface is in Brazilian Portuguese.
- System fonts and no external requests, because booth kiosks are often offline.

**Admin (PIN)**

- Edit pairs: title, short text and an SVG or PNG image. New pairs start as drafts.
- Settings: event theme, board size, error limit, time limit and inactivity timeout.
- Live numbers: plays, completion rate, average time of completed games, the pair that causes the most errors, plays per hour.
- CSV export with only the people who agreed to be contacted.

## How the AI card generator works

The organizer pastes material that has already been approved for the event (a leaflet, a programme, a product sheet) and asks for a number of pairs.

1. The text goes to Claude with a JSON schema. For each card the model must return a title, a one-line fact and the exact sentence from the material that supports the fact. It also returns three quiz questions, each with its own quote.
2. The server checks every quote against the pasted text. If the quote is not found word for word (whitespace aside), that card or question is dropped. A paraphrase is dropped too. This runs in `CardGenerator::verify()` and does not depend on the model behaving.
3. Everything that survives is saved with the status `rascunho` (draft) and listed in a review queue next to its quote.
4. A person presses "Aprovar" on each item, or edits it, or discards it. The query that deals a game reads only approved cards, so a draft cannot appear on the kiosk.

If the model refuses the request, or the API returns an error, the admin shows the reason and stores nothing.

**What the AI sees.** For the card generator: the pasted text and the number of pairs. For the post-event report ("Relatório pós-evento"): the event name and the aggregate numbers from the stats page (counts, rates, averages, per-pair error rates). The report page prints the exact JSON before sending it. Names, e-mails and individual games are never sent, so no personal data leaves the kiosk for these features (LGPD).

**Demo mode.** Without the SDK or without `ANTHROPIC_API_KEY`, the app uses `DemoClient`. It calls no model: it cuts the pasted text into sentences with fixed rules, so the review flow can be tried offline. Everything it produces is labelled "modo demonstração (sem IA)" in the form, on each draft and on the report. The screenshot above was taken in this mode.

## Run

Requires PHP 8.2+ with `pdo_sqlite`, `mbstring` and `fileinfo`.

```bash
php -S localhost:8203 -t public
```

Open `http://localhost:8203`. The SQLite database is created in `storage/` on the first request, with the sample cards for both events. The admin is at `/admin/` (default PIN `1234`, change it with `GAME_ADMIN_PIN`).

To use Claude instead of the demo client:

```bash
composer install
export ANTHROPIC_API_KEY=...
php -S localhost:8203 -t public
```

To fill the database with fictional visitors and games:

```bash
php bin/demo-data.php
```

## Config

Environment variables:

| Variable | Default | Purpose |
|---|---|---|
| `GAME_ADMIN_PIN` | `1234` | PIN for `/admin/`. Five wrong attempts lock the login for 60 seconds. |
| `GAME_THEME` | `aurora` | Theme used until one is saved in the admin (`aurora` or `pixel`). |
| `GAME_DB` | `storage/game.sqlite` | Database file. |
| `GAME_UPLOADS` | `storage/uploads` | Where uploaded card images are stored. |
| `GAME_TZ` | `America/Sao_Paulo` | Time zone for the daily leaderboard. |
| `GAME_AI_MODEL` | `claude-opus-5-5` | Model used by `ClaudeClient`. |
| `ANTHROPIC_API_KEY` | none | Enables `ClaudeClient` when the SDK is installed. |
| `GAME_DEMO` | off | `1` enables `?theme=`, `?demo=mid` / `?demo=win` and `?still=1` (no animation, one final frame) and skips the admin PIN. For screenshots only. Never set it at an event. |

Board size, error limit, time limit and inactivity timeout are set in the admin. To add an event, add an entry to `config/themes.php` and a `[data-theme="..."]` block of variables in `public/style.css`.

## Tests

```bash
php tests/run.php
```

A dependency-free runner. It covers: shuffles keep complete pairs, flips and the error limit, the streak counter, scoring, name masking, the leaderboard and stats carrying no personal data, invented and paraphrased quotes being dropped, drafts never being dealt into a game, `DemoClient` output, and upload validation.

## Security notes

- Every query is a prepared statement.
- CSRF token on every form and on the game API.
- All output is escaped. The pages run under `Content-Security-Policy: default-src 'self'` with no inline script or style.
- Uploads: 512 KB limit, type checked from the file bytes, PNG dimensions checked, SVG rejected if it has scripts, event handlers, entities or outside references. Files get random names, live outside `public/` and are served by `media.php` with a sandboxed policy.
- The admin PIN is compared in constant time and the attempt counter is stored in the database, so clearing cookies does not reset it.
- CSV cells that start with `=`, `+`, `-` or `@` are prefixed so a spreadsheet does not run them as formulas.

## Stack

Plain PHP 8.2+, SQLite through PDO, no framework. Vanilla JavaScript and CSS with no build step. The only Composer dependency is the official Anthropic PHP SDK (`anthropic-ai/sdk`), and the app runs without it.

```
config/themes.php      events and their texts
database/              schema, sample cards, sample material
lang/pt-BR.php         interface strings
public/                kiosk pages, game API, admin
public/app.js          board, clock, canvas background, particles, easter eggs
src/Game.php           rules: deal, flip, score, name masking
src/Repo.php           queries, leaderboard, aggregates
src/Ai/                AiClient, ClaudeClient, DemoClient, CardGenerator
tests/run.php          tests
```

## License

MIT. The sample card art is original and included under the same license.
