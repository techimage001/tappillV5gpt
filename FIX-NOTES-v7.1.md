# TapPill v7.1 critical app-display fix

This release fixes the blank application screen introduced in v7.0.

## Cause

The production testing badge was removed from the HTML, but one JavaScript line still attempted to change that deleted element. The resulting runtime error stopped all dynamic application screens from rendering.

## Fixes

- Safely handles the removed testing element.
- Adds a visible recovery screen if a future rendering error occurs.
- Bumps the service-worker cache to `tappill-v7-1` so browsers replace the broken cached application.
- Browser-tested onboarding, Home, Manage, Add Medication, History and Settings screens.

Upload every file in this package, including `sw.js`, so the corrected cache version reaches users.
