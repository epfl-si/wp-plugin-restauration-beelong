# Restauration Beelong

WordPress plugin that displays **daily menus** and **opening hours** for campus restaurants using the [Beelong](https://beelong.ch) GraphQL API.

## Installation

1. Copy the `restauration-beelong` folder into `wp-content/plugins/`.
2. Activate the plugin (`wp plugin activate restauration-beelong`).
3. Configure the WordPress options below.

## Configuration

Two WordPress options are required. API keys are stored in plain text in the database—keep a copy in your password manager.

```sh
wp option set restauration_beelong_api_url 'https://…/graphql'
wp option set restauration_beelong_restaurants '{"montreux_jazz":{"calendar_id":"…","api_key":"…","url":"https://…"}}'
```
The `restauration_beelong_restaurants` option expects a JSON object mapping restaurant slugs (or nested groups) to their credentials:

```json
{
  "montreux_jazz": { "calendar_id": "…", "api_key": "…", "url": "https://…" },
  "greenpea": {
    "manira_wokshop": { "calendar_id": "…", "api_key": "…" }
  }
}
```

| View                                   | Shortcode                                 |
|----------------------------------------|-------------------------------------------|
| Daily menus, all restaurants           | [restauration_beelong]                    |
| Daily menus, single restaurant         | [restauration_beelong resto="arcadie"]    |
