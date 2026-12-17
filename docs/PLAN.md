# ChainVote: Phase 1 Plan

Blockchain-backed e-voting system for student council elections managed by COMELEC.
Visual design: see `DESIGN.md` in the project root (adapted from the Coinbase analysis in awesome-design-md).

> This is the Phase 1 design document. The implementation follows it, with small naming changes (for example `Comelec\CandidateContentController`, combined migration files, and chain validation that is never cached). The README describes the final system.

---

## 0. Assumptions and changes

| # | Topic | Decision |
|---|---|---|
| A1 | Framework version | **Laravel 12** instead of 11. Laravel 11 security fixes ended 12 Mar 2026; Laravel 12 is supported until 24 Feb 2027 and is a maintenance release with almost no breaking changes, so every Laravel 11 pattern in the brief applies unchanged. Breeze (Blade) still installs on 12. |
| A2 | PHP | PHP 8.2 minimum, 8.3+ recommended. |
| A3 | App name | "ChainVote" placeholder, changeable through `APP_NAME`. |
| A4 | Elections | Many elections can exist; normally one is active at a time. Each election has its **own chain** with its own genesis block. |
| A5 | Voters | Voters are `users` rows with `role = voter`, created by admin (manual or CSV) with a temporary password. Public registration is disabled. First login forces a password change. |
| A6 | "Verified before voting" | A voter may vote in an election only if they have an `election_voters` row with `is_verified = true` (admin confirms eligibility) and their account is active. |
| A7 | Selection rule | One candidate per position, plus an Abstain option per position. |
| A8 | In Favor / Against | **Per candidate** (the button sits on each candidate card). |
| A9 | Theme picker | Theme set per election; a candidate may override it. Admin and COMELEC can both change themes. |
| A10 | Editing locks | Positions and candidates cannot be added or deleted once an election is `active`, because ballots reference their IDs. Text such as platforms can still be edited. |
| A11 | Timezone | `Asia/Manila` for all schedule checks. |
| A12 | Chatbot | Option A (Claude API) by default, automatic fallback to Option B (FAQ matching) when no API key is set or the API fails. |

---

## 1. Architecture overview

```mermaid
flowchart LR
  B[Browser<br/>Blade + Tailwind + Alpine + Chart.js] -->|HTTPS, CSRF| R[Routes + Middleware<br/>auth, role, election.open, throttle]
  R --> C[Controllers<br/>Admin / Comelec / Voter / Public]
  C --> FR[Form Requests<br/>validation]
  C --> P[Policies / Gates]
  C --> SL
  subgraph SL[Service layer]
    BS[BallotService]
    BC[Blockchain + ChainValidator]
    TS[TallyService]
    CS[ChatbotService]
    AL[AuditLogger]
  end
  SL --> DB[(MySQL)]
  Q[Queue worker<br/>SealPendingBallots job] --> BC
  SCH[Scheduler<br/>seal + prune + anchor] --> Q
  CS -->|server-side only| API[Anthropic Claude API]
```

**Request flow for casting a vote:**
1. Voter submits the ballot. Middleware checks: logged in, role voter, election open, eligible and verified, not yet voted, rate limit.
2. `BallotService` opens a DB transaction, locks the voter's `election_voters` row (`SELECT ... FOR UPDATE`), confirms `has_voted = false`, builds the anonymous ballot, stores it in the pending pool, sets `has_voted = true`, commits.
3. The voter receives a receipt hash. The ballot is now **recorded** (pending).
4. When enough ballots are pending, a queued job seals them into a new block (mining plus signing). The receipt status becomes **sealed in block #n**.
5. Results are tallied by reading ballots out of the validated chain only.

---

## 2. Blockchain design decisions

### 2.1 What a block contains

| Column | Meaning |
|---|---|
| `election_id` | Which election's chain this block belongs to |
| `block_index` | Position in the chain, 0 = genesis. (Named `block_index` because `INDEX` is a reserved word in MySQL.) |
| `timestamp` | Unix time in milliseconds when the block was sealed (integer, so it hashes identically every time) |
| `previous_hash` | `hash` of the block before it; genesis uses 64 zeros |
| `merkle_root` | Merkle root of all ballot receipts in the block |
| `nonce` | Number found by proof-of-work |
| `difficulty` | Leading zero hex digits required, stored per block so changing config later does not break old blocks |
| `hash` | SHA-256 of the block header |
| `signature` | HMAC-SHA256 of `hash` using a signing key kept outside the database |
| `data` | Canonical JSON array of the anonymous ballots (stored as `LONGTEXT`, see 2.6) |
| `ballot_count` | Number of ballots in `data` (convenience, also checked during validation) |

**Header hash formula** (what gets hashed and mined):

```
hash = SHA256( election_id | block_index | timestamp | previous_hash | merkle_root | difficulty | nonce )
```

Ballot data is protected through `merkle_root`: change one ballot and its receipt changes, so the Merkle root changes, so the block hash changes, so every later `previous_hash` link breaks.

### 2.2 Consensus choice: lightweight proof-of-work plus an authority seal

**Recommendation: hybrid.**

- **Proof-of-work** (difficulty 4 by default, `config/blockchain.php`): the miner increments `nonce` until the hash starts with `0000`. Average cost is about 65,000 hashes, well under a second in PHP. It is easy to explain and demo ("mining"), and it makes rewriting history cost work.
- **Authority seal (proof-of-authority element)**: after mining, the server signs the hash with HMAC-SHA256 using `BLOCKCHAIN_SIGNING_KEY` from `.env`, which is **not stored in the database**.

**Why both, in one sentence for the defense:** on a single server, proof-of-work alone is weak, because anyone who edits the database can re-mine the whole chain in seconds; the HMAC seal means a person with database access only (a leaked dump, a SQL injection, a DB admin) still cannot produce valid blocks without the key. PoW stays because it is the part panelists expect and it is visibly demonstrable.

Difficulty is set to 1 in tests so the suite stays fast.

### 2.3 Batching: several ballots per block (recommended)

| Option | Pros | Cons |
|---|---|---|
| One vote per block | Simplest; receipt confirmed instantly | Block timestamp equals vote time, so it can be matched with login or access logs to identify the voter. Many blocks. |
| **Batch (recommended)** | Ballots in a block are mixed together, so a ballot cannot be tied to a single moment; fewer blocks; mining cost shared | Receipt is "pending" for a few minutes |

**Sealing rules (all configurable):**
- Seal as soon as `BLOCK_SIZE` (default 10) ballots are pending.
- Every `SEAL_INTERVAL_MINUTES` (default 5), seal if at least `MIN_BATCH` (default 3) ballots are pending. The minimum stops a lone ballot from getting its own block.
- When the election closes, seal everything that remains, whatever the count.
- Sealing runs in a queued job guarded by a cache lock, so two sealers can never build competing blocks. With `QUEUE_CONNECTION=sync` it runs inline, which is fine for a demo.
- Inside a block, ballots are **sorted by receipt hash**. Receipts are salted random-looking hashes, so this order has no relation to the order people voted.

### 2.4 Ballot payload and receipt

```json
{"election_id":1,"salt":"9f2c...32 hex chars","selections":[{"candidate_id":5,"position_id":1},{"candidate_id":null,"position_id":2}],"v":1}
```

- No user ID, student ID, name, IP or timestamp.
- `candidate_id: null` means abstain.
- `salt` is 16 random bytes. **Without it, receipts could be guessed**: with only a few candidates, someone could hash every possible ballot and match a receipt to its choices.
- Canonical JSON: keys sorted, selections sorted by `position_id`, no extra whitespace, `JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE`.
- `receipt_hash = SHA256(canonical_json)` (64 hex chars). Shown to the voter once, on the receipt page, and never stored next to the voter.

### 2.5 Merkle tree

Leaves are the receipt hashes in block order. Pairs are hashed upward (`SHA256(left + right)`); an odd leaf is paired with itself. The root goes in the header. Bonus for the verification page: it can display the Merkle proof path showing the receipt is part of the block, without revealing other ballots.

### 2.6 Why `data` is LONGTEXT, not JSON

MySQL's `JSON` column type re-orders keys and rewrites whitespace when it stores a value. Re-reading it would give a different string, a different hash, and a chain that looks tampered when it is not. Storing the exact canonical string in `LONGTEXT` keeps hashes reproducible.

### 2.7 Chain validation ("Validate Chain")

For each block in order, check:

1. `block_index` is the previous index + 1 (genesis is 0).
2. `previous_hash` equals the previous block's `hash` (genesis: 64 zeros).
3. Every ballot in `data` re-hashes to its receipt, and `ballot_count` matches.
4. Recomputed Merkle root equals `merkle_root`.
5. Recomputed header hash equals `hash`.
6. `hash` starts with `difficulty` zeros (proof-of-work satisfied).
7. HMAC signature is valid for this server's key.

The first failure stops trust: the validator returns `valid: false`, the **first tampered block index**, the reason (for example "Merkle root mismatch: ballot data changed"), and marks every later block "untrusted". Each run is written to the audit log.

### 2.8 Privacy: keeping identity and ballot apart

| Risk | Measure |
|---|---|
| Ballot rows reveal who voted | `ballots` and `blocks` have no user columns at all |
| Auto-increment IDs reveal order | `ballots.id` is a random UUID v4 (Laravel's default `HasUuids` makes time-ordered UUIDs, so it is overridden) |
| Timestamps reveal order | `ballots` has no timestamps; `election_voters` has no `updated_at` or `voted_at`, only `has_voted` |
| Block time reveals vote time | Batching with a minimum batch size (2.3) |
| Logs reveal votes | Vote casting is **not** written to the audit log with a user ID; only an anonymous counter. Chat logs redact messages where a user discloses their own vote ("I voted for ...") |
| Receipt reveals choices | Receipt is a salted hash; the verify page only answers "recorded / sealed / chain valid" |
| COMELEC sees links | No screen, route or query joins users to ballots, for any role |

### 2.9 Limits of this design (for the defense) and mitigations

1. **Someone with full server access (database and `.env`) can rebuild the whole chain.** It is tamper-evident, not tamper-proof.
   - Mitigation: **hash anchoring**. After each seal and at election close, export the latest block hash to places the server cannot change: printed and signed by COMELEC, given to candidates' watchers, posted on the school bulletin, or committed to a public GitHub repository. A rebuilt chain will not match the anchored hashes. A `chain_anchors` table and an export button are included.
   - Mitigation: give the app's MySQL user only `SELECT, INSERT` on `blocks`, and add MySQL triggers that reject `UPDATE` and `DELETE` on `blocks` (production hardening; disabled for the tamper demo election).
2. **The server sees the voter and the ballot together for an instant** when the vote is submitted. Voters must trust the server code. Mitigation: open-source the code, let observers inspect the deployment, keep no request logging of ballot bodies.
3. **Receipts prove a ballot was recorded, not what it contains.** This is deliberate: if voters could prove their choice, votes could be bought or coerced.
4. **Single node.** There is no distributed consensus; proof-of-work here demonstrates cost, it does not replace independent validators.
5. **Web server access logs** record IP and time of the vote request. Mitigation: disable or shorten access logs for the voting route in production.
6. **Very low turnout weakens batching.** If only three people vote, a block of three gives little anonymity. This is inherent to small elections.

---

## 3. ERD

```mermaid
erDiagram
  users ||--o{ election_voters : "eligible in"
  elections ||--o{ election_voters : has
  elections ||--o{ positions : has
  positions ||--o{ candidates : has
  candidates ||--o{ candidate_experiences : has
  candidates ||--o{ candidate_platforms : has
  candidates ||--o| candidate_view_settings : has
  candidates ||--o| candidate_stance_media : has
  elections ||--o{ ballots : "pending pool"
  elections ||--o{ blocks : chain
  blocks ||--o{ ballots : seals
  elections ||--o{ chain_anchors : anchored
  elections ||--o{ faqs : "optional scope"
  users ||--o{ audit_logs : performs
  users ||--o{ chat_logs : sends

  users {
    bigint id PK
    string name
    string email UK
    string student_id UK "nullable for staff"
    string course "nullable"
    string year_level "nullable"
    enum role "admin, comelec, voter"
    bool is_active
    bool must_change_password
    string password
  }
  elections {
    bigint id PK
    string title
    text description
    datetime start_at
    datetime end_at
    enum status "draft, active, closed"
    bool live_results
    string background_theme
    string custom_background_path "nullable"
    bool is_demo "tamper demo sandbox"
    bigint created_by FK
  }
  election_voters {
    bigint id PK
    bigint election_id FK "UNIQUE with user_id"
    bigint user_id FK
    bool is_verified
    bool has_voted "no timestamps on this table"
  }
  positions {
    bigint id PK
    bigint election_id FK
    string title
    int sort_order
    bool allow_abstain
  }
  candidates {
    bigint id PK
    bigint position_id FK
    int ballot_number
    string name
    string course
    string year_level
    string photo_path "nullable"
  }
  candidate_experiences {
    bigint id PK
    bigint candidate_id FK
    string title
    string organization
    string year
    int sort_order
  }
  candidate_platforms {
    bigint id PK
    bigint candidate_id FK
    string title
    text description
    int sort_order
  }
  candidate_view_settings {
    bigint id PK
    bigint candidate_id FK "UNIQUE"
    string background_theme "nullable = inherit"
    string custom_background_path "nullable"
  }
  candidate_stance_media {
    bigint id PK
    bigint candidate_id FK "UNIQUE"
    string image_path "nullable"
    text favor_text "nullable"
    text against_text "nullable"
    bigint uploaded_by FK
  }
  ballots {
    uuid id PK "random v4"
    bigint election_id FK
    char receipt_hash UK
    longtext payload
    bigint block_id FK "null = pending"
  }
  blocks {
    bigint id PK
    bigint election_id FK
    int block_index "UNIQUE with election_id"
    bigint timestamp
    char previous_hash
    char hash UK
    char merkle_root
    bigint nonce
    tinyint difficulty
    char signature
    longtext data
    int ballot_count
  }
  chain_anchors {
    bigint id PK
    bigint election_id FK
    int block_index
    char head_hash
    string method
    bigint exported_by FK
    datetime created_at
  }
  audit_logs {
    bigint id PK
    bigint user_id FK "nullable"
    string role
    string action
    string subject_type
    bigint subject_id
    json metadata
    string ip_address
    datetime created_at
  }
  faqs {
    bigint id PK
    bigint election_id FK "nullable = global"
    string question
    text answer
    string keywords
    bool is_published
    int sort_order
  }
  chat_logs {
    bigint id PK
    bigint user_id FK "nullable for guests"
    string session_hash
    text message
    text response
    enum source "claude, faq, fallback, refused"
    datetime created_at
  }
```

Laravel's own tables (`sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `failed_jobs`) are created by the default migrations.

---

## 4. Folder structure (files added or changed)

```
chainvote/
├── DESIGN.md
├── app/
│   ├── Console/Commands/
│   │   ├── ChainValidate.php          # php artisan chain:validate {election}
│   │   ├── ChainSeal.php              # php artisan chain:seal {election} {--force}
│   │   └── ChainAnchor.php            # php artisan chain:anchor {election}
│   ├── Enums/
│   │   ├── UserRole.php
│   │   ├── ElectionStatus.php
│   │   └── BackgroundTheme.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/      DashboardController, ElectionController, ElectionStatusController,
│   │   │   │               PositionController, CandidateController, VoterController,
│   │   │   │               VoterImportController, ElectionVoterController, UserController,
│   │   │   │               AuditLogController, BlockchainExplorerController, TamperDemoController
│   │   │   ├── Comelec/    DashboardController, ScheduleController, ExperienceController,
│   │   │   │               PlatformController, ThemeController, StanceMediaController,
│   │   │   │               FaqController, ChatLogController
│   │   │   ├── Voter/      DashboardController, BallotController, ReceiptController
│   │   │   ├── ResultsController.php
│   │   │   ├── VerifyReceiptController.php
│   │   │   ├── ChatController.php
│   │   │   └── Auth/ForcePasswordChangeController.php
│   │   ├── Middleware/
│   │   │   ├── EnsureUserHasRole.php
│   │   │   ├── EnsurePasswordChanged.php
│   │   │   ├── EnsureElectionIsOpen.php
│   │   │   └── EnsureResultsReleased.php
│   │   └── Requests/       (one Form Request per write action)
│   ├── Jobs/SealPendingBallots.php
│   ├── Models/             User, Election, ElectionVoter, Position, Candidate, CandidateExperience,
│   │                       CandidatePlatform, CandidateViewSetting, CandidateStanceMedia, Ballot,
│   │                       Block, ChainAnchor, AuditLog, Faq, ChatLog
│   ├── Policies/           ElectionPolicy, CandidatePolicy, BallotPolicy, ...
│   └── Services/
│       ├── Blockchain/
│       │   ├── Block.php              # value object: header fields + hash computation
│       │   ├── Blockchain.php         # genesis, addBlock (mine + sign), latest block
│       │   ├── ProofOfWork.php        # nonce search against difficulty
│       │   ├── MerkleTree.php
│       │   ├── BlockSigner.php        # HMAC seal
│       │   ├── ChainValidator.php     # the 7 checks, first tampered block
│       │   └── CanonicalJson.php
│       ├── Voting/
│       │   ├── BallotService.php      # transaction, lock, pending pool
│       │   ├── BallotFactory.php      # payload + salt + receipt
│       │   └── TallyService.php       # counts from validated chain only
│       ├── Chatbot/
│       │   ├── ChatbotService.php     # picks Claude or FAQ, applies guardrails
│       │   ├── ClaudeClient.php
│       │   ├── FaqMatcher.php
│       │   ├── ElectionContextBuilder.php  # whitelist of public fields only
│       │   └── Guardrails.php         # input limits, output filter, vote-disclosure redaction
│       ├── Uploads/ImageUploadService.php
│       └── AuditLogger.php
├── bootstrap/app.php                  # middleware aliases, rate limiters
├── config/
│   ├── blockchain.php
│   ├── voting.php
│   └── chatbot.php
├── database/
│   ├── migrations/
│   ├── factories/
│   └── seeders/  DatabaseSeeder, UserSeeder, ElectionSeeder, CandidateSeeder, VoterSeeder,
│                 FaqSeeder, DemoChainSeeder
├── resources/
│   ├── css/app.css, themes.css
│   ├── js/app.js, chat-widget.js, results-chart.js
│   └── views/
│       ├── layouts/        app, admin, guest
│       ├── components/     candidate-card, hash-chip, chain-badge, platform-modal,
│       │                   stance-modal, chat-widget, receipt-card, block-card
│       ├── admin/ comelec/ voter/ public/
├── routes/
│   ├── web.php
│   ├── auth.php                       # Breeze, registration removed
│   └── console.php                    # schedule: seal, prune chat logs, anchor
├── storage/app/public/                # candidates/, stances/, backgrounds/ (random filenames)
└── tests/
    ├── Unit/Blockchain/   BlockTest, MerkleTreeTest, ProofOfWorkTest, ChainValidatorTest
    ├── Unit/Voting/       BallotFactoryTest
    └── Feature/           VotingFlowTest, DoubleVoteTest, TamperDetectionTest, RolePermissionTest,
                           UploadValidationTest, ResultsVisibilityTest, ChatbotGuardrailTest
```

---

## 5. Route list

Middleware aliases: `role:<roles>`, `password.changed`, `election.open`, `results.released`.

### Public and auth

| Method | URI | Name | Middleware | Controller |
|---|---|---|---|---|
| GET | `/` | home | | welcome view |
| GET/POST | `/login`, `/logout`, password reset routes | Breeze | `throttle:login` | Breeze |
| GET/PUT | `/password/change` | password.change | auth | Auth\ForcePasswordChangeController |
| GET | `/verify` | verify.show | | VerifyReceiptController@show |
| POST | `/verify` | verify.check | `throttle:verify` | VerifyReceiptController@check |
| POST | `/chat` | chat.send | `throttle:chat` | ChatController@send |
| GET | `/elections/{election}/results` | results.show | `results.released` | ResultsController@show |

### Voter (`auth`, `role:voter`, `password.changed`)

| Method | URI | Name | Extra middleware | Controller |
|---|---|---|---|---|
| GET | `/dashboard` | voter.dashboard | | Voter\DashboardController |
| GET | `/elections/{election}/ballot` | ballot.create | `election.open` | BallotController@create |
| POST | `/elections/{election}/ballot/review` | ballot.review | `election.open` | BallotController@review |
| POST | `/elections/{election}/ballot` | ballot.store | `election.open`, `throttle:vote` | BallotController@store |
| GET | `/elections/{election}/receipt` | ballot.receipt | | ReceiptController@show |

Platform and In Favor / Against content is rendered into the ballot page and opened with Alpine modals, so viewing it needs no extra requests and selections are never lost.

### Admin (`auth`, `role:admin`, `password.changed`, prefix `/admin`, names `admin.*`)

| Method | URI | Controller |
|---|---|---|
| GET | `/admin` | DashboardController |
| resource | `/admin/elections` | ElectionController |
| PATCH | `/admin/elections/{election}/status` | ElectionStatusController (activate creates genesis; close seals remaining ballots) |
| PATCH | `/admin/elections/{election}/live-results` | ElectionStatusController@liveResults |
| resource (shallow) | `/admin/elections/{election}/positions` | PositionController |
| resource (shallow) | `/admin/positions/{position}/candidates` | CandidateController |
| resource | `/admin/voters` | VoterController |
| GET/POST | `/admin/voters/import`, GET `/admin/voters/import/template` | VoterImportController |
| GET/POST | `/admin/elections/{election}/voters` | ElectionVoterController (assign eligible voters) |
| PATCH | `/admin/elections/{election}/voters/{user}/verify` | ElectionVoterController@verify |
| resource | `/admin/users` (staff accounts) | UserController |
| GET | `/admin/audit-logs` | AuditLogController |
| GET | `/admin/elections/{election}/chain` | BlockchainExplorerController@index |
| GET | `/admin/blocks/{block}` | BlockchainExplorerController@show |
| POST | `/admin/elections/{election}/chain/validate` | BlockchainExplorerController@validate |
| POST | `/admin/elections/{election}/chain/seal` | BlockchainExplorerController@seal |
| GET | `/admin/elections/{election}/chain/anchor` | BlockchainExplorerController@anchor (download JSON) |
| GET | `/admin/tamper-demo` | TamperDemoController@index |
| POST | `/admin/tamper-demo/blocks/{block}/tamper` | TamperDemoController@tamper |
| POST | `/admin/tamper-demo/restore` | TamperDemoController@restore |

The tamper demo only works on an election flagged `is_demo` (seeded with fake ballots) and only when `BLOCKCHAIN_TAMPER_DEMO=true`, so a real election can never be edited from the UI.

### COMELEC (`auth`, `role:comelec,admin`, `password.changed`, prefix `/comelec`, names `comelec.*`)

| Method | URI | Controller |
|---|---|---|
| GET | `/comelec` | DashboardController |
| GET/PUT | `/comelec/elections/{election}/schedule` | ScheduleController |
| GET | `/comelec/elections/{election}/candidates` | CandidateController (read-only list) |
| resource (shallow) | `/comelec/candidates/{candidate}/experiences` | ExperienceController |
| resource (shallow) | `/comelec/candidates/{candidate}/platforms` | PlatformController |
| GET/PUT | `/comelec/elections/{election}/theme` | ThemeController@election |
| GET/PUT | `/comelec/candidates/{candidate}/theme` | ThemeController@candidate |
| GET/POST/DELETE | `/comelec/candidates/{candidate}/stance` | StanceMediaController |
| resource | `/comelec/faqs` | FaqController |
| GET | `/comelec/chat-logs`, `/comelec/chat-logs/{chatLog}` | ChatLogController |

### Rate limiters (defined in `bootstrap/app.php` / `AppServiceProvider`)

| Name | Limit | Key |
|---|---|---|
| login | 5 per minute | email + IP |
| vote | 3 per minute | user ID |
| verify | 10 per minute | IP |
| chat | 10 per minute and 100 per day | user ID, or IP for guests |

---

## 6. Role permissions

| Capability | Admin | COMELEC | Voter |
|---|:-:|:-:|:-:|
| Create/edit elections, change status | ✓ | | |
| Edit schedule (start/end) | ✓ | ✓ | |
| Positions and candidates (basic info) | ✓ | | |
| Experiences, platforms, themes, stance media | ✓ | ✓ | |
| Voters, CSV import, eligibility | ✓ | | |
| Staff accounts | ✓ | | |
| FAQs, chat logs | | ✓ | |
| Blockchain explorer, validate, seal, anchor, tamper demo | ✓ | | |
| Audit log | ✓ | | |
| Cast ballot | | | ✓ |
| Verify receipt, view released results | ✓ | ✓ | ✓ (and public) |
| See which voter cast which ballot | ✗ | ✗ | ✗ (impossible by design) |

---

## 7. Configuration (no magic numbers)

**`config/blockchain.php`**: `difficulty` (4), `block_size` (10), `min_batch` (3), `seal_interval_minutes` (5), `signing_key` (`BLOCKCHAIN_SIGNING_KEY`, separate from `APP_KEY`), `tamper_demo` (false by default).

**`config/voting.php`**: `timezone`, `themes` (list of the six theme keys), `school_colors` (primary, secondary), upload limits (`photo_max_kb` 2048, `stance_max_kb` 4096, `background_max_kb` 4096, allowed `jpg, png, webp`), `receipt_group_size` (8).

**`config/chatbot.php`**: `driver` (`claude` or `faq`), `api_key` (`ANTHROPIC_API_KEY`), `model` (`CHATBOT_MODEL`, default `claude-haiku-5-5`, a fast, low-cost model suited to a help bot), `max_tokens` (600), `max_message_length` (500), `retention_days` (90), timeout seconds.

---

## 8. How the design system is applied

- Tailwind tokens from `DESIGN.md` go into `tailwind.config.js` in Phase 2, with Inter and JetBrains Mono loaded via Vite.
- Blade components (`candidate-card`, `hash-chip`, `chain-badge`, `receipt-card`, `block-card`, modals, chat widget) implement the components in `DESIGN.md`, so every page shares one look.
- Neutrality rules from `DESIGN.md` are enforced in code: identical card styling for all candidates, ordering by ballot number, and no counts or bars before results are released.

---

## 9. Phase 1 commands

Nothing to install yet. Check your tools:

```bash
php -v          # 8.2 or newer (8.3+ recommended)
composer -V     # 2.x
node -v         # 20 or newer
npm -v
mysql --version # 8.0+ (MariaDB 10.6+ also works)
```

**How to test this phase:** review the assumptions in section 0 and the decisions in section 2. Reply with any changes (for example "keep Laravel 11" or "In Favor / Against per position"), or "continue" for Phase 2.
