# 05: Align Template Version History View and Upload Modal with Figma

**What to build:**
Restyle the template version history screen (`/staff/templates/{id}/versions`) to strictly match Figma Frame `TEMPLATE SURAT > RIWAYAT VERSI (STAFF TU JURUSAN & PRODI` (Node ID `#268:794`). The active template version is highlighted with a teal border and green checkmark badge, inactive versions are rendered as clean cards, file strips include icons and action buttons ("Unduh" and "Jadikan versi aktif"), and the upload modal submits to the canonical RESTful endpoint.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Active version card features a 1px solid `#0C7D9E` teal border, `#FAFCFD` background, 4px radius, 24px padding, and a green "Versi aktif" pill badge with checkmark icon (`#15803D` text on `#DCFCE7`/`#ECFDF5`).
- [x] Inactive version cards have clean white backgrounds, subtle border, and 24px vertical separation gap.
- [x] File info strip is styled with `#F1F5F9` background, 8px border radius, 12px 16px padding, file metadata, and action buttons ("Unduh" and "Jadikan versi aktif").
- [x] Header includes a styled back button with drop shadow and an "Unggah Versi Baru" primary teal action button.
- [x] The version upload modal form action points to `/staff/templates/{id}/versions/upload` and successfully uploads a new template revision.
