# ChainVote

[![Sponsor via GCash](https://raw.githubusercontent.com/princeharrusilan-hue/Chestpenser/main/docs/sponsor.svg)](https://github.com/princeharrusilan-hue/Chestpenser/blob/main/SPONSOR.md)

ChainVote is a student council election system built with Laravel, Blade, Tailwind CSS, and Alpine.js. Students can compare candidates, vote one office at a time, and use a receipt to check that their ballot was recorded. The same election works on phones and desktop browsers.

![ChainVote homepage showing the current student council election, deadline, and receipt verification link](docs/screenshots/Election_bulletin_Desktop.webp)

## From the election bulletin to a receipt

1. **Check the election.** The homepage lists the offices on the ballot and counts down to the voting deadline. Students who have already voted can go straight to receipt verification.
2. **Sign in.** Students on the voter list can create an account and sign in with their student ID or email address.
3. **Compare candidates.** Open a profile to read the candidate’s platform. Each office shows its own selection limit. For example, a voter might choose one president and up to four senators.
4. **Review the ballot.** Students can return to an office, change their choices, or abstain before submitting.
5. **Save the receipt.** The receipt lets a student check the ballot’s status without displaying their selections on the verification page.

## Who manages the election?

| Role | Responsibilities |
| --- | --- |
| Administrator | Create elections, configure offices and voting rules, manage voter eligibility, and inspect the audit log. |
| COMELEC officer | Update candidate profiles and platforms, manage the schedule, and decide when voters can see live results. |
| Student voter | Check the deadline, read platforms, submit a ballot, and verify a receipt. |

## What does verification prove?

ChainVote stores ballots in signed blocks. Each block includes a hash of the previous block, so changing a sealed record can break the chain. A **Pending** receipt means the ballot is waiting to be included in a sealed block. After sealing, the voter can check the receipt against that block.

The chain runs inside the application database. Its integrity depends on protecting the server and the signing key. This is an academic project. Review the [known limits](#8-known-limits-and-mitigations) before considering a live election.

## Run locally

Clone the source and open the project folder. The instructions below create a development environment with demo data.

```bash
git clone https://github.com/princeharrusilan-hue/Voting_System_ChainVote.git
cd Voting_System_ChainVote
```

## 1. Requirements

- PHP 8.2 or newer (8.3 recommended) with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`; `pdo_sqlite` for running tests
- Composer 2
- Node.js 20 or newer and npm
- MySQL 8 or MariaDB 10.6+ (XAMPP or Laragon is fine)

## 2. Setup

Run these in the project folder (Windows: use `copy` instead of `cp`).

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan chain:key                 # creates BLOCKCHAIN_SIGNING_KEY in .env
```

Create an empty database named `chainvote` (phpMyAdmin or `CREATE DATABASE chainvote;`), check `DB_USERNAME` / `DB_PASSWORD` in `.env`, then:

```bash
php artisan migrate --seed            # tables + demo data
php artisan storage:link              # public URLs for uploaded photos
npm install
npm run build
php artisan serve                     # http://localhost:8000
```

**Updating an existing installation.** Keep your current database and application keys. Back up the project and database, install the locked Composer dependencies, and run `php artisan migrate` and `php artisan view:clear`. This release refreshes the two built-in voting FAQs when they still contain their original wording. To rebuild frontend assets, run `npm ci` and `npm run build`.

Optional, in a second terminal: `php artisan schedule:work` (auto-closes expired elections and seals waiting ballots every minute). Without it the system still works: blocks seal when full, and expired elections close when their results page is opened.

Optional chatbot AI: put an Anthropic API key in `ANTHROPIC_API_KEY`. Without a key the chatbot answers from the COMELEC FAQ table.

## 3. Demo accounts (change before real use)

| Role | Login | Password |
|---|---|---|
| Admin | `admin@chainvote.test` | `Admin@12345` |
| COMELEC | `comelec@chainvote.test` | `Comelec@12345` |
| Voter | `2023-10001` to `2023-10030` (or `voter1@chainvote.test` ...) | `Voter@12345` |

Voters 31 to 38 have already voted (so the explorer has blocks). Voters 39 and 40 are not verified, to show the eligibility check.

**Self sign-up demo:** students `2023-10041` to `2023-10050` are on the voter whitelist but have no account yet. Open **Create account** and use, for example, student ID `2023-10041` with full name `Lara Mae Castillo` (any email, any valid password). The full list is in `database/seeders/WhitelistSeeder.php`.

Seeded data: an active election (5 positions, including **Senator with 4 winners**, full candidate profiles), a closed election with published results, a "Tamper Demo Sandbox" election, the voter whitelist, and 8 FAQs.

## 4. Defense demo script (about 8 minutes)

1. **Sign up.** Open **Create account** and register `2023-10041` / `Lara Mae Castillo`. Try a name that is not on the whitelist first to show the generic rejection. Save the 8 recovery codes that appear.
2. **Vote.** Open the ballot and tap **View platform**. Read the platform, stances or experience, then close the profile. Choose candidates for each office and use **Next** to continue. For Senator, select up to four. Tap **Review ballot**, check your choices and select **Confirm and cast**. Save your receipt.
3. **Verify.** Open **Verify receipt** and paste it. It shows "pending" until a block is sealed. As admin, open the explorer and press **Seal pending**, then verify again to see the block number and Merkle proof.
4. **Privacy.** In the explorer, open a block: ballots show a receipt, a salt and choices, never a name. The voter list shows only *whether* someone voted.
5. **Tampering.** Admin, **Tamper demo**: press **Edit a vote** on block #2, then **Validate chain**: "Tampered at block #2", later blocks "untrusted". Press **Edit and re-mine**: still caught by the authority signature. **Restore original data**, validate again: valid.
6. **Results.** Open **Results**, then the 2025 special election: counts and charts come from the validated chain. If the chain is invalid, results are withheld. For multi-winner positions the top N are marked **Elected**, and a tie for the last seat is flagged instead of decided silently.
7. **Recovery.** Sign out, open **Forgot password**, choose **Recovery code**, and reset the password with one of the saved codes. Using the same code again fails.
8. **Chatbot.** Ask "How do I vote?", then "Who did Juan vote for?" (refused) and "Who should I vote for?" (neutral refusal). COMELEC sees the conversation under **Chat logs**.

## 5. Useful commands

| Command | What it does |
|---|---|
| `php artisan chain:key` | Generate the block signing key (`--force` replaces it; old blocks then fail validation) |
| `php artisan chain:validate {election}` | Recompute every hash and report the first tampered block |
| `php artisan chain:seal {election} [--force]` | Seal pending ballots into blocks |
| `php artisan chain:anchor {election}` | Record and print the chain head hash for external publication |
| `php artisan election:tick` | Close expired elections, seal due batches (runs every minute via the scheduler) |
| `php artisan db:seed --class=DemoChainSeeder` | Rebuild the tamper demo sandbox |
| `php artisan test` | Run all unit and feature tests (SQLite in memory) |

## 6. How the blockchain works (short version)

- **Block header** = `election_id | block_index | timestamp | previous_hash | merkle_root | difficulty | nonce`, hashed with SHA-256.
- **Merkle root** summarises every ballot receipt in the block; one changed ballot changes the root.
- **Proof-of-work**: the nonce is searched until the hash starts with `BLOCKCHAIN_DIFFICULTY` zeros (default 4, about 0.07 s in PHP).
- **Authority seal**: each hash is signed with HMAC-SHA256 using `BLOCKCHAIN_SIGNING_KEY`, which lives in `.env`, not in the database. Someone who can only edit the database cannot forge blocks.
- **Batching**: ballots wait in a pending pool and are sealed 10 at a time (or every 5 minutes if at least 3 are waiting, or all at election close), sorted by receipt, so block times do not reveal when someone voted.
- **Validation** checks index, link, every receipt, Merkle root, hash, proof-of-work and signature for every block, and reports the first failure.

Every class in `app/Services/Blockchain` is commented for the defense. The full design rationale is in `docs/PLAN.md`.

## 7. Security checklist

| Requirement | Where |
|---|---|
| Hashed passwords, CSRF on every form | Laravel defaults; `password` cast on `User` |
| Validation in Form Requests | `app/Http/Requests` |
| Role middleware, gates and policy | `EnsureUserHasRole`, `AppServiceProvider::configureGates`, `ElectionPolicy` |
| One ballot per voter | `UNIQUE(election_id, user_id)` + row lock + compare-and-set update in `BallotService` |
| Voting only inside the window | `EnsureElectionIsOpen` middleware, re-checked in `BallotService::cast` |
| Rate limits | login 5/min, vote 3/min, verify 10/min, chat 10/min and 100/day |
| Secure uploads | image rules (no SVG), real MIME check, `getimagesize`, random file names, public disk only |
| Voter identity never beside ballot content | no user columns or timestamps on `ballots`; random UUIDv4 keys; no per-voter audit entry for voting |
| Chatbot guardrails | `Guardrails` (privacy, unreleased counts, endorsements, prompt injection), public-data-only system prompt, output masking, log redaction, retention |
| Security headers | `SecurityHeaders` middleware (frame, nosniff, referrer, permissions) |
| Password reset does not reveal accounts | `PasswordResetLinkController` always returns the same message |
| Whitelist-only sign-up | `WhitelistRegistration`: student ID + normalized full name (+ email if set), one account per entry, same error for every mismatch; 5 sign-ups/min per IP |
| Recovery codes | 8 one-time codes, stored only as HMAC-SHA256 with `APP_KEY`, regenerating replaces them, 5 attempts per 10 min per login + IP |
| Multi-winner ballots | at most `seats` candidates per position, enforced in `BallotService` and re-checked in `TallyService` (over-votes count as invalid for that position) |

## 8. Known limits (and mitigations)

1. **Full server access can rebuild the chain.** Someone with both the database and the `.env` key could re-mine and re-sign everything. *Mitigation:* export anchors (explorer, **Export anchor**, or `chain:anchor`) and publish them outside the system (printed and signed by COMELEC, bulletin board, a public Git repository); in production give the app's MySQL user only `SELECT, INSERT` on `blocks`.
2. **The server sees ballot and voter together for an instant** when the vote is submitted. *Mitigation:* open-source code, observers, no request-body logging.
3. **Receipts prove recording, not content.** This is deliberate: a receipt that proved your choice would allow vote buying.
4. **Single node.** Proof-of-work demonstrates cost; it is not distributed consensus.
5. **Web server access logs** record the time of the vote request. Disable or shorten them for the ballot route in production.
6. **Very small turnout weakens batching.** A block of 3 ballots gives little anonymity.

## 9. Project layout

```
app/Services/Blockchain   Block, BlockBuilder, ProofOfWork, MerkleTree, BlockSigner, ChainValidator, Blockchain
app/Services/Voting       BallotFactory, BallotService, TallyService, ElectionLifecycle
app/Services/Chatbot      ChatbotService, ClaudeClient, FaqMatcher, ElectionContextBuilder, Guardrails
app/Services/Accounts     WhitelistRegistration, RecoveryCodeService
app/Http/Controllers      Admin/, Comelec/, Voter/, public controllers
resources/views           components/ (design system), admin/, comelec/, voter/, public/, auth/
resources/css/app.css     Tailwind 4 theme tokens from DESIGN.md
config/blockchain.php     difficulty, batching, signing key, tamper demo
config/voting.php         school colors, upload limits
config/chatbot.php        driver, model, limits, retention
docs/                     PLAN.md (architecture, ERD, routes), design source, screenshots
```

---

## Credit and AI training

© 2026 Prince Harry Silan (PrinsHarrySilan)

When sharing or presenting a permitted reuse of my work, include this credit in your README, credits, About page or accompanying documentation. Keep other contributors’ credits and identify your changes.

> Includes work by Prince Harry Silan from ChainVote — https://github.com/princeharrusilan-hue/Voting_System_ChainVote

**Do not use my work to train or fine-tune AI models or include it in training datasets without my prior written permission.** Giving credit alone does not grant permission.

[Read the full terms](LICENSE) · These terms cover only my original contributions. Earlier MIT releases retain their original permissions.
