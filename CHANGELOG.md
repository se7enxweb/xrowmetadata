# Changelog

All notable changes to xrowmetadata from 1.4.30 on. Earlier releases are described on
<https://github.com/se7enxweb/xrowmetadata/releases>.

## 1.4.36 (2026-12-08)

- Added: The metadata datatype answers the state of its edit form (`xrowMetaDataFormFieldState`): the stored values,
  the editor settings of `xrowmetadata.ini`, the Open Graph image shown, the license picker's choices and the packed
  addresses of the two scripts the templates load. The kernel's
  API operation `editorial.drafts.form` hands it to clients that draw the edit form themselves, through the interface
  `expApiFormFieldState` (Exponential 6.0.15 and later). On a kernel without the interface the datatype extends
  `eZDataType` as before. Tests: `tests/xrowmetadata_form_field_state_test.php`.

## 1.4.35 (2026-12-06)

- Fixed: `tests/xrowmetadata_api_operations_test.php` declares its stand-in of `expApiOperationProvider` with eval, so the
  kernel's autoload generator no longer maps the interface to the test script, and it ends the process with its exit
  code only when it is the script run. On a kernel without the operation catalogue the first
  `interface_exists( 'expApiOperationProvider' )` loaded the script, which ran its checks and ended the process: the
  PHPUnit runs of other extensions stopped there without a report (cjw_newsletter's CI on every engine since 1.4.34).
  No change to the extension's runtime code.

## 1.4.34 (2026-12-05)

- Added: The feature set `meta` of the Exponential API contract (`classes/api/xrowmetadataapioperations.php`,
  [doc/meta-api.md](doc/meta-api.md), German [doc/meta-api.ger-DE.md](doc/meta-api.ger-DE.md)): `meta.page`, the meta
  title, description, keywords, canonical address, the Open Graph / Twitter card values as the head prints them
  (`xrowMetadataShare::forNode()`) and the license, over REST and GraphQL, on kernels with the operation catalogue. Public,
  off until a siteaccess sets `[ApiOperationSettings] EnabledSetList[]=meta`. Test:
  `tests/xrowmetadata_api_operations_test.php`.
- Updated: `meta.page` builds `canonicalUrl` like the head's `<link rel="canonical">`: the field's canonical address, else
  `https://<SiteURL>/<url alias>` from site.ini, never from the request's `Host` header (which a client can spoof, which
  would poison the canonical address and split a page across host names). The `og:url` value stays `share.url`. The
  test checks that a spoofed `Host` header leaves `canonicalUrl` unchanged.

## 1.4.32 (2026-12-02)

- Updated: The maxlength warning of the edit forms takes the admin warning colour token instead of yellow (pull request
  #16 by ekke).

## 1.4.30 (2026-11-14)

- Updated: Pull request #14 (Marco-JAC) is merged: the settings files close their PHP comment (`<?php /* ... */ ?>`), so
  `php -l` passes and a direct request to one prints nothing. The files had already been closed in 1.4.27, so the
  merge changes no settings file; it records the contribution.
- Added: `tests/xrowmetadata_settings_files_test.php` (SF-01..03, no kernel or database): every settings file parses as
  PHP, ends with `*/ ?>` and prints nothing when included, so an unclosed comment cannot come back unnoticed (eZINI
  reads such a file all the same).

      php extension/xrowmetadata/tests/xrowmetadata_settings_files_test.php

- Updated: `ezinfo.php` and `extension.xml` state 1.4.30.

The same check was run over every se7enxweb extension of an Exponential 6 installation: no other settings file
leaves its comment open.
