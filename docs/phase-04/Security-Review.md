# Phase 4 security review

Review scope covers server-side permissions, validation, sanitised asset handling, audience-specific data, rate limiting and audit. The admin routes require an active staff session, MFA outside the explicitly authorised local preview, and a module permission. A customer cannot mutate admin objects. Activation and archive have dedicated checks. The renderer escapes Blade text. SQL queries bind filter inputs. The local staff exception remains environment bound.

Images are decoded and re-encoded with GD. The public endpoint checks record visibility on every read. Certificates download from private storage behind authorization. Price values are authoritative on the server. Stock mutations and financial rule versions are audited. App-wide dependency review, security regression, production file serving and account conditions remain later gates.
