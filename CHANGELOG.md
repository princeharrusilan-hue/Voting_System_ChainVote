# ChainVote election bulletin update

The site opens at **Sign in**. On a phone, the bulletin gives the election title the full width of the notice. The deadline and **Sign in to vote** appear above the candidate roster.

- **Candidates.** The public roster places ballot numbers, portraits, names and profile links in aligned rows. The ballot still shows one office at a time. Each candidate gets the same space, including those using initials in place of a photo.
- **My elections.** A ruled list shows when voting opens or closes and which action each student can take. Students who have voted can go straight to receipt verification.
- **Election results.** Each office has a tally sheet with columns for candidate, votes and share. Turnout is separate from the number of sealed ballots counted. Offices with multiple seats explain why percentages can add up to more than 100%.
- **Account and receipt.** Password recovery uses a single-column page. The navy ballot receipt keeps the code beside its copy and download controls. Its privacy note explains what someone else can see with the code.
- **Staff.** Admin and COMELEC use the same election title and deadline treatment. COMELEC shows the current visibility beside its matching action. When results are visible, the public link appears underneath.

## Five wording changes

| On screen | Before | After |
| --- | --- | --- |
| Signed-in voter's mobile menu | My dashboard | My elections |
| Abstain on a single-seat ballot | Cast no vote for this office. | No candidate will receive your vote for this office. |
| Ballot receipt | You can verify this code without signing in. The receipt does not list your choices. | Anyone with this code can check the receipt. It does not show your choices. |
| Public tally | 60% means 60% of counted ballots for this office selected this candidate. | Percentages use the number of ballots counted for each office. |
| COMELEC dashboard disclosure | More tools | Backgrounds and chatbot |

## Checks

All 143 Laravel tests passed with 682 assertions. Chromium checks covered 375 × 667 and 1366 × 900 layouts, with additional checks at 320 pixels. Keyboard users could move between offices, read a profile and return to all three selected Senators. Review recorded zero ballots. **Confirm and cast** recorded one. The receipt verified while pending and after sealing, including its block proof. Public vote counts and percentages matched the tally service, and the COMELEC visibility control matched what a signed-out visitor could see.

A clean extraction opened at Sign in. Installing over a copy of the previous release preserved all 25 database tables, stored candidate photos, affiliations, configuration and the existing blockchain. Launcher tests ran on Linux with PHP 8.4. Phone checks used touch emulation.

The screenshots use disposable demo accounts. The example party-lists were entered for the walkthrough. The recovery codes shown were replaced after capture.

The design review drew on [Unslop by Damir Sokolovsky](https://github.com/heydamir/unslop).

---

## Previous release

- **Sign in.** The election date and time are bold. The displayed deadline comes from the election schedule and uses PHT.
- **Ballot.** Course and party-list text is larger. On phones, a listed affiliation has its own line. Voters can open a candidate’s profile to check a missing affiliation. Candidate rows still use equal space.
- **Review.** The top instruction tells students they can edit. The final-vote warning now sits directly above **Confirm and cast** and is associated with the button for screen readers.
- **Receipt verification.** The check result appears immediately below the heading. The same page still offers the text download, proof details for sealed receipts and the code field for another check.
- **Recovery codes.** The numbered codes appear on a white sheet with a navy heading and thin rules. **Download recovery codes** is the first action. The ballot receipt keeps its dark navy design.
- **Admin.** The notice for an active election names the candidate details the officer can edit.

## Five wording examples

| Location | Before | After |
| --- | --- | --- |
| Review introduction | You can still change your choices. Your vote becomes final when you select Confirm and cast. | You can still change your choices. |
| Senator ballot, Danica Aquino | No. 04 · BSHM · Party-list not listed | No. 04 · BSHM |
| Sealed verification in the phone walkthrough | Your ballot is sealed in block #2. | Sealed in block #2 |
| Pending verification | Check this code again later to see which block contains your ballot. | Check again later for the block number. |
| Admin dashboard | The candidate roster is locked for this election. | The candidate list is final. You can still edit names, photos and party-lists. |

## Checks

143 Laravel tests passed with 682 assertions. Chromium checks covered 375 × 667 phone and 1366 × 900 desktop layouts, plus a 320-pixel stress test with long names and missing photos. Opening and closing a profile preserved the three selected Senators. Reviewing recorded zero ballots. Confirming recorded one. Its code verified before and after sealing, including an on-device proof check.

The screenshots and text samples use a disposable demo election. Its example party-lists were entered for testing, and the recovery codes shown were replaced after capture. The PHP launcher was tested on Linux. Phone checks used touch emulation.

---

## Previous release

The site still opens at **Sign in**. Its blue ballot-box logo now appears in the upper left across voter, Admin and COMELEC pages, and in the browser tab.

- **Party-lists.** In Admin, open an election and select **Edit** beside a candidate. Enter a party-list, reuse one already entered for that election, or enter **Independent**. The ballot, profile, review and results show the affiliation. Voters can choose across party-lists for any office. Existing candidates have a blank affiliation until an Admin supplies one.
- **President photos.** Each of the three sample President candidates has a fictional portrait with the same framing. An Admin can upload a replacement or remove it. Existing uploads take priority.
- **Text downloads.** **Download recovery codes** produces a numbered, private sheet with password reset instructions. **Download receipt** saves the election, the complete receipt code and the verification address. **Download verification** saves the status at the time of the check, the time in PHT and the block number when sealed. The ballot documents contain no voter identity or candidate choices.

## Five changes to the wording

| Location | Previous wording | Current wording |
| --- | --- | --- |
| Recovery sheet heading | Your recovery codes | Password recovery codes |
| Recovery instructions | Shown only now. Save them somewhere safe (print or write them down). Each code can reset your password once if you lose access to your email. | Save these codes before leaving this page. Each code can reset your password once. |
| Recovery download | Download .txt | Download recovery codes |
| Candidate editor | Photo | Candidate photo |
| Candidate editor button | Save | Save changes |

## Verification

143 Laravel tests passed with 679 assertions. Chromium checks covered a 375 × 667 phone viewport and a 1366 × 900 desktop viewport. They included keyboard navigation, long candidate and party-list names, missing photos, uneven platform lengths, three of four Senators selected, both staff dashboards and all three text downloads. Opening profiles kept every selection. Reviewing recorded zero ballots. **Confirm and cast** recorded one. The receipt verified before and after sealing, and the sealed proof passed on the device.

The screenshots and text samples came from a disposable local election. The sample affiliations were entered through Admin for the screenshots. The recovery codes shown were replaced after capture. The ZIP was checked using the bundled launcher with PHP on Linux. Phone checks used touch emulation.

---

## Login-first release

**ChainVote now starts at Sign in.** Students can open the election bulletin or verify a receipt from that screen. Signing in from the bulletin’s voting button returns the voter to the election they chose.

- **Ballot.** Each office uses a numbered roster with equal-height rows. Candidates have the same portrait space and Profile action. Selection counts update as the voter chooses. An unanswered office gives an instruction that reflects its abstention rule.
- **Review.** The election title, offices, selected names and abstentions appear on one sheet. Each Edit link returns to that office with the other choices intact. Confirm and cast submits the reviewed ballot.
- **Receipt.** The navy ticket groups the code for reading and offers Copy code and Download receipt. It explains a pending seal and updates when the ballot enters a block.
- **Staff.** Admin sees View ballot when the roster is locked. COMELEC sees whether live results are hidden from voters or visible to them beside the publication control.

## Five text changes

| Screen | Before | After |
| --- | --- | --- |
| Sign in, beside registration | New voter on the COMELEC whitelist? | For students on the COMELEC voter list. |
| Senator ballot, beside Abstain | Skip this office | Cast no vote for this office. This clears your choices for Senator. |
| Review | Review each office. Your vote becomes final when you select Confirm and cast. | You can still change your choices. Your vote becomes final when you select Confirm and cast. |
| Receipt, beside Pending seal | Your ballot was received and is waiting to be added to a blockchain block. | Your vote is recorded. It’s waiting to be added to a blockchain block. |
| COMELEC, after showing live results | View voter graph | View public results |

## Verification

The Laravel suite passed **138 tests with 632 assertions** on SQLite. In Chromium at **375 × 667** and **1366 × 900**, review left the ballot count and voter status unchanged. Confirmation recorded one ballot. The saved code verified before and after sealing, and the sealed receipt passed the browser’s proof check.

Keyboard checks covered selection, profile tabs, closing a profile and focus restoration. Layout checks used a long name, missing and unavailable photos, uneven platform lengths, and a three-of-four Senator selection. The long-name fixture was confined to the test database. The screenshot ZIP contains 26 browser captures.

The bundled PHP launcher was exercised on Linux. Phone checks used touch emulation. Native Windows XAMPP and physical handsets were outside this run.

---

## Earlier release notes


- **Homepage.** The open election leads with its closing date, time zone and voting action. Signing in from that action takes an eligible student directly to the ballot. Registration, receipt verification and the voting guide remain available from the homepage.
- **Ballot.** Each office shows its configured limit, the number selected and its abstention rule. Only checked cards display a checkmark. Keyboard focus and hover have separate appearances. Voters can jump to any office or the next unanswered one.
- **Candidate profiles.** One profile contains platforms, experience and COMELEC’s In Favor / Against material. Initials replace missing photos. Closing a profile returns focus to its opener and preserves the ballot, including at the seat limit.
- **Review and casting.** Each Edit link restores that review’s choices at the selected office. Abstentions appear explicitly. Only **Confirm and cast** submits the ballot. Each tab has its own review reference, and a successful cast clears the draft reviews for that election.
- **Receipts.** The navy receipt card confirms the ballot was received, explains its current seal status and offers copy, text download and verification. The receipt contains no candidate choices.
- **COMELEC.** Open elections appear in closing-time order, with candidate information and schedule shortcuts above chatbot statistics. The two original voter FAQs now describe multi-seat selection and final confirmation.

### Earlier verification

The Laravel suite passed on SQLite and MariaDB 11.8.9 with **130 tests and 546 assertions on each database**. Vite built the production assets. Two older test fixtures were corrected to supply the required seat count and reliably change the nonce in the chain-integrity test.

Chromium completed sign-in, ballot selection, office editing, final confirmation, receipt copying and downloading, and signed-out receipt verification on phone and desktop layouts. A pending receipt became verifiable as sealed after the next test ballot. With two simultaneous confirmations on MariaDB, exactly one ballot was recorded and its choices matched the successful tab.

Additional checks covered keyboard navigation, focus and scroll restoration, long names, missing photos, optional and mandatory offices, and a four-seat limit. Layouts were checked from 320 to 1440 pixels. The screenshots use seeded demonstration accounts at 390 × 844 and 1440 × 900. Review and phone receipt captures include the full page. Physical handsets, Safari and a Windows/XAMPP installation were outside this run.
