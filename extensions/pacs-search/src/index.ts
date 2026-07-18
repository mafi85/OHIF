import { id } from './id.js';
import getDataSourcesModule from './getDataSourcesModule';

/**
 * Data-source-only extension that searches QXLinkDB / ORdicomDB through the
 * PHP API in server-php/ and streams the matching DICOM files directly from
 * the PACS filesystem. See server-php/README.md and extensions/pacs-search/README.md.
 */
const pacsSearchExtension = {
  id,
  getDataSourcesModule,
};

export default pacsSearchExtension;
