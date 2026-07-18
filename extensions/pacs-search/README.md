# @ohif/extension-pacs-search

Data-source-only OHIF extension for browsing DICOM studies indexed in
**QXLinkDB** or **ORdicomDB** (Microsoft SQL Server, PacsDBBrowser-compatible
schema) and loading them directly from the PACS server's filesystem via the
PHP API in [`server-php/`](../../server-php/README.md).

## How it works

1. `query.studies.search()` calls `search.php` (lightweight, DB-only query)
   and returns the study list for the StudyList/worklist UI. Each result's
   `StudyInstanceUID` is a synthetic id encoding `(source, studyKey)` —
   see `src/PacsSearchDataSource/studyUid.ts` — since QXLinkDB has no UID
   column and ORdicomDB's can't be trusted to be stable.
2. When a study is opened, `retrieve.series.metadata()` calls
   `study-files.php` to list that study's `.dcm` files, downloads each one
   from `image.php`, and parses it client-side with `dcmjs` (the same
   approach used by `platform/app/src/routes/Local` for drag-and-dropped
   files). Parsed instances are registered in `DicomMetadataStore` and the
   raw bytes are registered with Cornerstone's `dicomImageLoader.wadouri`
   file manager so the viewport can display them without a second
   download.

## Configuration

Register one `dataSources` entry per PACS source (see
`platform/app/public/config/xampp-pacs.js`):

```js
{
  namespace: '@ohif/extension-pacs-search.dataSourcesModule.pacsSearch',
  sourceName: 'pacs-or', // or 'pacs-qx'
  configuration: {
    friendlyName: 'ORdicomDB (PACS)',
    apiRoot: 'http://localhost/dicom-api', // server-php/ base URL
    source: 'or', // or 'qx'
  },
}
```

Users switch between QXLinkDB and ORdicomDB via OHIF's data source
selector / `?datasources=pacs-or|pacs-qx` URL parameter.

## Known limitations

- Read-only: no store/delete/move support.
- `instances` (image count) in the study list is not populated by
  `search.php` and always shows `0` — would require an extra per-study
  query if needed.
- Every instance of a study is downloaded in full when the study is opened
  (no lazy per-series/per-frame retrieval), since the PHP backend has no
  DICOM header parser and only streams whole files.
