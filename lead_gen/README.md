# Lead Generation Module

A custom Drupal module for managing, enriching, and exporting company leads. It integrates with SimilarWeb, Hunter.io, and Apollo.io to automatically enrich leads with website analytics, contact emails, and organisation details.

---

## Features

- Import leads from a `sellers.json` file attached to a Lead Source
- Automatically enrich leads via three external APIs (SimilarWeb, Hunter.io, Apollo.io)
- Assign tier classification based on monthly pageviews
- Filter, browse, and export enriched leads as CSV
- Manage contacts per lead (disable/enable individual email contacts)
- Background processing via cron (30 leads per run)

---

## Requirements

- Drupal 10+
- [Key](https://www.drupal.org/project/key) module — for secure API key storage
- [Simple Cron](https://www.drupal.org/project/simple_cron) module — for scheduled lead processing

---

## Installation

1. Place the module in `web/modules/custom/lead_gen/`.
2. Enable the module: `drush en lead_gen`
3. Run database updates: `drush updb`
4. Navigate to **Admin > Configuration > Lead Generation > Settings** to configure API credentials.

---

## Configuration

Go to **Admin > Configuration > Lead Generation > Settings** (`/admin/config/lead_generation/settings`).

Configure credentials for each API:

| API | Required Settings |
|---|---|
| SimilarWeb | API Base URL, API Key (Key module reference) |
| Hunter.io | API Base URL, API Key (Key module reference) |
| Apollo.io | API Base URL, API Key (Key module reference) |

API keys should be stored using the **Key** module and referenced by name in the settings form.

---

## Usage

### Creating a Lead Source

1. Go to **Admin > Configuration > Lead Generation > Lead Sources**.
2. Click **Add Lead Source**.
3. Enter a name, upload a `sellers.json` file, and set the lead import limit.
4. Save — Lead entities are automatically created from the JSON file (up to the configured limit, skipping duplicate domains).

### Enriching Leads

Leads are enriched automatically by cron. The `ProcessLeads` cron plugin processes up to 30 unprocessed leads per run.

Each lead goes through three enrichment steps:

1. **SimilarWeb** — fetches monthly pageviews, total visits, geography breakdown, device split, and industry category.
2. **Hunter.io** — fetches email addresses associated with the lead's domain.
3. **Apollo.io** — searches for organisation and contact details.

A lead is marked as processed once all three sources have been queried.

### Tier Assignment

Tier is assigned automatically based on monthly pageviews:

| Monthly Pageviews | Tier |
|---|---|
| < 220,000 | `elevate` |
| >= 220,000 | `catapult_premier` |

### Browsing and Exporting Leads

Go to **Lead Sources > [Source] > View Leads** (`/admin/config/lead_generation/lead_source/{id}/leads`).

The lead list supports filtering by:

- Enrichment status
- Tier
- Country
- Device

Enriched leads can be exported as a **CSV** using the export button on the list page.

---

## Entities

### Lead (`lead`)

Represents a single company lead.

| Field | Type | Description |
|---|---|---|
| name | String | Company name |
| lead_source | Entity reference | Parent Lead Source |
| field_website | String | Company domain |
| field_is_processed | Boolean | Whether all enrichment steps are complete |
| field_similarweb_enriched | Boolean | SimilarWeb enrichment complete |
| field_hunter_io_enriched | Boolean | Hunter.io enrichment complete |
| field_apollo_io_enriched | Boolean | Apollo.io enrichment complete |
| field_monthly_pageviews | Integer | Monthly pageview estimate |
| field_total_visits | Integer | Total visits |
| field_total_pageviews | Integer | Total pageviews |
| field_category | String | Industry category |
| field_tier | String | Tier classification |
| field_headquarters | String | Company HQ location |
| field_countries | LeadMetric | Country traffic breakdown |
| field_devices | LeadMetric | Desktop/mobile traffic split |
| field_contacts | LeadContact | Email contacts |
| field_hubspot_contact_id | Integer | HubSpot CRM reference |

### Lead Source (`lead_source`)

Groups leads and holds the source `sellers.json` file.

| Field | Type | Description |
|---|---|---|
| name | String | Source name |
| sellers_json | File | JSON file containing seller/domain data |
| limit | Integer | Maximum leads to import from the file |

---

## Custom Field Types

### LeadMetric

Stores a name/value pair (e.g. country → percentage of traffic). Renders as a two-column table.

### LeadContact

Stores contact details: role, first name, last name, email, confidence score, email status, and a disabled flag. Renders as a table. Individual contacts can be disabled from the lead list view.

---

## Permissions

| Permission | Description |
|---|---|
| `administer lead gen` | Full admin access to the module |
| `administer lead sources` | Create, edit, and delete Lead Sources |
| `administer leads` | Create, edit, and delete Leads |
| `view leads` | View the lead list |
| `access lead gen administration pages` | Access the admin overview page |
| `administer lead source settings` | Configure the Lead Source entity type |
| `administer lead settings` | Configure the Lead entity type |

---

## Developer Notes

### Services

| Service ID | Class | Purpose |
|---|---|---|
| `lead_gen.entity_helper` | `EntityHelper` | Entity queries and data retrieval |
| `lead_gen.services_api` | `ServicesApi` | HTTP calls to external APIs |
| `lead_gen.lead_worker` | `LeadWorker` | Lead enrichment orchestration |

### Hooks

- `hook_lead_source_insert` / `hook_lead_source_update` — parses `sellers.json` and creates Lead entities
- `hook_lead_source_delete` — cascades deletion to all associated Leads
- `hook_entity_operation_alter` — adds a "View leads" operation link on Lead Source entities

### Cron

The `ProcessLeads` SimpleCron plugin (`src/Plugin/SimpleCron/ProcessLeads.php`) calls `lead_gen.lead_worker::processLeads()` on each cron run, processing up to 30 unprocessed leads per execution.
