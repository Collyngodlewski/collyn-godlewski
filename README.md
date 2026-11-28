# Portfolio — Craft CMS (Solo)

A personal full stack developer portfolio built on Craft CMS 5 (Solo edition, free), with plain Twig templates and a single CSS file — no front-end build step.

## Local development

Requires [DDEV](https://ddev.com) and Docker.

```bash
ddev start
ddev launch            # front end   → https://portfolio-2026.ddev.site
ddev launch admin      # control panel → https://portfolio-2026.ddev.site/admin
ddev mailpit           # view emails sent by the contact form
```

Fresh clone of this repo:

```bash
ddev start
ddev composer install
cp .env.example.dev .env            # then: ddev craft setup/keys
ddev craft install                  # applies config/project/*.yaml automatically
ddev craft portfolio/setup/seed     # optional placeholder content
```

## Content model

| Where in the CP          | What it is |
|--------------------------|------------|
| **Entries → Projects**   | Your portfolio pieces. Drag to reorder. Toggle **Featured** to show on the homepage. |
| **Entries → Experience** | The *project types* — e.g. *Artisan Digital Media* (Current Role), past employers (Previous Role), *Freelance*, or *Personal*. Each project picks one. They also power the timeline on the About page. |
| **Entries → Home / About / Contact** | Page copy, portrait, bio, skills, résumé PDF. |
| **Globals → Site Info**  | Tagline, public email, location, availability status, social links (used in header/footer/contact). |

### Adding a project type
Entries → Experience → **New entry**. Set the *Engagement Type* (Current / Previous / Freelance / Personal) — that controls the coloured dot and label visitors see. When a job ends, change it from *Current Role* to *Previous Role* and set an end date.

### Filtering
`/projects?type=<experience-slug>` filters the Work page; filter pills appear automatically for any type that has projects.

## Contact form

Uses the first-party [Contact Form](https://github.com/craftcms/contact-form) plugin. Submissions go to `CONTACT_FORM_TO_EMAIL` in `.env`. A hidden honeypot field (`modules/Module.php`) silently drops bot submissions.

In production, configure a real mail transport under **Settings → Email** (e.g. SMTP / Postmark / Mailgun) and set `CRAFT_ALLOW_ADMIN_CHANGES=false`.

## Where things live

```
config/project/      Craft schema (sections, fields…) — commit this
modules/             Site module: honeypot + `portfolio/setup/*` scaffold commands
templates/           Twig templates
  _layouts/base.twig   page shell, nav, footer, SEO meta
  _partials/           project card, type badge, experience timeline, CTA
  projects/            Work index + single project
web/assets/          site.css (design tokens at the top) + tiny site.js (mobile nav)
```
