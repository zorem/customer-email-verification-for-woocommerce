---
name: cev-email-verification
description: Check customer email verification on a WooCommerce store with Customer Email Verification. Use to see whether customers have verified their email, find unverified accounts and abandoned signups, look up one customer, and review the verification settings and email. These tools only read; they change nothing.
---

# Customer Email Verification

Customer Email Verification (CEV) makes new customers confirm their email address with a code before they can use their account. Use its tools for the work below. Tool names may carry a prefix, for example `cev-get-verification-overview`.

| Tool | Use it to | Changes anything |
|---|---|---|
| `get-verification-overview` | See the headline numbers: verified, pending, unverified | No |
| `list-pending-signups` | List people who were sent a code but never finished signing up | No |
| `list-unverified-users` | List registered accounts whose email is not verified | No |
| `get-user-verification-status` | Check one person by user ID or email | No |
| `get-settings` | See the settings, their values and allowed options | No |
| `get-email-template` | See the verification email's subject, heading and body | No |

Every tool only reads. None of them can verify a customer, send an email or change a setting, so do not offer to. If emails or names come back as `[masked]`, the connection hides customer data. Say so, and do not try to work around it.

## Pending signups and unverified users are different

- A **pending signup** started signing up, was sent a code and never entered it. There is no WordPress account. These come from `list-pending-signups`, and the `id` is a record number, not a user ID.
- An **unverified user** has a real account but has not verified their email. These come from `list-unverified-users`.
- Never add the two together as "signups".

## See how verification is doing

- Use `get-verification-overview`. It returns whether signup verification is on, `verified_total`, `verified_this_month` (since the 1st), `pending_signups` and `unverified_users`.
- Administrators are not counted as unverified users.
- If `verification_enabled` is false, new customers are not being asked to verify. Mention this first.

## Look up one customer

1. Use `get-user-verification-status` with the customer's email or user ID.
2. Report the status:

| Status | Meaning |
|---|---|
| `verified` | The email is verified. `verified_at` says when, if known. |
| `not_verified` | The customer still has to verify. |
| `not_registered` | No account has this email. If `pending_signup` is true, they started signing up and never entered their code. |

3. If `skipped` is true, verification does not apply to this person (for example an administrator).
4. `resend_count` is how many times the customer asked for a new code.

To help a customer who cannot verify, send the person to the admin steps under **What these tools cannot do**.

## List customers

- `list-unverified-users` returns 20 accounts per page, newest first. Set `per_page` (up to 100) and `page` to see more. `total` is the full count.
- Filter with `registered_after` (YYYY-MM-DD) or `role`, for example `customer`.
- `list-pending-signups` works the same way. Use `older_than_days` to find signups abandoned long ago. `age_days` says how old each one is.

## Review settings and the email

- `get-settings` returns each setting's `label`, current `value_label` and allowed `options`. Use `section` (`signup_verification` or `general`) to narrow the list.
- `get-email-template` returns the verification email's subject, heading and body, the merge tags it can use, and `is_default` (true if the text was never changed).
- To change either, send the person to the admin.

## When a tool returns an error

| Error | What to do |
|---|---|
| Give a user_id or an email address | Ask which customer. |
| Unknown settings section | Use `signup_verification` or `general`, or leave `section` out. |
| Customer Email Verification is not active on this site | Tell the person the plugin needs to be active. |

## What these tools cannot do

Send the person to **WooCommerce > Email Verification** in the WordPress admin for these:

- Changing settings: **Settings** tab.
- Editing the verification email or popup: **Customize** tab.
- Verifying a customer by hand, resending a code or deleting a pending signup: **Unverified Users** tab, or the verify icon in the WordPress **Users** list.

Verifying, resending, analytics, spam-protection reports and changing settings through an AI agent need Customer Email Verification PRO.
