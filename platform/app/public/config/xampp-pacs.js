/** @type {AppTypes.Config} */
window.config = {
  routerBasename: null,
  extensions: ['@ohif/extension-pacs-search'],
  modes: ['@ohif/mode-longitudinal'],
  showStudyList: true,
  showWarningMessageForCrossOrigin: true,
  showCPUFallbackMessage: true,
  showLoadingIndicator: true,
  strictZSpacingForVolumeViewport: true,
  // Nutzer wählt die Datenquelle (QXLinkDB oder ORdicomDB) über den
  // "Data source"-Umschalter der StudyList bzw. über ?datasources=pacs-or /
  // ?datasources=pacs-qx in der URL.
  defaultDataSourceName: 'pacs-or',
  dataSources: [
    {
      namespace: '@ohif/extension-pacs-search.dataSourcesModule.pacsSearch',
      sourceName: 'pacs-or',
      configuration: {
        friendlyName: 'ORdicomDB (PACS)',
        // Basis-URL der server-php/-Installation, siehe server-php/README.md.
        apiRoot: 'http://localhost/dicom-api',
        source: 'or',
      },
    },
    {
      namespace: '@ohif/extension-pacs-search.dataSourcesModule.pacsSearch',
      sourceName: 'pacs-qx',
      configuration: {
        friendlyName: 'QXLinkDB (PACS)',
        apiRoot: 'http://localhost/dicom-api',
        source: 'qx',
      },
    },
  ],
};
