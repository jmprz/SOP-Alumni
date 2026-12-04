# Screenshot capture guide

The gallery currently includes two reviewed, existing application screenshots, copied without alteration:

| File | Original source | Content |
| --- | --- | --- |
| `dashboard.png` | `screenshots/admin_analytics.png` | Aggregate administrator analytics |
| `login.png` | `screenshots/login.png` | Empty shared sign-in form |

The originals have different dimensions. No web/database service was listening on the standard local ports during review, so a fresh authenticated capture session was not performed.

## Recommended manual captures

1. Follow the root README using a separate, empty demonstration database. Keep institutional records and uploads out of that database and use fictional identities, `example.com` email addresses, and clearly artificial contact details. Avoid the optional bundled seeder unless its data and assets have been reviewed.
2. Use a desktop browser viewport of **1440 × 900** with 100% zoom. Wait for CDN styles and charts to load. Capture the viewport content only, excluding browser chrome. Keep fields containing passwords empty and close password managers, notifications, and developer tools.
3. Capture these five views, using the filenames below. The table lists targets, not additional images that already exist.

| Page and exact UI state | Recommended filename | Suggested caption |
| --- | --- | --- |
| `login.php`, empty form | `login.png` | Shared administrator and alumni sign-in. |
| `dashboard.php`, **Analytics & Overview** tab, default filters | `dashboard.png` | Alumni counts and program, employment, graduation, and TESDA summaries. |
| `dashboard.php`, **Alumni Registry** tab, fictional demonstration rows | `alumni-registry.png` | Searchable registry with program and employment filters. |
| `alumni_profile.php`, signed in as a fictional alumnus with demonstration program records | `alumni-dashboard.png` | Alumni program history, testimonial, and employment profile. |
| `alumni_profile.php`, **Add SOP Program** dialog open | `add-program.png` | Completed program, graduation year, certification, and attachment form. |

4. Inspect every image for real names, contact details, birth dates, certificate identifiers, passwords, and unrelated desktop content. Certificate previews should use only purpose-made demonstration documents, never real certificates or the unreviewed default certificate asset.
5. Save approved PNGs here using lowercase kebab-case. Replace the two existing images when consistent captures are available. Add relative image references to the root README only after each new file exists, then update its screenshot-provenance paragraph.

The older registry and alumni-profile images in the root `screenshots/` folder were deliberately excluded from this gallery because they show personal fields.
