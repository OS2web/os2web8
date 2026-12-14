# Subsite Gate (SAML) – Drupal 10.5+

## Formål
Dette modul begrænser SAML-login (via `simplesamlphp_auth`) pr. subsite i en Drupal multisite.
En bruger må kun logge ind, hvis SAML-attributten `subsite_group` matcher det subsite, der tilgås.

Modulet påvirker **kun login-adgangen** (SSO). Drupal-roller og permissions styres stadig separat.

## Krav
- Drupal 10.5+ (eller 11)
- `simplesamlphp_auth`
- Drupal multisite (ét site pr. hostname)

## Installation
1. Læg modulet i fx:
   `web/modules/custom/subsite_gate`
2. Enable modulet pr. subsite (Drush eksempel):
   ```bash
   drush -l base.subsites.ballerup.dk en subsite_gate
   ```

## SAML-attribut
- `subsite_group` (string eller array)
  - Eksempler: `subsite_base`, `subsite_kultur`

## Konfiguration i settings.php (anbefalet)
I Drupal 10+ bruges `$settings[]` i stedet for `$conf[]`.

### Per subsite (typisk)
`sites/base.subsites.ballerup.dk/settings.php`
```php
$settings['subsite_gate_required_subsite_group'] = 'subsite_base';
```

`sites/kultur.subsites.ballerup.dk/settings.php`
```php
$settings['subsite_gate_required_subsite_group'] = 'subsite_kultur';
```

## Hostname fallback (valgfri)
Hvis `subsite_gate_required_subsite_group` **ikke** er sat, kan modulet udlede kravet fra hostname.

### A) *.subsites.ballerup.dk (udleder fra navnet før suffix)
Hvis du vil understøtte hosts som `base.subsites.ballerup.dk` og udlede `base` fra navnet før `.subsites.ballerup.dk`:

```php
$settings['subsite_gate_subdomain_suffixes'] = ['subsites.ballerup.dk'];
```

Det giver som standard:
- `base.subsites.ballerup.dk` -> `subsite_base`
- `kultur.subsites.ballerup.dk` -> `subsite_kultur`

Hvis group-navne ikke matcher 1:1, kan du mappe dem:

```php
$settings['subsite_gate_subdomain_suffixes'] = ['subsites.ballerup.dk'];
$settings['subsite_gate_subdomain_map'] = [
  'base' => 'subsite_base',
  'kultur' => 'subsite_kultur_forvaltning',
];
```

### B) Eksakt host mapping (overstyrer alt andet)
```php
$settings['subsite_gate_host_map'] = [
  'base.subsites.ballerup.dk' => 'subsite_base',
  'kultur.subsites.ballerup.dk' => 'subsite_kultur_forvaltning',
];
```

### C) Legacy fallback (.dk)
Hvis ingen suffix-regler matcher, falder modulet tilbage til:
- `www.io.dk` -> `subsite_io`

## Login-logik
- Ved SAML login kalder `simplesamlphp_auth` hooket `hook_simplesamlphp_auth_allow_login()`.
- Modulet læser `subsite_group` fra SAML attributes.
- Hvis værdien matcher den krævede group for sitet -> login OK.
- Ellers -> login afvises (logges og bruger får fejlbesked).

## Sikkerhed
- Hvis modulet ikke kan bestemme et krav (hverken settings eller hostname-fallback), afvises login.
