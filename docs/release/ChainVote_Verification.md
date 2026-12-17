# ChainVote verification

This file describes the previous build. The current release is covered in the project’s [changelog](../../CHANGELOG.md).

**134 Laravel tests passed, with 600 assertions.** The production Tailwind and Vite build passed. Browser checks used headless Chromium against a running Laravel server and a disposable SQLite database.

| Check | Observed result |
| --- | --- |
| First phone screen | At 375 × 667, the open election, closing time, and Sign in to vote fit before scrolling. The suite also covered competing open elections, an upcoming election, and an empty schedule. |
| Ballot and profiles | Jumped directly to an unanswered office, selected three of four senators, reached the limit, opened an unchecked candidate’s profile, and returned with all four choices and the same scroll position. Tested Space, Enter, arrow keys, Escape, and touch input. |
| Names and scrolling | A long name wrapped at 320 pixels beside a missing-photo initials avatar. Long profile content and an enlarged stance image scrolled independently. Close stayed within the viewport. |
| Review and casting | Edited Senator in a second tab while preserving the other offices and an explicit abstention. Confirming the first tab saved its original candidates. The second confirmation did not add another ballot. |
| Receipt | Copied and downloaded the actual code, checked the pending state, sealed the ballot, observed the open receipt update, and verified the inclusion proof in the browser. Candidate choices were absent from the receipt and verification screen. |
| Admin | Opened all three dashboard controls. Activated a draft, checked the locked roster, exercised cancel and confirm on closing, and opened public final results after closure. |
| COMELEC | Saved a platform, experience, stance text, and custom background together, then checked the voter-facing preview. The server suite also checked image uploads, stale edits, ownership of profile rows, and voter permission denial. |
| Live graph | Published from COMELEC. Checked the displayed percentages against each office’s counted ballots. A newly sealed ballot moved the count from 9 to 10 with the Senator filter retained. Hiding results removed the chart on an already-open voter page. |
| Desktop chat | At 1024 × 480 and 1280 × 530 the Close and Send controls stayed visible. The page scrolled outside the chat. At 1024 × 460 a typed question received a response above the ballot toolbar. |
| Upgrade | Rehearsed an upgrade from an older XAMPP-ready SQLite demo. Compared saved settings, uploads, voters, candidate content, 67 ballots and 15 blocks before and after initialization. The contents matched. |

The eight PNGs are actual browser captures using sample accounts. Phone captures used a 375 × 667 viewport. The phone review and receipt are full-page captures so you can read every office and both receipt actions. Desktop captures used 1366 × 900.

The PHP launcher and prebuilt assets ran on Linux. Native Windows batch execution, physical phones, Safari, Firefox, and a live MySQL installation were not exercised.
