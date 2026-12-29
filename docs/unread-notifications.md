# Unread notification development

This branch is based on the three timezone and direct-link fixes at
`1fed79a`. It is experimental; **do not deploy to a live board yet.**

## Stage 1: selection and schema

- The migration adds `user_digest_unread_only` (defaults to off),
  `phpbbservices_digests_unread_start` (migration time as a Unix timestamp),
  and an extension-owned watermark table keyed by user and forum.
- The two-part checkpoint is (post time, post ID). This handles multiple
  posts in the same second.
- The native topic/forum/user read markers remain independent.
- The pure selection class returns eligible rows oldest-first and proposed
  checkpoints. It does not send mail or write to the database.
- A bounded batch never advances through an unread post that was not selected.
- This stage does not wire the preference, selection or writes into the
  mailer. Existing subscribers and scheduling remain unchanged.

Execute the isolated regression suite with PHP 7.4 or later:

    php tests/unread_selection.php

## Next integration

1. Opt-in UCP selection and baseline on activation; refuse unread mode
   if database-backed read tracking is disabled.
2. Collect eligible posts through the captured scheduled run cutoff (not a
   fixed 24-hour lookback), with current recipient ACLs, topic/post approval,
   forum subscription, and other requested filters. In particular, the
   existing forced-forums option must not bypass read permissions in unread
   mode. Apply selection before presentation sort and post count limits.
3. Persist only advanced checkpoints after successful dispatch or a
   successful empty scan; never on manual previews or override-address
   test mail. Prevent concurrent runs for the same recipient. Do not invoke
   mark-all-read or update native tracking on behalf of unread subscribers.
4. Test delivery and retry semantics and the native read marks against
   a real phpBB 3.3.20 sandbox before implementing one-email-per-post mode.

The initial cutoff intentionally uses installation time rather than a
hardcoded site-specific date. It is not a permanent per-post ledger.
Moves, delayed approval, and backdated insertion can be missed or repeated;
a crash between email acceptance and persistence may result in a duplicate.
