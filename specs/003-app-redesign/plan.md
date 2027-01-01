# Plan: one calm style across the whole app, fully responsive, fewer bugs, less load

Status: Phases 0 to 7 done. Branch: `feature/redesign-landing-auth`.

## Goal

The signed-in app should look and behave like the new landing and sign-in
pages: neutral surfaces, one muted teal, Readex Pro, compact controls, gentle
motion. It should work from 320px up, in English and Arabic, light and dark,
take fewer steps for everyday tasks, and load less.

## What the audit found

Checked at 320, 375 and 768px with 4 accounts and 40 sample transactions.

### Money and privacy (reproduced)

| # | Problem |
|---|---------|
| A1 | A transfer with no destination is accepted and the money disappears from the source account. With the field left out entirely, the server crashes (500). |
| A2 | Search returns the balance of a hidden, locked account. |
| A3 | Transactions of a locked account are listed on the Transactions page without the passcode. |
| A4 | `two_factor_secret` and `two_factor_recovery_codes` (encrypted) are sent to the browser with the signed-in user on every page. |

### Wrong figures and text (seen on screen)

| # | Problem |
|---|---------|
| B1 | Report "Total Balance" adds USD, JOD and EUR into one number. |
| B2 | Transactions "Total Income / Expenses" mix currencies the same way. |
| B3 | Activity shows `$90.2500`: four decimals, and `$` whatever the currency. |
| B4 | Dinar amounts show 2 decimals instead of 3. |
| B5 | Account report shows `$-601.00`. |
| B6 | Arabic dashboard has an untranslated "in". |

### Phone layout (seen on screen)

| # | Problem |
|---|---------|
| C1 | Dashboard content is cut off at the side on 375px and 320px. |
| C2 | Report list: account names shrink to "Di…", "S…" or vanish. |
| C3 | Header breadcrumbs wrap onto two or three lines. |
| C4 | Long account names wrap to four centered lines in the transaction list. |
| C5 | Many tap targets are under 32px (15 on the Accounts page). |
| C6 | The account report table is wider than the screen. |
| C7 | The transactions list silently opens filtered to the last 7 days. |

### Code health

| # | Problem |
|---|---------|
| D1 | 11 TypeScript errors and 34 lint errors. |
| D2 | Over 200 lines of right-to-left overrides in `app.css` flip `flex-row`, `ml-auto`, `left-*` and others by class name. They fight the browser's own mirroring. |
| D3 | The global focus outline is `hsl(var(--ring))` around a value that is already a colour, so it is invalid and keyboard focus is often invisible. (From reading the CSS.) |
| D4 | `/navigation-test` is a public test page. |
| D5 | Update and delete of transactions skip the passcode that accounts require. (From reading the code.) |

### Load

| # | Problem |
|---|---------|
| E1 | The Transactions page loads every matching row to add up three totals. |
| E2 | Four web font families are loaded on every page. |
| E3 | A random quote is built on every request and no page uses it. |
| E4 | Built assets: about 350 KB main script, 200 KB app layout, 145 KB CSS (before compression). Both languages ship to everyone. |
| E5 | One limit of 60 requests a minute covers pages, saving and type-ahead search together. |

### Found during Phase 0, not fixed

| # | Problem | Suggested |
|---|---------|-----------|
| F1 | Dashboard and report totals still include locked and hidden accounts, so a hidden figure can be worked out by subtraction. | Done in Phase 3: those accounts are left out while closed, and the screen says how many are not included. |
| F3 | With a passcode set, a hidden balance can still be revealed on the account screens with the eye button, no passcode asked. | Decide whether revealing should need the passcode. |
| F4 | Once entered, the passcode stays accepted until sign-out. | Expire it after some minutes. |
| F5 | Audit-log rows written before this change still hold the old password, passcode and two-factor values. | A one-off cleanup, with your approval. |

## Design rules for every screen

- **Colour:** the tokens in `resources/css/public.css`, moved to `:root`. No gradients. Teal for actions and money in, red for money out.
- **Type:** Readex Pro. Phone sizes: page title 20px, body 14-15px, fields 16px (stops iOS zooming).
- **Controls:** 44px touch height, 8px corners; cards 16px corners with a soft shadow.
- **Lists, not tables, on phones.** One line of name, one line of detail, amount at the end.
- **Motion:** `resources/css/motion.css` (done). 150-300ms, off when the system asks for less motion.
- **Direction:** logical classes only (`ms-`, `me-`, `ps-`, `pe-`, `start-`, `end-`).

## Phases

Each phase ends green (tests, lint, types, build) and is committed on its own.
Size: S small, M medium, L large.

### Phase 0: money and privacy first (M). Done

Covers A1-A4, D4 and D5, plus three problems found on the way: deleting an
account that had only received transfers orphaned them, the audit log
stored password, passcode and two-factor values, and every rate limit shared
one counter, so a few page loads could block a correct passcode.

- Require a destination for transfers, and the rate and amount across currencies (form request with `required_if`); clear the converted amount for same-currency transfers; save inside a database transaction.
- One `visibleTo(user)` rule for locked and hidden accounts, used by dashboard, transactions, search, activity and reports.
- Hide the two-factor columns on the `User` model and share only the fields pages use.
- Ask for the passcode when changing or deleting a transaction of a locked account.
- Remove `/navigation-test`.
- A test for each item.

### Phase 1: foundation (L). Done

Also fixed here: B3-B6, F2, C1 (dashboard cut off on phones), two cross-currency
amounts shown with the wrong currency, and the invisible focus outline. Unused
header layout removed. Type check and lint are at zero.

- Move the colour, type, radius and shadow tokens to `:root`; delete the old purple/blue tokens and `gradient-*` classes.
- Restyle the shared components (`components/ui/*`: button, input, select, card, dialog, sheet, badge, dropdown, switch, checkbox, skeleton). Pages inherit most of the new look from here.
- One money formatter (currency decimals, sign, Latin digits) used everywhere; fixes B3-B5.
- Replace the right-to-left overrides with logical classes, then delete them.
- Fix the focus outline. Keep one font family (two if Arabic needs a fallback).
- Fix the 11 type errors and 34 lint errors so later phases start clean.

### Phase 2: app frame (M). Done

Changed from the plan: the bar has **Transactions** where Activity was planned,
because it is used far more; Activity is in More. Also fixed: no navigation at
exactly 768px, browser tab titles, English messages in the Arabic app.

- Phones: bottom bar with Home, Accounts, a central **Add**, Transactions, and More. Sidebar stays from tablet up.
- One-line header: back button and title instead of breadcrumbs; search becomes an icon.
- Respect the safe areas of notched phones.
- Toasts and confirm dialogs in the new style.

### Phase 3: screens (L). Done

Also fixed along the way: ordinary browsing used up the tries at confirming a
password (error 429); Cash and Other accounts were refused; date pickers saved
the day before for people west of London; three-decimal dinar amounts could not
be entered.

Fixed after review: date filters and reports use the reader's own days (the
browser reports its time zone in a `timezone` cookie); a link to one transaction
opens the page that holds it; activity search matches the words on screen, in
English and Arabic.

In this order, one commit each:

0. Found in Phase 2: the "active" dot on an account stays grey in Arabic; English names in lists are cut at the wrong end in Arabic; the Reports list is 34px too wide at 320px.
1. **Dashboard:** one balance card per currency (scrolls sideways if many), recent activity, accounts. Remove the four coloured shortcut tiles.
2. **Accounts and account detail:** compact rows; detail header with balance and three actions.
3. **Transactions:** rows grouped by day; filters in a bottom sheet with chips showing what is active; totals per currency (B2); no hidden default date filter (C7).
4. **Reports:** totals per currency (B1); rows that keep names readable; report table becomes a list on phones; print layout kept.
5. **Activity:** grouped by day, amounts in the right currency.
6. **Settings (5 pages):** single column, same fields as sign-in; passcode entry as separate digit boxes.
7. **Forms (account, transaction, details):** bottom sheet on phones, dialog on larger screens.
8. **Admin panel:** teal primary colour and Readex Pro only; Filament keeps its layout.

### Phase 4: fewer steps (M). Done

- Add a transaction from anywhere with the central button. Amount first with the number keyboard; last used account preselected; date defaults to now; description optional.
- Cross-currency transfer: type the rate or the received amount and the other is worked out.
- "Save and add another": keeps the type, account and a chosen date; Enter still saves and closes.
- Delete with an **Undo** message instead of a confirmation window, for transactions. Accounts keep the confirmation. The message stays 10 seconds; the server accepts an undo for 10 minutes, under the same number, and the activity history says "Restored".
- Buttons show progress and can't be pressed twice; errors appear beside the field.
- Skeletons while a page loads, only when it takes longer than a quarter of a second; filters update only the list.

### Phase 5: less load (M). Done

- The database adds up totals and balances (E1). An account page reads only the ten entries it shows.
- The quote is gone (E3). Rows carry an account's name and currency, never its balance; currencies come without rates or admin notes.
- Only the current language is loaded, and the landing and sign-in texts only on those pages (E4). Windows, calendars, search and the user menu are downloaded the first time they open.
- Limits per minute, counted apart (E5): 120 searches, 180 page views, 60 saves. Search waits for a 0.3 second pause, drops outdated answers, and says so when it fails or the limit is reached.
- Two indexes added: transfers into an account by date, and a person's history by date.
- `PageWeightTest` keeps the number of questions to the database at 15 or fewer, however many entries there are.

| Measure | Before | After | Target |
|---|---|---|---|
| Compressed script, signed-in pages, with the larger (Arabic) texts | 199 to 254 KB | 143 to 151 KB; passcode settings 157 KB | 150 KB |
| Compressed script, public and sign-in pages | 121 to 144 KB | 112 to 137 KB | 150 KB |
| CSS before compression | 132 KB | 92 to 94 KB | 100 KB |
| Most questions to the database on one page | 26 | 9 | 15 |
| Records read for one account page (6,000 entries in all) | 522 | 32 | |

What is left is mostly the framework itself: Vue, Inertia and the translation library make up about 97 KB.

### Phase 6: verification (M). Done

Every page and window was measured at 320, 360, 375, 390, 430, 768, 1024 and 1280px, and at three sizes for a phone held sideways, for sideways scrolling, cut text, small touch targets, faint text and controls without a name. The signed-in pages were measured in English light and Arabic dark, and the sign-in pages in all four combinations. The signed-in pages and windows were measured again in Safari on an iPhone simulator, at phone sizes.

Found and fixed:

- The hint on the reset-password page showed its code name instead of the text.
- On a phone held sideways, Report and Activity were cut off from the side menu and could not be reached. The menu now scrolls as one.
- After an update, a page still open could not open its windows and blamed the connection. It now says the app was updated and offers to reload.
- Buttons, menu items, days in the calendar and small links are at least 40px on touch screens. Fields keep 16px there, so an iPhone does not zoom in.
- Error pages were the framework's own, in English only. They now follow the app's look, language and theme.
- Keyboard: a "Skip to content" link, calendars open on the chosen day, filters start at the first field, and calendar and menu buttons have translated names.
- Reduced motion, checked in Safari: windows appear at once; only the loading circle turns.

`EveryPageOpensTest` opens every page in both languages, fails when a new page is missing from its list, and checks that every text used exists in both languages.

Not checked: a phone in the hand, Android Chrome, Firefox, printing, and MySQL.

### Phase 7: a new look, and inactive accounts (L). Built in green

Keyboard-only use, reduced motion and the printed report were checked in Chromium and their faults fixed. Passcode settings (158 KB), Transactions (152 KB), Activity (151 KB) and the account page (150.5 KB) are over the 150 KB script target.

Look, in the direction of Wise: flat and bold, very large numbers, rounded shapes, one strong colour. Sample screens in green and blue come first; the app changes once one is chosen.

- All pages after sign-in are redesigned, Settings included. The landing and sign-in pages keep their layout and take the new colours and buttons. The admin panel stays as it is.
- The + in the header and in the phone bar go. The Dashboard and each account page get Expense, Income and Transfer; the Transactions page gets one Add button. The phone bar has four tabs: Home, Accounts, Transactions, More.
- Dashboard, top to bottom: total balance per currency, the three actions, accounts as cards, this month's money in and out, recent transactions. No charts by category.
- Side menu rows were made 48px high, then found too big (January 2027). The whole app is now compact: menu rows, buttons and fields are 36px with a mouse and at least 40px on touch screens, the green area is shorter, and its three actions are small pills.
- On an account, Report, Edit and Make inactive are in a menu at the top right. The green area stays in view while the page scrolls, unless it would cover more than 45% of the screen. The active tab in the phone bar is filled behind both icon and label.
- A passcode has 4 or 6 digits, chosen in Settings, and only that many boxes show. The green area has one Add Transaction button beside the figure in place of the three.
- A transaction's card shows the amount, when it was, and the way the money went, from the top down: out of one end, into the other. (`MoneyRoute`) The dashboard's green area has Report beside Add Transaction; an account's report stays in its menu.
- What is current slides: the highlight in the phone bar, side menu, settings tabs and choices moves to the new one as soon as it is pressed. Pages and lists rise in, rows and fields open and close, all of it still with reduced motion. (`SlidingHighlight`, `MotionList`, `Fold`, `motion.css`)
- Deleting a transaction asks first, and the message that follows still offers Undo. Messages sit just above the bottom bar on phones (at the top while a window is open), and a long one wraps with its button below it.
- Activity can restore an edit of a transaction or an account, after asking: only what that edit changed goes back, by the rules of the form, with the passcode for accounts. It is logged as an edit of its own, so it can be restored too. (`EditRestorer`)
- Colour has a meaning: one for each type of account, for money in, out and moved, and for each kind of activity. Always a soft ground with its icon in the full colour. (`hue-*` in `app.css`)
- Every page fills the width of its heading, lists and settings included. The phone's More menu has its places as tiles, then appearance and language as two switches, then Log out.
- On a phone, windows and the search list end above the on-screen keyboard and the tabs make room (`lib/keyboard.ts`). Fields never have text under 16px, or an iPhone zooms in on them. Nothing sits under the camera when a phone is held sideways.
- Buttons shrink slightly when pressed, show a turning circle while saving and a tick when done. None of it with reduced motion.

Inactive accounts:

- The history stays. Nothing new can be added, transfers into it included, and it leaves the total. Past reports do not change. The server enforces this, not only the forms.
- Turned on and off by a button on the account's page, not in the forms. Asks for the passcode when one is set, both ways.
- An account that still holds money gives a warning, with "Transfer it first" and "Make inactive anyway".
- Shown in a folded group at the bottom of Accounts. Left out of the Dashboard and of the lists used when adding. Search, reports and transaction filters still find it.
- Its transactions cannot be edited or deleted until it is active again, transfers to and from other accounts included.

## Decisions for you

1. **Bottom bar on phones:** recommended. The other choice is to keep only the slide-out menu.
2. **Locked accounts:** should their transactions be hidden completely (recommended), or shown with amounts masked?
3. **Admin panel:** colour and font only (recommended), or a full custom theme?
4. **Browser tests:** adding `pestphp/pest-plugin-browser` would check phone widths automatically. It is a new dependency.

## Before merging anything

The server needs PHP 8.4 or newer, and merging to `main` deploys automatically.
