# 04: Enhance Submission Declaration Validation UX

**What to build:**
Provide clear, immediate visual cues on the submission creation form when the user attempts to submit without checking the mandatory declaration checkbox. The interface displays an explicit red error message, highlights the declaration box with a red border, and smoothly scrolls to it. Checking the box dismisses the error immediately.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Submitting `/staff/submissions/create` without checking the declaration checkbox renders explicit red error text ("Anda harus mencentang pernyataan ini sebelum mengajukan dokumen.").
- [x] The declaration checkbox container receives an error highlight class with a red accent border and background tint.
- [x] The viewport smoothly scrolls to center on the declaration checkbox when validation fails.
- [x] Ticking the declaration checkbox immediately clears the error message and removes the red highlight border.
