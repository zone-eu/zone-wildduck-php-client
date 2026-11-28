# Changelog

## Unreleased

- fix(auth) - `ValidateTotpResponseDto::fromArray()` no longer reads the optional `token` field without a guard: WildDuck omits it when a TOTP check completes a pending 2FA that requested no token (the reauthentication factor flow), and the unguarded read threw on the missing key.
- feat(auth) - Verify a mailbox password without issuing a credential via `AuthenticationService::verifyLogin()`
- feat(auth) - Revoke an authentication token by its SHA-256 hash via `AuthenticationService::revokeAuthToken()`
- dev(Setup) - Document environment settings for request logging and timeouts, and link the integration test guide.
