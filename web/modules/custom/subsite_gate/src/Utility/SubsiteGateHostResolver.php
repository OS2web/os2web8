<?php

namespace Drupal\subsite_gate\Utility;

use Drupal\Core\Site\Settings;

/**
 * Utility for deriving required subsite group from the current hostname.
 */
final class SubsiteGateHostResolver {

  /**
   * Returns required group name derived from the current HTTP host.
   *
   * Priority:
   * 1) Exact host mapping via settings.php: subsite_gate_host_map[host] => group
   * 2) Subdomain suffix parsing for e.g. *.subsites.ballerup.dk
   *    - label right before the suffix becomes the key
   *    - default group: subsite_{label}
   *    - optional override via subsite_gate_subdomain_map[label] => group
   * 3) Legacy fallback for .dk and leading www.
   *
   * @return string
   *   Required group like "subsite_base" or empty string when not derivable.
   */
  public static function requiredFromCurrentHost() : string {
    $host = '';

    try {
      $request = \Drupal::requestStack()->getCurrentRequest();
      if ($request) {
        $host = (string) $request->getHost();
      }
    }
    catch (\Throwable $e) {
      // Ignore.
    }

    $host = strtolower(trim($host));
    if ($host === '') {
      return '';
    }

    // 1) Exact host map.
    $host_map = Settings::get('subsite_gate_host_map', []);
    if (is_array($host_map) && isset($host_map[$host]) && is_string($host_map[$host]) && $host_map[$host] !== '') {
      return $host_map[$host];
    }

    // 2) Suffix-based parsing (e.g. base.subsites.ballerup.dk).
    $suffixes = Settings::get('subsite_gate_subdomain_suffixes', []);
    if (!is_array($suffixes)) {
      $suffixes = [];
    }

    foreach ($suffixes as $suffix) {
      if (!is_string($suffix) || $suffix === '') {
        continue;
      }
      $suffix = strtolower(trim($suffix, '.'));

      // Match "{something}.{suffix}".
      $needle = '.' . $suffix;
      if (str_ends_with($host, $needle)) {
        $left = substr($host, 0, -strlen($needle));
        $left = trim($left, '.');
        if ($left === '') {
          continue;
        }

        // Key is the name immediately before the suffix.
        $parts = explode('.', $left);
        $key = (string) end($parts);
        $key = preg_replace('/[^a-z0-9_-]+/', '', $key);
        if ($key === '') {
          continue;
        }

        $sub_map = Settings::get('subsite_gate_subdomain_map', []);
        if (is_array($sub_map) && isset($sub_map[$key]) && is_string($sub_map[$key]) && $sub_map[$key] !== '') {
          return $sub_map[$key];
        }

        return 'subsite_' . $key;
      }
    }

    // 3) Legacy fallback: www.io.dk -> subsite_io
    $legacy = $host;
    $legacy = preg_replace('/^www\./', '', $legacy);
    $legacy = preg_replace('/\.dk$/', '', $legacy);
    $legacy = preg_replace('/[^a-z0-9_.-]+/', '', $legacy);
    $legacy = trim($legacy, '.');

    if ($legacy === '') {
      return '';
    }

    return 'subsite_' . $legacy;
  }

}
