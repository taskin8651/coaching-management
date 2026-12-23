# Karma AI

Log in to the Laravel dashboard and open **Karma AI**. Choose New chat to start fresh or History to resume or delete a saved conversation. History lists the 50 most recently updated chats in your account, with earlier turns loaded 30 at a time. Up to three consecutive tutor exchanges provide context. ERP report values are never saved to history. Re-run reports to get current results.

Questions and saved answers use Laravel encryption. Retain the application key for restores. Do not enter secrets or sensitive records into chat. The database keeps the thread ID, user ID, time, category, source label and response time for reporting. Deleting a conversation removes its rows. A repeat tutor answer can stay in encrypted per-user cache up to ten minutes.

Use Report answer to share that question and reply with the administrator. Insights shows 30-day usage and the review queue. An admin correction appears in the original conversation when reopened. Edit Guide separately to update shared information.

The square icon toggles full screen. Mic requires browser support for on-device recognition and the relevant installed language pack. Read aloud uses installed local voices only. Press again to stop.

## Admin training dashboard

Run `php artisan migrate --path=database/migrations/2026_12_16_000004_add_karma_training_queue.php` after creating the chat history table. The dashboard is available to signed-in admins at `/admin/karma/training` or through **AI training** in chat.

New unanswered guide and tutor questions are grouped in the review queue by normalized wording. No old chats are imported. The queue uses the encrypted chat history and a keyed fingerprint. Deleting a chat removes its queue records. The totals reflect retained conversations. Published answers remain in the shared guide until edited or removed.

The queue omits ERP results, tutor outages and questions flagged by basic checks for sensitive details. Filters cannot detect every personal detail. Review and rewrite both the question and the answer before publication. **Dismiss** clears current matches without publishing. Similar questions may return later. **Approve & publish** adds the reviewed wording and answer to the shared guide. This changes future lookup results without retraining the model. ERP lookups retain priority.

## Academy guide

Open **Guide** and choose **New entry**, or search for an existing answer to edit. Use **Chat preview** before publishing. Select **Import & export** to download a backup, edit plain text or append a UTF-8 .txt file, review and save. Use one complete fact per line. Add equivalent English, Hindi and Hinglish phrases for reliable matching. Replace the placeholders below with actual verified information.

```text
admission process | admission kaise | प्रवेश प्रक्रिया => [approved steps and documents]
neet fees | neet ki fees | नीट फीस => [course, branch, academic year and fees]
```

All signed-in users can retrieve these entries. Keep individual records, credentials and private documents out of the guide. The file is storage/app/karma-guide.txt, outside public/. Preserve it on deploy. Exact phrase matches take priority over ranked text snippets. This is lexical search. The separate PDFs button opens the document library. Import a PDF with selectable text (up to 12 MB and 100 pages) or a UTF-8 text file. Review each page, correct extraction errors and save as a draft. Tick Publish and save to make it searchable. Uncheck Publish and save to withdraw it. Remove deletes the document. On scanned PDFs enable Read scanned pages locally. Tesseract uses installed Hindi and English assets on pages with fewer than 40 text characters. Review spelling, dates and amounts manually. Processing runs in the browser and can take time. Only reviewed text, title and page numbers are stored, never the original PDF. Keep storage/app/karma-library.json private and backed up. Local PDF.js 6.5.438 and its license are in public/assets/karma.

The library is limited to 50 files and 3 MB of stored JSON. Answers quote matching passages with a source and page number. The guide takes priority. Publishing triggers indexing through local Ollama. For older documents, select a published file and click Index for search. Keep the dialog open until the progress finishes. Private vector files under storage/app/karma-vectors are tied to the published version. Keyword search still works without an index. When keywords miss, local Qwen embeddings retrieve related passages and the local chat model selects a source. A result marked Possible match needs review. Deleting a document removes it from search. Previously saved chat excerpts remain in individual histories until deleted.

Use “Open students” or “Open exams” to find matching links in your permitted sidebar menu. Expand chat with the square button. Students can ask “Next exam”. Teachers can ask “My batches”. Admins with the corresponding permissions can ask “Monthly expenses”, “Total refunds today”, “Salary paid last month”, “Pending fees” or “Low stock”. Pending fees includes all positive installment balances, including future dues.

## Records

- Student and guardian accounts with My Portal access can ask My fees, Attendance, Last month attendance, Report card, My homework, Notices and Tomorrow timetable. Parents with multiple children should select a child in My Portal first. Timetables are base entries, without substitutions or holiday adjustments.
- Teachers with timetable permission can ask My classes or Tomorrow timetable.
- Administrators with the corresponding module permission can ask Today collection, Total students, Admissions count this month, Today attendance or New enquiries today. Aggregates cover all branches. Attendance counts entries, not distinct students. Check the dates printed on each response.
- Supported records are read using predefined queries. The model receives study questions and up to three previous tutor exchanges, never the ERP query results. Check model answers before using them.

## Practice and comparisons

- Ask “NEET biology 10 MCQs” for up to 50 questions in batches of five. Keep the page open. Stop after this set pauses further requests. Review AI-generated questions and keys before use.
- Ask “Pichhle 6 mahine ka collection” for completed calendar months or “Compare collection” for last month versus this month to date.
- Ask “Lowest batch attendance” for the current month. Late attendance counts as present. Batches without entries are excluded.
- Ask “Rahul ki fees pending” with an exact name. Use “Student #42 pending fees” to disambiguate. Both student access and installment access are required.
- Ask “Compare cash flow” for fees minus paid expenses, salaries and completed refunds. Salary and refunds may overlap with expenses, so reconcile before drawing conclusions.
- Ask “Is saal admissions kam kyu hue?” to compare admission counts over matching dates. The data cannot prove a cause.

## Local setup

Run php artisan migrate --path=database/migrations/2026_12_15_000001_create_karma_turns.php on a fresh setup before enabling the feature. Use ollama pull qwen3-embedding:0.6b for local semantic indexing.

The widget defaults on for APP_ENV=local. Ollama should be running on 127.0.0.1:11434 with qwen2.5:1.5b installed. No external key is used.

```dotenv
KARMA_ENABLED=true
KARMA_OLLAMA_URL=http://127.0.0.1:11434
KARMA_MODEL=qwen2.5:1.5b
KARMA_EMBEDDING=qwen3-embedding:0.6b
```

Run php vendor/bin/phpunit --do-not-cache-result tests/Feature/KarmaTest.php for the in-memory SQLite checks.

## Shared hosting

The feature defaults off outside local. After staging tests and updating cached configuration, enable it with KARMA_ENABLED=true. Ensure storage/app is writable and the web root is public/. The ERP and academy guide work independently of the model. The tutor accepts loopback URLs only. On shared hosting, 127.0.0.1 points to that server, not the laptop. A private connection with a local forwarding endpoint or a host that supports Ollama is needed for the tutor. Do not expose the Ollama port publicly. Set KARMA_ENABLED=false and refresh cached configuration to disable the widget and endpoints.

Administrators can also request all-time record counts using “Total batches”, “Teacher count”, “Kitne courses hain?” or “Total inventory items”. These are permission-checked totals across branches. The list of supported modules is defined in KarmaRecords::MODULES. More detailed work remains in the corresponding ERP screens.

## Student and teacher updates

The portal shows the current Monday–Sunday week in India. A class with a specific date appears only that week. A recurring class uses its weekday. Teachers can see names of their own active batches from current assignments and non-cancelled recurring or upcoming timetable entries. This does not grant permission to manage batches.

Students and guardians can ask “My performance”, “Attendance 85% kaise karun?”, “Compare fees” or “Compare results”. Select a child on My Portal for a parent account. Attendance estimates assume one record per future class, with late entries treated as present. The target is chosen by the user. Comparisons default to last month and this month to date. “Last 3 months” selects three completed calendar months. Fee totals use non-cancelled payments. Monthly marks use total marks obtained divided by possible marks for published reports grouped by publication date. No entry means missing data.

Choose Chat page to open the dedicated chat. Export TXT downloads the displayed messages. Print / PDF opens the browser print dialog where Save as PDF is available on supported devices. Load earlier messages before exporting a long chat. Keep exports private. Tutor answers stream as the local model generates them. ERP reports, document matches and practice sets appear when ready.

Administrators reviewing a reported answer can prepare an entry for the shared guide. Remove identifying details and review for accuracy before saving. Saving a correction for one conversation remains separate.

## AI practice by class or exam

Choose **Tests & reports** in Karma AI or open `/admin/karma/study` after signing in. Pick Class 1–12, NEET UG, JEE Main, JEE Advanced or **Other class or exam**. The subject shortcuts come from `KarmaCurriculum`. Use **Other subject** to enter a subject that is missing. Leave the chapter blank for mixed practice or enter a topic. Select a difficulty, language and 1–50 questions. Choose **Generate AI test**.

Each question has one suggested answer. Confirm questions, answer keys and difficulty with a teacher before using them in class. These are locally generated practice MCQs. They do not reproduce official exam patterns or guarantee syllabus coverage. Practice scores stay separate from official results. The chapter report groups submitted attempts by class or exam, subject and chapter. Older tests without a class keep their original subject label.

The local database uses these migrations in order.

```sh
php artisan migrate --path=database/migrations/2026_12_15_000002_create_karma_practices.php
php artisan migrate --path=database/migrations/2026_12_16_000003_add_track_to_karma_practices.php
```

## Dynamic ERP training

Run `php artisan migrate --path=database/migrations/2026_12_17_000001_create_karma_intents.php` before enabling the new chat code. As an admin, open **AI training → Dynamic ERP → New ERP link**. Choose a report and enter a general question. Separate alternate phrases with |. You can also choose an ERP report under **Answer source** in the review queue. Review the wording and confirm to save.

Matching ignores case, extra spaces and punctuation. Exact ERP links take priority over the built-in matcher and shared guide. Keep personal details out of all phrases. Removing a link restores the usual built-in matching. Live report values stay out of saved replies. Timetables use the selected academic year and the authorized user's batch or teaching schedule. If a class is missing, check the batch, scheduled date or recurring weekday, and cancellation status.
